<?php
/**
 * REST Endpoint AI Chatbot HKBP Rajawali Pademangan
 * Method : POST (JSON body atau form-data)
 * Output : application/json
 *
 * Fitur:
 * - Conversation history dikirim ke LLM (bukan isolated per-message)
 * - Mendukung Gemini API, Groq API, OpenRouter API
 * - RAG: konteks database gereja disertakan dalam setiap request ke LLM
 * - Rate limiting & session management
 * - Smart local fallback jika tidak ada API key
 */

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Cache-Control: no-store');

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/ai_knowledge_base.php';
$aiCfg = require __DIR__ . '/../config/ai.php';

// ── Hanya izinkan POST ───────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Metode tidak diizinkan.']);
    exit;
}

// ── Baca dan validasi input ──────────────────────────────────────────────────
$raw  = file_get_contents('php://input');
$data = json_decode($raw, true);
if (!is_array($data)) {
    $data = $_POST;
}

$userMessage = trim($data['message'] ?? '');
if ($userMessage === '') {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Pesan tidak boleh kosong.']);
    exit;
}
if (mb_strlen($userMessage) > 1000) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Pesan terlalu panjang (maks. 1000 karakter).']);
    exit;
}

// ── Validasi dan sanitasi conversation history dari klien ────────────────────
$clientHistory = is_array($data['history'] ?? null) ? $data['history'] : [];
$maxPairs      = (int)($aiCfg['max_history_pairs'] ?? 5);
$cleanHistory  = [];

foreach ($clientHistory as $msg) {
    if (
        isset($msg['role'], $msg['content']) &&
        in_array($msg['role'], ['user', 'assistant'], true) &&
        is_string($msg['content']) &&
        $msg['content'] !== ''
    ) {
        $cleanHistory[] = [
            'role'    => $msg['role'],
            'content' => mb_strimwidth(strip_tags(trim($msg['content'])), 0, 600, '…')
        ];
    }
}

// Ambil hanya N pasang terakhir (maxPairs × 2 message)
$keep = $maxPairs * 2;
if (count($cleanHistory) > $keep) {
    $cleanHistory = array_slice($cleanHistory, -$keep);
}

// ── Session management ────────────────────────────────────────────────────────
$sessionId = trim($data['session_id'] ?? '');
if (!preg_match('/^[a-f0-9]{32,64}$/', $sessionId)) {
    $sessionId = bin2hex(random_bytes(16));
}

$ip        = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
$userAgent = mb_strimwidth($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 255, '');

try {
    $pdo->prepare("
        INSERT INTO ai_chat_sessions (session_id, ip_address, user_agent)
        VALUES (?, ?, ?)
        ON DUPLICATE KEY UPDATE updated_at = CURRENT_TIMESTAMP
    ")->execute([$sessionId, $ip, $userAgent]);
} catch (Throwable $e) {}

// ── Rate limiting ─────────────────────────────────────────────────────────────
$rlWindow = (int)($aiCfg['rate_limit_window'] ?? 300);
$rlMax    = (int)($aiCfg['rate_limit_max']    ?? 40);

try {
    $rlStmt = $pdo->prepare("
        SELECT COUNT(*) FROM ai_chat_messages
        WHERE session_id = ? AND role = 'user'
          AND created_at >= (NOW() - INTERVAL ? SECOND)
    ");
    $rlStmt->execute([$sessionId, $rlWindow]);
    if ((int)$rlStmt->fetchColumn() >= $rlMax) {
        http_response_code(429);
        echo json_encode([
            'success' => false,
            'error'   => 'Batas pesan tercapai. Silakan tunggu beberapa menit sebelum mengirim lagi.'
        ]);
        exit;
    }
} catch (Throwable $e) {}

// ── Bangun RAG context dari database ─────────────────────────────────────────
$rag         = ai_build_context($pdo, $userMessage, $cleanHistory);
$ctxText     = $rag['context'];
$sources     = $rag['sources'];

// ── Compose system prompt lengkap (kepribadian + konteks database) ─────────────
$systemPrompt = $aiCfg['system_prompt'] . "\n\n" .
                "=== DATA RESMI DARI DATABASE GEREJA ===\n" .
                $ctxText . "\n" .
                "=== AKHIR DATA ===\n\n" .
                "Gunakan data di atas saat menjawab. Jika tidak ada datanya, katakan dengan jujur.";

// ── Panggil LLM ───────────────────────────────────────────────────────────────
$reply       = '';
$usedLLM     = false;
$provider    = strtolower($aiCfg['provider'] ?? 'gemini');
$geminiKey   = trim($aiCfg['gemini_api_key']      ?? '');
$groqKey     = trim($aiCfg['groq_api_key']         ?? '');
$orKey       = trim($aiCfg['openrouter_api_key']   ?? '');

// 1. Google Gemini API
if (!$usedLLM && !empty($geminiKey) && in_array($provider, ['gemini', 'auto'], true)) {
    $reply  = _callGemini($geminiKey, $aiCfg, $systemPrompt, $cleanHistory, $userMessage);
    $usedLLM = $reply !== '';
}

// 2. Groq API (Llama 3.3 70B — gratis)
if (!$usedLLM && !empty($groqKey) && in_array($provider, ['groq', 'auto'], true)) {
    $reply  = _callOpenAICompat(
        'https://api.groq.com/openai/v1/chat/completions',
        $groqKey,
        $aiCfg['groq_model'] ?: 'llama-3.3-70b-versatile',
        $aiCfg,
        $systemPrompt,
        $cleanHistory,
        $userMessage
    );
    $usedLLM = $reply !== '';
}

// 3. OpenRouter (model gratis :free)
if (!$usedLLM && !empty($orKey) && in_array($provider, ['openrouter', 'auto'], true)) {
    $reply  = _callOpenAICompat(
        'https://openrouter.ai/api/v1/chat/completions',
        $orKey,
        $aiCfg['openrouter_model'] ?: 'google/gemini-2.0-flash-exp:free',
        $aiCfg,
        $systemPrompt,
        $cleanHistory,
        $userMessage,
        [
            'HTTP-Referer: http://localhost/hkbp_rajawali/',
            'X-Title: HKBP Rajawali Pademangan'
        ]
    );
    $usedLLM = $reply !== '';
}

// 4. Smart local fallback (jika tidak ada API key / semua gagal)
if (empty($reply)) {
    $local   = ai_smart_local_reply($pdo, $userMessage, $cleanHistory);
    $reply   = $local['reply'];
    $sources = !empty($local['sources']) ? $local['sources'] : $sources;
}

// ── Simpan ke database ────────────────────────────────────────────────────────
try {
    $pdo->prepare("INSERT INTO ai_chat_messages (session_id, role, message) VALUES (?, 'user', ?)")
        ->execute([$sessionId, $userMessage]);
    $pdo->prepare("INSERT INTO ai_chat_messages (session_id, role, message, sources) VALUES (?, 'assistant', ?, ?)")
        ->execute([$sessionId, $reply, json_encode(array_values($sources), JSON_UNESCAPED_UNICODE)]);
} catch (Throwable $e) {}

// ── Respons ───────────────────────────────────────────────────────────────────
echo json_encode([
    'success'    => true,
    'reply'      => $reply,
    'sources'    => array_values($sources),
    'session_id' => $sessionId,
    'timestamp'  => date('H:i'),
    'used_llm'   => $usedLLM,
], JSON_UNESCAPED_UNICODE);
exit;


// ═════════════════════════════════════════════════════════════════════════════
// HELPER FUNCTIONS
// ═════════════════════════════════════════════════════════════════════════════

/**
 * Panggil Google Gemini API dengan conversation history yang benar.
 * Menggunakan system_instruction (terpisah dari contents) agar history
 * berupa user↔model murni tanpa campuran system prompt.
 */
function _callGemini(string $apiKey, array $cfg, string $sysPrompt, array $history, string $userMsg): string
{
    $model = $cfg['gemini_model'] ?: 'gemini-1.5-flash';
    $url   = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key=" . urlencode($apiKey);

    // Bangun contents dari history
    $contents = [];
    foreach ($history as $msg) {
        $role       = $msg['role'] === 'assistant' ? 'model' : 'user';
        $contents[] = ['role' => $role, 'parts' => [['text' => $msg['content']]]];
    }
    // Tambahkan pesan pengguna saat ini
    $contents[] = ['role' => 'user', 'parts' => [['text' => $userMsg]]];

    $payload = [
        'system_instruction' => ['parts' => [['text' => $sysPrompt]]],
        'contents'           => $contents,
        'generationConfig'   => [
            'temperature'     => (float)($cfg['temperature'] ?? 0.65),
            'maxOutputTokens' => (int)($cfg['max_tokens'] ?? 700),
            'candidateCount'  => 1,
        ],
        'safetySettings' => [
            ['category' => 'HARM_CATEGORY_HARASSMENT',   'threshold' => 'BLOCK_ONLY_HIGH'],
            ['category' => 'HARM_CATEGORY_HATE_SPEECH',  'threshold' => 'BLOCK_ONLY_HIGH'],
            ['category' => 'HARM_CATEGORY_DANGEROUS_CONTENT', 'threshold' => 'BLOCK_ONLY_HIGH'],
        ]
    ];

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
        CURLOPT_POSTFIELDS     => json_encode($payload, JSON_UNESCAPED_UNICODE),
        CURLOPT_TIMEOUT        => (int)($cfg['timeout_seconds'] ?? 18),
        CURLOPT_SSL_VERIFYPEER => true,
    ]);

    $resp = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($code === 200 && $resp) {
        $json = json_decode($resp, true);
        return trim($json['candidates'][0]['content']['parts'][0]['text'] ?? '');
    }
    return '';
}

/**
 * Panggil API apa pun yang kompatibel dengan format OpenAI Chat Completion
 * (Groq, OpenRouter, Together AI, dsb.) dengan conversation history.
 *
 * @param string[] $extraHeaders Header tambahan (misal: HTTP-Referer untuk OpenRouter)
 */
function _callOpenAICompat(
    string $url,
    string $apiKey,
    string $model,
    array  $cfg,
    string $sysPrompt,
    array  $history,
    string $userMsg,
    array  $extraHeaders = []
): string {
    // Bangun messages: system → history → user
    $messages = [['role' => 'system', 'content' => $sysPrompt]];
    foreach ($history as $msg) {
        $messages[] = ['role' => $msg['role'], 'content' => $msg['content']];
    }
    $messages[] = ['role' => 'user', 'content' => $userMsg];

    $headers = array_merge(
        ['Content-Type: application/json', 'Authorization: Bearer ' . $apiKey],
        $extraHeaders
    );

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_HTTPHEADER     => $headers,
        CURLOPT_POSTFIELDS     => json_encode([
            'model'       => $model,
            'messages'    => $messages,
            'temperature' => (float)($cfg['temperature'] ?? 0.65),
            'max_tokens'  => (int)($cfg['max_tokens'] ?? 700),
        ], JSON_UNESCAPED_UNICODE),
        CURLOPT_TIMEOUT        => (int)($cfg['timeout_seconds'] ?? 18),
        CURLOPT_SSL_VERIFYPEER => true,
    ]);

    $resp = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($code === 200 && $resp) {
        $json = json_decode($resp, true);
        return trim($json['choices'][0]['message']['content'] ?? '');
    }
    return '';
}
