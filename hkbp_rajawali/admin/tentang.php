
<?php
require __DIR__ . '/../config.php';
admin_required();

$pesan = '';
$error = '';

function adminTentangH($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function simpanFotoPengurus($field = 'foto') {
    if (
        !isset($_FILES[$field]) ||
        $_FILES[$field]['error'] === UPLOAD_ERR_NO_FILE
    ) {
        return null;
    }

    if ($_FILES[$field]['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Foto gagal diunggah.');
    }

    if ($_FILES[$field]['size'] > 5 * 1024 * 1024) {
        throw new RuntimeException('Ukuran foto maksimal 5 MB.');
    }

    $tmp = $_FILES[$field]['tmp_name'];
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($tmp);

    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp'
    ];

    if (!isset($allowed[$mime])) {
        throw new RuntimeException('Foto harus JPG, PNG, atau WEBP.');
    }

    $folder = __DIR__ . '/../uploads/pengurus/';

    if (!is_dir($folder) && !mkdir($folder, 0755, true)) {
        throw new RuntimeException('Folder upload tidak bisa dibuat.');
    }

    $filename = bin2hex(random_bytes(16)) . '.' . $allowed[$mime];

    if (!move_uploaded_file($tmp, $folder . $filename)) {
        throw new RuntimeException('Foto gagal disimpan.');
    }

    return $filename;
}

function hapusFileFoto($filename) {
    if (!$filename) {
        return;
    }

    // Hanya izinkan nama file, bukan path dari input pengguna.
    $filename = basename($filename);
    $path = __DIR__ . '/../uploads/pengurus/' . $filename;

    if (is_file($path)) {
        unlink($path);
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $aksi = $_POST['aksi'] ?? '';

        // Informasi Tentang Kami
        if ($aksi === 'info') {
            $judul = trim($_POST['judul'] ?? '');
            $deskripsi = trim($_POST['deskripsi'] ?? '');

            if ($judul === '' || $deskripsi === '') {
                throw new RuntimeException('Judul dan deskripsi wajib diisi.');
            }

            $st = $pdo->prepare(
                'UPDATE about_content SET title=?, description=? WHERE id=1'
            );
            $st->execute([$judul, $deskripsi]);

            $pesan = 'Informasi berhasil disimpan.';
        }

        // Tambah pengurus
        elseif ($aksi === 'tambah_pengurus') {
            $jabatan = trim($_POST['jabatan'] ?? '');
            $nama = trim($_POST['nama'] ?? '');
            $keterangan = trim($_POST['keterangan'] ?? '');
            $urutan = (int)($_POST['urutan'] ?? 0);

            if ($jabatan === '' || $nama === '') {
                throw new RuntimeException('Jabatan dan nama wajib diisi.');
            }

            $foto = simpanFotoPengurus();

            try {
                $st = $pdo->prepare(
                    'INSERT INTO functional_structure
                    (position_name, person_name, description, sort_order, photo)
                    VALUES (?, ?, ?, ?, ?)'
                );
                $st->execute([$jabatan, $nama, $keterangan, $urutan, $foto]);
            } catch (Throwable $ex) {
                hapusFileFoto($foto);
                throw $ex;
            }

            $pesan = 'Pengurus berhasil ditambahkan.';
        }

        // Edit pengurus
        elseif ($aksi === 'edit_pengurus') {
            $id = (int)($_POST['id'] ?? 0);
            $jabatan = trim($_POST['jabatan'] ?? '');
            $nama = trim($_POST['nama'] ?? '');
            $keterangan = trim($_POST['keterangan'] ?? '');
            $urutan = (int)($_POST['urutan'] ?? 0);

            if ($id < 1 || $jabatan === '' || $nama === '') {
                throw new RuntimeException('Data pengurus tidak valid.');
            }

            $st = $pdo->prepare(
                'SELECT photo FROM functional_structure WHERE id=?'
            );
            $st->execute([$id]);
            $lama = $st->fetch(PDO::FETCH_ASSOC);

            if (!$lama) {
                throw new RuntimeException('Pengurus tidak ditemukan.');
            }

            $fotoBaru = simpanFotoPengurus();
            $fotoFinal = $fotoBaru ?? $lama['photo'];

            try {
                $st = $pdo->prepare(
                    'UPDATE functional_structure
                    SET position_name=?, person_name=?, description=?,
                        sort_order=?, photo=?
                    WHERE id=?'
                );
                $st->execute([
                    $jabatan, $nama, $keterangan,
                    $urutan, $fotoFinal, $id
                ]);
            } catch (Throwable $ex) {
                hapusFileFoto($fotoBaru);
                throw $ex;
            }

            if ($fotoBaru && $lama['photo']) {
                hapusFileFoto($lama['photo']);
            }

            $pesan = 'Data pengurus berhasil diperbarui.';
        }

        // Hapus pengurus dan fotonya
        elseif ($aksi === 'hapus_pengurus') {
            $id = (int)($_POST['id'] ?? 0);

            $st = $pdo->prepare(
                'SELECT photo FROM functional_structure WHERE id=?'
            );
            $st->execute([$id]);
            $lama = $st->fetch(PDO::FETCH_ASSOC);

            if ($lama) {
                $st = $pdo->prepare(
                    'DELETE FROM functional_structure WHERE id=?'
                );
                $st->execute([$id]);

                hapusFileFoto($lama['photo']);
            }

            $pesan = 'Pengurus berhasil dihapus.';
        }

        // Tambah atau edit unit pelayanan
        elseif (in_array($aksi, ['tambah_unit', 'edit_unit'], true)) {
            $id = (int)($_POST['id'] ?? 0);
            $bidang = $_POST['bidang'] ?? '';
            $nama = trim($_POST['nama'] ?? '');
            $keterangan = trim($_POST['keterangan'] ?? '');
            $urutan = (int)($_POST['urutan'] ?? 0);

            if (
                !in_array($bidang, ['Koinonia', 'Marturia', 'Diakonia'], true)
                || $nama === ''
            ) {
                throw new RuntimeException('Bidang dan nama unit wajib diisi.');
            }

            if ($aksi === 'tambah_unit') {
                $st = $pdo->prepare(
                    'INSERT INTO ministry_units
                    (ministry, unit_name, description, sort_order)
                    VALUES (?, ?, ?, ?)'
                );
                $st->execute([$bidang, $nama, $keterangan, $urutan]);
                $pesan = 'Unit pelayanan berhasil ditambahkan.';
            } else {
                $st = $pdo->prepare(
                    'UPDATE ministry_units
                    SET ministry=?, unit_name=?, description=?, sort_order=?
                    WHERE id=?'
                );
                $st->execute([
                    $bidang, $nama, $keterangan, $urutan, $id
                ]);
                $pesan = 'Unit pelayanan berhasil diperbarui.';
            }
        }

        elseif ($aksi === 'hapus_unit') {
            $st = $pdo->prepare('DELETE FROM ministry_units WHERE id=?');
            $st->execute([(int)($_POST['id'] ?? 0)]);
            $pesan = 'Unit pelayanan berhasil dihapus.';
        }

        else {
            throw new RuntimeException('Aksi tidak dikenal.');
        }

    } catch (Throwable $ex) {
        $error = $ex instanceof RuntimeException
            ? $ex->getMessage()
            : 'Terjadi kesalahan. Periksa database dan konfigurasi PHP.';
    }
}

$info = $pdo->query(
    'SELECT * FROM about_content WHERE id=1'
)->fetch(PDO::FETCH_ASSOC);

$pengurus = $pdo->query(
    'SELECT * FROM functional_structure ORDER BY sort_order, id'
)->fetchAll(PDO::FETCH_ASSOC);

$units = $pdo->query(
    "SELECT * FROM ministry_units
     ORDER BY FIELD(ministry,'Koinonia','Marturia','Diakonia'),
     sort_order, id"
)->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Kelola Tentang Kami</title>
<style>
*{box-sizing:border-box}
body{margin:0;background:#f8f7f2;color:#28201c;font-family:Arial,sans-serif}
.wrap{max-width:1050px;margin:35px auto;padding:0 18px 60px}
.panel{background:#fff;border:1px solid #e7ddd2;padding:24px;margin:20px 0}
h1,h2{color:#a21f24}
label{display:block;font-weight:bold;margin:12px 0 6px}
input,textarea,select{width:100%;padding:11px;border:1px solid #d8cec5;border-radius:5px;font:inherit}
textarea{min-height:90px;resize:vertical}
button,.btn{display:inline-block;margin-top:12px;padding:11px 15px;background:#a21f24;color:white;border:0;border-radius:5px;text-decoration:none;cursor:pointer;font-weight:bold}
.danger{background:#782020}
.secondary{background:#54453d}
.grid{display:grid;grid-template-columns:1fr 1fr;gap:14px}
.entry{border:1px solid #e7ddd2;padding:18px;margin-top:16px}
.notice{padding:12px;background:#e1f4e5;color:#14532d}
.error{padding:12px;background:#fee2e2;color:#991b1b}
.photo-preview{width:110px;height:125px;object-fit:cover;border-radius:8px;border:1px solid #ddd;margin-top:8px}
@media(max-width:600px){.grid{grid-template-columns:1fr}.panel{padding:16px}}
</style>
</head>
<body>
<div class="wrap">

<a class="btn secondary" href="index.php">← Dashboard Admin</a>
<a class="btn secondary" href="../tentang.php" target="_blank">Lihat Halaman Publik</a>

<h1>Kelola Tentang Kami</h1>
<p>Kelola informasi gereja, struktur fungsional, foto pengurus, dan pohon pelayanan.</p>

<?php if ($pesan): ?><p class="notice"><?= adminTentangH($pesan) ?></p><?php endif; ?>
<?php if ($error): ?><p class="error"><?= adminTentangH($error) ?></p><?php endif; ?>

<section class="panel">
<h2>Informasi Tentang Kami</h2>
<form method="post">
<input type="hidden" name="aksi" value="info">
<label>Judul</label>
<input name="judul" required value="<?= adminTentangH($info['title'] ?? '') ?>">
<label>Deskripsi</label>
<textarea name="deskripsi" required><?= adminTentangH($info['description'] ?? '') ?></textarea>
<button type="submit">Simpan Informasi</button>
</form>
</section>

<section class="panel">
<h2>Struktur Fungsional</h2>

<h3>Tambah Pengurus</h3>
<form method="post" enctype="multipart/form-data">
<input type="hidden" name="aksi" value="tambah_pengurus">

<div class="grid">
<div>
<label>Jabatan</label>
<input name="jabatan" required placeholder="Contoh: Pendeta Resort">
</div>
<div>
<label>Nama</label>
<input name="nama" required placeholder="Nama pengurus">
</div>
</div>

<label>Keterangan</label>
<input name="keterangan" placeholder="Keterangan tambahan">

<label>Foto Pengurus (JPG, PNG, WEBP, maksimal 5 MB)</label>
<input type="file" name="foto" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">

<label>Urutan tampil</label>
<input type="number" name="urutan" value="0">

<button type="submit">Tambah Pengurus</button>
</form>

<h3>Daftar Pengurus</h3>
<?php foreach ($pengurus as $p): ?>
<div class="entry">
<form method="post" enctype="multipart/form-data">
<input type="hidden" name="aksi" value="edit_pengurus">
<input type="hidden" name="id" value="<?= (int)$p['id'] ?>">

<?php if (!empty($p['photo'])): ?>
<label>Foto saat ini</label>
<img class="photo-preview"
     src="../uploads/pengurus/<?= rawurlencode(basename($p['photo'])) ?>"
     alt="Foto pengurus">
<?php endif; ?>

<div class="grid">
<div>
<label>Jabatan</label>
<input name="jabatan" required value="<?= adminTentangH($p['position_name']) ?>">
</div>
<div>
<label>Nama</label>
<input name="nama" required value="<?= adminTentangH($p['person_name']) ?>">
</div>
</div>

<label>Keterangan</label>
<input name="keterangan" value="<?= adminTentangH($p['description'] ?? '') ?>">

<label>Ganti Foto (kosongkan jika tidak ingin mengganti)</label>
<input type="file" name="foto" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">

<label>Urutan tampil</label>
<input type="number" name="urutan" value="<?= (int)$p['sort_order'] ?>">

<button type="submit">Simpan Perubahan</button>
</form>

<form method="post" onsubmit="return confirm('Hapus pengurus beserta fotonya?')">
<input type="hidden" name="aksi" value="hapus_pengurus">
<input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
<button class="danger" type="submit">Hapus Pengurus</button>
</form>
</div>
<?php endforeach; ?>

<?php if (!$pengurus): ?>
<p>Belum ada pengurus. Tambahkan melalui formulir di atas.</p>
<?php endif; ?>
</section>

<section class="panel">
<h2>Pohon Pelayanan Gereja</h2>

<h3>Tambah Unit Pelayanan</h3>
<form method="post">
<input type="hidden" name="aksi" value="tambah_unit">

<label>Bidang</label>
<select name="bidang" required>
<option value="Koinonia">Koinonia - Persekutuan</option>
<option value="Marturia">Marturia - Kesaksian</option>
<option value="Diakonia">Diakonia - Pelayanan Kasih</option>
</select>

<label>Nama unit</label>
<input name="nama" required placeholder="Contoh: Sekolah Minggu">

<label>Keterangan</label>
<input name="keterangan" placeholder="Deskripsi unit">

<label>Urutan tampil</label>
<input type="number" name="urutan" value="0">

<button type="submit">Tambah Unit</button>
</form>

<h3>Daftar Unit Pelayanan</h3>
<?php foreach ($units as $u): ?>
<div class="entry">
<form method="post">
<input type="hidden" name="aksi" value="edit_unit">
<input type="hidden" name="id" value="<?= (int)$u['id'] ?>">

<label>Bidang</label>
<select name="bidang" required>
<?php foreach (['Koinonia','Marturia','Diakonia'] as $b): ?>
<option value="<?= adminTentangH($b) ?>" <?= $u['ministry']===$b?'selected':'' ?>>
<?= adminTentangH($b) ?>
</option>
<?php endforeach; ?>
</select>

<label>Nama unit</label>
<input name="nama" required value="<?= adminTentangH($u['unit_name']) ?>">

<label>Keterangan</label>
<input name="keterangan" value="<?= adminTentangH($u['description'] ?? '') ?>">

<label>Urutan tampil</label>
<input type="number" name="urutan" value="<?= (int)$u['sort_order'] ?>">

<button type="submit">Simpan Perubahan</button>
</form>

<form method="post" onsubmit="return confirm('Hapus unit pelayanan ini?')">
<input type="hidden" name="aksi" value="hapus_unit">
<input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
<button class="danger" type="submit">Hapus Unit</button>
</form>
</div>
<?php endforeach; ?>

<?php if (!$units): ?>
<p>Belum ada unit pelayanan. Tambahkan melalui formulir di atas.</p>
<?php endif; ?>
</section>

</div>
</body>
</html>
