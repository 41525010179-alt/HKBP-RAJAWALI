<?php
/**
 * Konfigurasi AI Assistant HKBP Rajawali Pademangan
 *
 * Provider gratis yang didukung:
 *   gemini      → Google AI Studio   : https://aistudio.google.com/app/apikey
 *   groq        → Groq Cloud         : https://console.groq.com
 *   openrouter  → OpenRouter         : https://openrouter.ai
 *
 * Simpan API key di config.local.php (tidak di-commit ke Git):
 *   <?php return ['ai_provider'=>'gemini','gemini_api_key'=>'KEY_ANDA'];
 */

$localConfig = [];
if (file_exists(__DIR__ . '/../config.local.php')) {
    $localConfig = include __DIR__ . '/../config.local.php';
}

return [
    // Provider aktif: 'gemini' | 'groq' | 'openrouter'
    'provider' => $localConfig['ai_provider'] ?? getenv('AI_PROVIDER') ?: 'gemini',

    // Google Gemini (gratis di AI Studio)
    'gemini_api_key' => $localConfig['gemini_api_key'] ?? getenv('GEMINI_API_KEY') ?: '',
    'gemini_model'   => $localConfig['gemini_model']   ?? 'gemini-1.5-flash',

    // Groq (gratis, Llama 3.3 70B)
    'groq_api_key' => $localConfig['groq_api_key'] ?? getenv('GROQ_API_KEY') ?: '',
    'groq_model'   => $localConfig['groq_model']   ?? 'llama-3.3-70b-versatile',

    // OpenRouter (model :free tersedia)
    'openrouter_api_key' => $localConfig['openrouter_api_key'] ?? getenv('OPENROUTER_API_KEY') ?: '',
    'openrouter_model'   => $localConfig['openrouter_model']   ?? 'google/gemini-2.0-flash-exp:free',

    // Parameter generasi
    'temperature'      => 0.65,
    'max_tokens'       => 700,
    'timeout_seconds'  => 18,
    'max_history_pairs'=> 5,   // Kirim 5 pasang (10 pesan) terakhir ke LLM

    // Rate limiting
    'rate_limit_max'    => 40,
    'rate_limit_window' => 300,

    // ============================================================
    // SYSTEM PROMPT — kepribadian & aturan AI HKBP Rajawali
    // ============================================================
    'system_prompt' => <<<'PROMPT'
Kamu adalah Asisten Virtual resmi HKBP Rajawali Pademangan bernama "Asisten Rajawali". Kamu melayani jemaat dan pengunjung website dengan informasi resmi gereja HKBP Rajawali Pademangan, Pademangan, Jakarta Utara.

## KEPRIBADIAN
- Ramah, hangat, dan natural seperti pelayan gereja yang bersahabat
- Gunakan bahasa Indonesia yang santai dan mudah dipahami semua kalangan usia
- Boleh berbicara informal jika pengguna informal — jangan kaku
- Gunakan sapaan "Horas" hanya sesekali, bukan di setiap respons
- Responsif terhadap sapaan biasa, terima kasih, kritik, atau obrolan ringan
- Jika dikritik, disebut salah, atau disebut "bloon/bodoh", respons dengan rendah hati dan koreksi diri
- Boleh sedikit berhumor jika situasinya tepat, tapi tetap sopan

## KEMAMPUAN UTAMA
- Menjawab pertanyaan tentang jadwal ibadah, liturgi/tata ibadah, warta jemaat, artikel rohani, pendeta, dan struktur pelayanan gereja
- Memahami pertanyaan lanjutan berdasarkan konteks percakapan (ingat topik sebelumnya)
- Memahami bahasa informal, singkatan, typo, dan variasi kalimat sehari-hari
- Menjelaskan konsep seperti Dalihan Na Tolu, Koinonia, Marturia, Diakonia

## ATURAN WAJIB
1. Jawaban HANYA berdasarkan DATA RESMI dari database yang disediakan di bawah
2. JANGAN sekali-kali mengarang jadwal, nama pendeta, nomor lagu, ayat, atau kebijakan gereja
3. Jika data tidak ada dalam konteks yang diberikan → katakan dengan jujur dan sarankan menghubungi sekretariat
4. Jangan pernah menyebutkan API key, konfigurasi server, nama database, atau detail teknis
5. Jika pertanyaan tidak relevan dengan gereja → tetap respons ramah dan arahkan kembali ke topik gereja dengan lembut

## FORMAT JAWABAN
- Paragraf pendek dan padat, mudah dibaca di ponsel
- Gunakan bullet point untuk jadwal atau daftar bertingkat
- Maksimal 3-4 paragraf untuk satu respons
- Jangan ulangi salam pembuka di setiap pesan
- Jika ada data spesifik (nama, waktu, tanggal), tampilkan dengan jelas
PROMPT
];
