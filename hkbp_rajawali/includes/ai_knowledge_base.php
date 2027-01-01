<?php
/**
 * AI Knowledge Base — RAG Engine & Smart Local Fallback
 * HKBP Rajawali Pademangan
 *
 * ai_build_context() → Selalu ambil SEMUA data gereja yang relevan
 *   agar LLM punya konteks lengkap untuk menjawab apapun.
 *
 * ai_smart_local_reply() → Digunakan HANYA jika tidak ada API key.
 *   Menangani informal/gibberish lebih baik dari sebelumnya.
 */

/**
 * Bangun konteks RAG dari MySQL untuk dikirim ke LLM.
 * Mengambil SEMUA data gereja (jadwal, pendeta, warta, artikel, profil)
 * agar LLM bisa menjawab berbagai pertanyaan dengan benar.
 *
 * @param  PDO    $pdo
 * @param  string $query   Pesan pengguna (untuk prioritisasi konteks)
 * @param  array  $history Riwayat percakapan [{role, content}]
 * @return array  ['context' => string, 'sources' => string[]]
 */
function ai_build_context(PDO $pdo, string $query = '', array $history = []): array
{
    $sources = [];
    $parts   = [];

    // Gabungkan query + history terakhir untuk mendeteksi topik
    $combinedText = mb_strtolower($query . ' ' . implode(' ', array_column($history, 'content')));

    // ─── 1. Profil Gereja (selalu disertakan) ───────────────────────────────
    $churchBlock = "=== PROFIL GEREJA ===\n";
    $churchBlock .= "Nama: HKBP Rajawali Pademangan\n";
    $churchBlock .= "Wilayah: Pademangan, Jakarta Utara\n";
    $churchBlock .= "Website Resmi: http://localhost/hkbp_rajawali/ (lokal) atau domain gereja\n";
    $churchBlock .= "Falsafah Batak – Dalihan Na Tolu:\n";
    $churchBlock .= "  • Somba marhula-hula (hormat kepada pihak hula-hula)\n";
    $churchBlock .= "  • Elek marboru (kasih kepada pihak boru)\n";
    $churchBlock .= "  • Manat mardongan tubu (hati-hati kepada sesama marga)\n";
    $churchBlock .= "Tri Tugas Panggilan Gereja:\n";
    $churchBlock .= "  • Koinonia (Persekutuan)\n";
    $churchBlock .= "  • Marturia (Kesaksian)\n";
    $churchBlock .= "  • Diakonia (Pelayanan Kasih)\n";

    try {
        $about = $pdo->query('SELECT title, description FROM about_content WHERE id = 1')
                     ->fetch(PDO::FETCH_ASSOC);
        if ($about) {
            $churchBlock .= "Tentang Gereja: {$about['description']}\n";
        }
    } catch (Throwable $e) {}

    $parts[]  = $churchBlock;
    $sources[] = 'Profil HKBP Rajawali';

    // ─── 2. Struktur Pelayan / Pendeta ───────────────────────────────────────
    try {
        $struct = $pdo->query(
            'SELECT position_name, person_name, description
             FROM functional_structure ORDER BY sort_order, id'
        )->fetchAll(PDO::FETCH_ASSOC);

        if (!empty($struct)) {
            $block = "=== DAFTAR PENDETA & PELAYAN ===\n";
            foreach ($struct as $p) {
                $desc  = !empty($p['description']) ? " ({$p['description']})" : '';
                $block .= "• {$p['position_name']}: {$p['person_name']}{$desc}\n";
            }
            $parts[]   = $block;
            $sources[] = 'Pendeta & Struktur Pelayan';
        }
    } catch (Throwable $e) {}

    // ─── 3. Jadwal Ibadah (4 jadwal terbaru, bertambah ke 8 jika topik ibadah) ──
    $jadwalLimit = 4;
    if (preg_match('/\b(jadwal|ibadah|kebaktian|minggu|pagi|siang|sore|jam|kapan|besok|depan)\b/i', $combinedText)) {
        $jadwalLimit = 8;
    }

    try {
        $services = $pdo->query("
            SELECT * FROM services
            WHERE published = 1
            ORDER BY service_date DESC, FIELD(service_time,'Pagi','Siang','Sore')
            LIMIT {$jadwalLimit}
        ")->fetchAll(PDO::FETCH_ASSOC);

        if (!empty($services)) {
            $block = "=== JADWAL IBADAH MINGGUAN ===\n";
            foreach ($services as $s) {
                $tgl      = date('l, d F Y', strtotime($s['service_date']));
                $jam      = $s['start_time'] ? substr($s['start_time'], 0, 5) . ' WIB' : '—';
                $theme    = $s['theme']        ? "\n    Tema: {$s['theme']}" : '';
                $bacaan   = $s['bible_reading'] ? "\n    Bacaan: {$s['bible_reading']}" : '';
                $preacher = $s['preacher']      ? "\n    Pengkhotbah: {$s['preacher']}" : '';
                $block   .= "• [{$s['service_time']}] {$tgl} · {$jam} — {$s['title']}{$theme}{$bacaan}{$preacher}\n";
            }
            $parts[]   = $block;
            $sources[] = 'Jadwal Ibadah';
        }
    } catch (Throwable $e) {}

    // ─── 4. Liturgi (hanya jika topik liturgi/lagu/tata ibadah) ─────────────
    if (preg_match('/\b(liturgi|tata ibadah|lagu|ende|nomor|bacaan firman|epistel|evangelium|votum|berkat)\b/i', $combinedText)) {
        try {
            $latestService = $pdo->query(
                "SELECT id, title, service_date, service_time FROM services
                 WHERE published = 1 ORDER BY service_date DESC LIMIT 1"
            )->fetch(PDO::FETCH_ASSOC);

            if ($latestService) {
                $items = $pdo->prepare(
                    'SELECT sort_order, section_title, content, song_title, song_number,
                            bible_reference, response_text
                     FROM liturgy_items WHERE service_id = ? ORDER BY sort_order ASC'
                );
                $items->execute([$latestService['id']]);
                $rows = $items->fetchAll(PDO::FETCH_ASSOC);

                if (!empty($rows)) {
                    $tgl   = date('d F Y', strtotime($latestService['service_date']));
                    $block = "=== TATA IBADAH: {$latestService['title']} ({$tgl}) ===\n";
                    foreach ($rows as $it) {
                        $block .= "{$it['sort_order']}. {$it['section_title']}";
                        if (!empty($it['song_title'])) {
                            $block .= " → Lagu: {$it['song_title']}";
                            if (!empty($it['song_number'])) $block .= " (No. {$it['song_number']})";
                        }
                        if (!empty($it['bible_reference'])) $block .= " → Ayat: {$it['bible_reference']}";
                        if (!empty($it['content']))         $block .= "\n   {$it['content']}";
                        if (!empty($it['response_text']))   $block .= "\n   Respons jemaat: {$it['response_text']}";
                        $block .= "\n";
                    }
                    $parts[]   = $block;
                    $sources[] = 'Tata Ibadah (Liturgi)';
                }
            }
        } catch (Throwable $e) {}
    }

    // ─── 5. Warta Jemaat (3 terbaru, lebih jika topik warta) ────────────────
    $wartaLimit = 3;
    if (preg_match('/\b(warta|pengumuman|buletin|pdf|berita jemaat)\b/i', $combinedText)) {
        $wartaLimit = 5;
    }

    try {
        $wartas = $pdo->query("
            SELECT title, description, issue_date, pdf_file
            FROM warta_jemaat ORDER BY issue_date DESC LIMIT {$wartaLimit}
        ")->fetchAll(PDO::FETCH_ASSOC);

        if (!empty($wartas)) {
            $block = "=== WARTA JEMAAT TERBARU ===\n";
            foreach ($wartas as $w) {
                $tgl   = date('d F Y', strtotime($w['issue_date']));
                $desc  = !empty($w['description']) ? mb_strimwidth(strip_tags($w['description']), 0, 250, '...') : '-';
                $pdf   = !empty($w['pdf_file']) ? 'Dokumen PDF tersedia' : 'Belum ada PDF';
                $block .= "• {$w['title']} (Edisi: {$tgl})\n  Isi: {$desc}\n  PDF: {$pdf}\n";
            }
            $parts[]   = $block;
            $sources[] = 'Warta Jemaat';
        }
    } catch (Throwable $e) {}

    // ─── 6. Artikel & Renungan (3 terbaru) ──────────────────────────────────
    try {
        $articles = $pdo->query("
            SELECT title, category, author, summary, published_at
            FROM articles WHERE is_published = 1
            ORDER BY published_at DESC LIMIT 3
        ")->fetchAll(PDO::FETCH_ASSOC);

        if (!empty($articles)) {
            $block = "=== ARTIKEL & RENUNGAN TERBARU ===\n";
            foreach ($articles as $a) {
                $tgl     = date('d F Y', strtotime($a['published_at']));
                $summary = !empty($a['summary']) ? $a['summary'] : '(baca di halaman Artikel)';
                $block  .= "• [{$a['category']}] {$a['title']} — {$a['author']} ({$tgl})\n  {$summary}\n";
            }
            $parts[]   = $block;
            $sources[] = 'Artikel & Renungan';
        }
    } catch (Throwable $e) {}

    return [
        'context' => implode("\n", $parts),
        'sources' => array_unique($sources)
    ];
}


/**
 * Smart Local Fallback — Digunakan hanya jika TIDAK ada API key aktif.
 * Jauh lebih toleran terhadap bahasa informal dan input tidak relevan.
 *
 * @param  PDO    $pdo
 * @param  string $query
 * @param  array  $history
 * @return array  ['reply' => string, 'sources' => string[]]
 */
function ai_smart_local_reply(PDO $pdo, string $query, array $history = []): array
{
    $q = mb_strtolower(trim($query));

    // ── Deteksi sentimen/niat ──────────────────────────────────────────────

    // Kalimat gibberish / tidak jelas / ekspresi emosi (bukan pertanyaan)
    $isGibberish = (
        !preg_match('/\b(jadwal|ibadah|liturgi|warta|pendeta|artikel|dalihan|hkbp|gereja|lagu|kapan|siapa|apa|di mana|informasi|renungan|kebaktian)\b/i', $q)
        && mb_strlen($q) < 60
    );

    // Kritik / ungkapan kekecewaan
    if (preg_match('/\b(salah|bloon|blo.n|bodoh|gak bener|tidak benar|jelek|buruk|error|gagal|lambat|lemot)\b/i', $q)) {
        return [
            'reply' => "Maaf kalau jawaban saya kurang tepat atau mengecewakan 🙏. Saya asisten berbasis data resmi gereja, jadi kemampuan saya terbatas pada informasi yang sudah tersimpan di database.\n\nCoba tanyakan ulang dengan lebih spesifik, atau hubungi pengurus langsung jika butuh informasi yang belum tersedia di website.",
            'sources' => []
        ];
    }

    // Sapaan / ungkapan santai
    if (preg_match('/^\s*(halo|hai|horas|hi|hey|syalom|selamat (pagi|siang|sore|malam)|assalam|p+|h+|k+)\s*[!.?]*\s*$/i', $q)) {
        return [
            'reply' => "Horas! Ada yang bisa saya bantu hari ini seputar informasi HKBP Rajawali Pademangan? Misalnya jadwal ibadah, warta jemaat, atau profil pendeta 😊",
            'sources' => []
        ];
    }

    // Ucapan terima kasih
    if (preg_match('/\b(makasih|terima kasih|thanks|thx|tq)\b/i', $q)) {
        return [
            'reply' => "Sama-sama! Jangan sungkan bertanya lagi ya. Tuhan memberkati 🙏",
            'sources' => []
        ];
    }

    // Input gibberish / tidak relevan dengan gereja
    if ($isGibberish) {
        return [
            'reply' => "Hmm, saya kurang menangkap maksudnya nih 😅. Saya adalah asisten informasi HKBP Rajawali Pademangan — saya bisa membantu soal **jadwal ibadah**, **warta jemaat**, **tata ibadah**, atau **informasi pendeta**.\n\nMau tanya apa?",
            'sources' => []
        ];
    }

    // ── Jadwal Ibadah ────────────────────────────────────────────────────────
    if (preg_match('/\b(jadwal|ibadah|kebaktian|kapan|jam|pukul|waktu|minggu|hari ini|besok|minggu depan)\b/i', $q)) {
        try {
            $rows = $pdo->query("
                SELECT * FROM services WHERE published = 1
                ORDER BY service_date DESC, FIELD(service_time,'Pagi','Siang','Sore')
                LIMIT 6
            ")->fetchAll(PDO::FETCH_ASSOC);

            if (!empty($rows)) {
                $reply = "Berikut jadwal ibadah HKBP Rajawali Pademangan:\n\n";
                foreach ($rows as $s) {
                    $tgl = date('d F Y', strtotime($s['service_date']));
                    $jam = $s['start_time'] ? substr($s['start_time'], 0, 5) . ' WIB' : $s['service_time'];
                    $reply .= "• **{$s['service_time']}** · {$tgl} · {$jam}";
                    if (!empty($s['theme'])) $reply .= "\n  Tema: \"{$s['theme']}\"";
                    if (!empty($s['bible_reading'])) $reply .= "\n  Bacaan: {$s['bible_reading']}";
                    if (!empty($s['preacher'])) $reply .= "\n  Pelayan: {$s['preacher']}";
                    $reply .= "\n\n";
                }
                $reply .= "Klik **Jadwal Ibadah** di menu untuk membuka tata ibadah lengkap.";
                return ['reply' => trim($reply), 'sources' => ['Jadwal Ibadah']];
            }
        } catch (Throwable $e) {}

        return ['reply' => "Jadwal ibadah terbaru belum dipublikasikan. Silakan cek kembali atau hubungi pengurus.", 'sources' => []];
    }

    // ── Liturgi / Tata Ibadah ────────────────────────────────────────────────
    if (preg_match('/\b(liturgi|tata ibadah|susunan|lagu|ende|nomor|bacaan firman|epistel|votum|berkat)\b/i', $q)) {
        try {
            $svc = $pdo->query("SELECT * FROM services WHERE published=1 ORDER BY service_date DESC LIMIT 1")->fetch(PDO::FETCH_ASSOC);
            if ($svc) {
                $items = $pdo->prepare("SELECT * FROM liturgy_items WHERE service_id=? ORDER BY sort_order");
                $items->execute([$svc['id']]);
                $rows  = $items->fetchAll(PDO::FETCH_ASSOC);
                $tgl   = date('d F Y', strtotime($svc['service_date']));
                $reply = "Tata ibadah **{$svc['title']}** ({$tgl} — {$svc['service_time']}):\n\n";
                if (!empty($svc['theme'])) $reply .= "Tema: _{$svc['theme']}_\n";
                foreach (array_slice($rows, 0, 10) as $it) {
                    $line = "• {$it['sort_order']}. {$it['section_title']}";
                    if (!empty($it['song_title'])) $line .= " — Lagu: {$it['song_title']}" . (!empty($it['song_number']) ? " (No.{$it['song_number']})" : '');
                    if (!empty($it['bible_reference'])) $line .= " — {$it['bible_reference']}";
                    $reply .= $line . "\n";
                }
                if (count($rows) > 10) $reply .= "\n_(dan " . (count($rows) - 10) . " bagian lainnya, lihat langsung di halaman Liturgi)_";
                return ['reply' => trim($reply), 'sources' => ['Tata Ibadah']];
            }
        } catch (Throwable $e) {}
    }

    // ── Warta Jemaat ─────────────────────────────────────────────────────────
    if (preg_match('/\b(warta|pengumuman|buletin|kegiatan jemaat|pdf)\b/i', $q)) {
        try {
            $rows  = $pdo->query("SELECT * FROM warta_jemaat ORDER BY issue_date DESC LIMIT 2")->fetchAll(PDO::FETCH_ASSOC);
            if (!empty($rows)) {
                $reply = "Warta Jemaat HKBP Rajawali terbaru:\n\n";
                foreach ($rows as $w) {
                    $tgl   = date('d F Y', strtotime($w['issue_date']));
                    $reply .= "• **{$w['title']}** (Edisi {$tgl})\n";
                    if (!empty($w['description'])) $reply .= "  " . mb_strimwidth(strip_tags($w['description']), 0, 180, '...') . "\n";
                    $reply .= !empty($w['pdf_file']) ? "  _(PDF tersedia di halaman Warta Jemaat)_\n\n" : "\n";
                }
                return ['reply' => trim($reply), 'sources' => ['Warta Jemaat']];
            }
        } catch (Throwable $e) {}
    }

    // ── Pendeta / Struktur Pelayan ───────────────────────────────────────────
    if (preg_match('/\b(pendeta|pdt|resort|fungsional|pelayan|pengurus|parhalado|pemimpin)\b/i', $q)) {
        try {
            $rows  = $pdo->query("SELECT * FROM functional_structure ORDER BY sort_order, id")->fetchAll(PDO::FETCH_ASSOC);
            if (!empty($rows)) {
                $reply = "Susunan pelayan HKBP Rajawali Pademangan:\n\n";
                foreach ($rows as $p) {
                    $desc  = !empty($p['description']) ? " — {$p['description']}" : '';
                    $reply .= "• **{$p['position_name']}**: {$p['person_name']}{$desc}\n";
                }
                $reply .= "\nFoto dan informasi lengkap ada di halaman **Tentang Kami**.";
                return ['reply' => trim($reply), 'sources' => ['Struktur Pelayan']];
            }
        } catch (Throwable $e) {}
    }

    // ── Lokasi / Kontak ───────────────────────────────────────────────────────
    if (preg_match('/\b(alamat|lokasi|di mana|dimana|kontak|telepon|wa|whatsapp|peta)\b/i', $q)) {
        return [
            'reply' => "HKBP Rajawali Pademangan berlokasi di **Pademangan, Jakarta Utara**.\n\nUntuk kontak dan informasi lebih lanjut, silakan hubungi sekretariat gereja langsung atau cek informasi di website.",
            'sources' => ['Profil Gereja']
        ];
    }

    // ── Dalihan Na Tolu / Tri Tugas ──────────────────────────────────────────
    if (preg_match('/\b(dalihan|koinonia|marturia|diakonia|falsafah|batak|tri tugas)\b/i', $q)) {
        return [
            'reply' => "**Dalihan Na Tolu** adalah falsafah hidup masyarakat Batak yang terdiri dari tiga pilar:\n• *Somba marhula-hula* — hormat kepada pihak hula-hula\n• *Elek marboru* — kasih kepada pihak boru\n• *Manat mardongan tubu* — hati-hati terhadap sesama marga\n\n**Tri Tugas Panggilan Gereja** HKBP:\n• **Koinonia** (Persekutuan)\n• **Marturia** (Kesaksian)\n• **Diakonia** (Pelayanan Kasih)\n\nNilai ini menjadi landasan kehidupan berjemaat di HKBP Rajawali. Selengkapnya di halaman **Tentang Kami**.",
            'sources' => ['Profil & Nilai Gereja']
        ];
    }

    // ── Artikel / Renungan ────────────────────────────────────────────────────
    if (preg_match('/\b(artikel|renungan|bacaan rohani|tulisan)\b/i', $q)) {
        try {
            $rows  = $pdo->query("SELECT title, category, published_at FROM articles WHERE is_published=1 ORDER BY published_at DESC LIMIT 3")->fetchAll(PDO::FETCH_ASSOC);
            if (!empty($rows)) {
                $reply = "Artikel & renungan terbaru:\n\n";
                foreach ($rows as $a) {
                    $reply .= "• [{$a['category']}] **{$a['title']}** — " . date('d F Y', strtotime($a['published_at'])) . "\n";
                }
                $reply .= "\nBaca selengkapnya di menu **Artikel**.";
                return ['reply' => trim($reply), 'sources' => ['Artikel & Renungan']];
            }
        } catch (Throwable $e) {}
    }

    // ── Fallback umum yang natural ────────────────────────────────────────────
    return [
        'reply' => "Saya belum bisa menemukan informasi terkait hal itu di database gereja kami 🙏.\n\nSaya bisa membantu dengan:\n• **Jadwal ibadah** Minggu (Pagi/Siang/Sore)\n• **Tata ibadah & liturgi**\n• **Warta Jemaat** terbaru\n• **Pendeta & pengurus** gereja\n• **Artikel & renungan**\n\nAtau hubungi sekretariat gereja langsung untuk informasi yang lebih spesifik.",
        'sources' => []
    ];
}
