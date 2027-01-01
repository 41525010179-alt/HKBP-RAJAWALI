<?php
// Buka file ini satu kali melalui browser untuk membuat admin pertama.
// SETELAH BERHASIL, HAPUS FILE INI DARI SERVER.
require __DIR__.'/../config.php';
$message='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 $username=trim($_POST['username']??'');$password=$_POST['password']??'';
 if(strlen($username)<4 || strlen($password)<12){$message='Username minimal 4 karakter dan kata sandi minimal 12 karakter.';}
 else { $hash=password_hash($password,PASSWORD_DEFAULT);try{$st=$pdo->prepare('INSERT INTO admins(username,password_hash) VALUES(?,?)');$st->execute([$username,$hash]);$message='Admin berhasil dibuat. HAPUS file admin/create_admin.php sekarang.';}catch(PDOException $e){$message='Gagal membuat admin. Username mungkin sudah digunakan.';} }
}
?><!doctype html><html lang="id">
    <link rel="icon" type="image/png" href="assets/logo.png">
    <head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Buat Admin Pertama</title><link rel="stylesheet" href="../assets/style.css"></head><body class="admin-bg"><main class="form-page"><h1>Buat admin pertama</h1><p>Gunakan sekali saja, kemudian hapus file ini dari folder admin.</p><?php if($message): ?><div class="alert"><?= e($message) ?></div><?php endif; ?><form method="post" class="form-card"><label>Username<input name="username" minlength="4" required></label><label>Kata sandi (minimal 12 karakter)<input type="password" name="password" minlength="12" required></label><button class="btn btn-dark full">Buat akun admin</button></form></main></body></html>
