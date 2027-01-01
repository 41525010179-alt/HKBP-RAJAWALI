
<?php
require __DIR__ . '/../config.php';

if (!empty($_SESSION['admin_id'])) {
    header('Location: index.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    $st = $pdo->prepare(
        'SELECT id, username, password_hash FROM admins WHERE username = ?'
    );
    $st->execute([$username]);
    $a = $st->fetch();

    if ($a && password_verify($password, $a['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['admin_id'] = $a['id'];
        $_SESSION['admin_username'] = $a['username'];

        header('Location: index.php');
        exit;
    }

    $error = 'Username atau kata sandi salah.';
}
?>
<!DOCTYPE html>
<html lang="id">
        <link rel="icon" type="image/png" href="assets/logo.png">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Login | HKBP Rajawali</title>
    <link rel="icon" type="image/png" href="../assets/logo.png">
    <link rel="stylesheet" href="../assets/style.css">

    <style>
        * {
            box-sizing: border-box;
        }

        :root {
            --blue: #2196e8;
            --blue-dark: #147fc8;
            --text: #536778;
        }

        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 24px 16px;
            font-family: "Segoe UI", Arial, sans-serif;
            background:
                radial-gradient(
                    circle at 10% 5%,
                    rgba(255, 238, 213, .95),
                    transparent 43%
                ),
                linear-gradient(
                    135deg,
                    #f5f0e5 0%,
                    #dce6eb 52%,
                    #a9d1f5 100%
                );
        }

        .login-container {
            width: 100%;
            max-width: 340px;
            text-align: center;
        }

        .user-icon {
            width: 108px;
            height: 78px;
            margin: 0 auto 17px;
            display: block;
        }

        .church-name {
            margin: 0 0 24px;
            color: #567184;
            font-size: 13px;
            font-weight: 500;
            letter-spacing: 1.3px;
        }

        .login-form {
            width: 100%;
        }

        .input-pill {
            width: 100%;
            height: 43px;
            margin-bottom: 10px;
            padding: 0 13px;
            display: flex;
            align-items: center;
            gap: 10px;
            background: rgba(255, 255, 255, .96);
            border: 1px solid rgba(255, 255, 255, .8);
            border-radius: 30px;
            transition: box-shadow .2s, border-color .2s;
        }

        .input-pill:focus-within {
            border-color: var(--blue);
            box-shadow: 0 0 0 3px rgba(33, 150, 232, .13);
        }

        .input-icon {
            width: 15px;
            height: 15px;
            flex: 0 0 15px;
            color: #87939b;
        }

        .input-pill input {
            width: 100%;
            min-width: 0;
            padding: 0;
            border: 0;
            outline: 0;
            background: transparent;
            color: #334957;
            font-family: inherit;
            font-size: 12px;
        }

        .input-pill input::placeholder {
            color: #87939b;
            font-size: 10px;
            letter-spacing: .7px;
        }

        .login-button {
            width: 165px;
            height: 43px;
            margin-top: 7px;
            border: 0;
            border-radius: 25px;
            background: var(--blue);
            color: #fff;
            font-size: 13px;
            font-weight: 600;
            letter-spacing: .8px;
            cursor: pointer;
            transition: background .2s, transform .2s;
        }

        .login-button:hover {
            background: var(--blue-dark);
            transform: translateY(-1px);
        }

        .login-button:active {
            transform: translateY(0);
        }

        .error-message {
            margin-bottom: 15px;
            padding: 11px 14px;
            border: 1px solid #f1c5c5;
            border-radius: 12px;
            background: rgba(255, 244, 244, .95);
            color: #a52c2c;
            font-size: 12px;
            line-height: 1.5;
        }

        .back-link {
            display: inline-block;
            margin-top: 24px;
            color: #52738b;
            font-size: 12px;
            text-decoration: none;
            transition: color .2s;
        }

        .back-link:hover {
            color: var(--blue-dark);
            text-decoration: underline;
        }

        .footer {
            margin-top: 12px;
            color: #71899a;
            font-size: 10px;
            letter-spacing: .4px;
        }

        @media (max-width: 400px) {
            .login-container {
                max-width: 310px;
            }

            .user-icon {
                width: 98px;
                height: 72px;
            }

            .church-name {
                margin-bottom: 21px;
            }
        }
    </style>
</head>

<body>
    <main class="login-container">

        <!-- Ikon pengguna -->
        <div class="user-icon">
            <img src="../assets/logo.png" alt="Logo HKBP Rajawali">
        </div>

        <p class="church-name">HKBP RAJAWALI PADEMANGAN</p>

        <?php if ($error): ?>
            <div class="error-message" role="alert">
                <?= e($error) ?>
            </div>
        <?php endif; ?>

        <form class="login-form" method="post" action="">

            <label class="input-pill">
                <svg class="input-icon" viewBox="0 0 24 24"
                     fill="currentColor" aria-hidden="true">
                    <path d="M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8Zm0 2c-4 0-7 2-7 4v2h14v-2c0-2-3-4-7-4Z"/>
                </svg>

                <input
                    type="text"
                    name="username"
                    placeholder="USERNAME"
                    autocomplete="username"
                    aria-label="Username"
                    required
                    autofocus
                >
            </label>

            <label class="input-pill">
                <svg class="input-icon" viewBox="0 0 24 24"
                     fill="currentColor" aria-hidden="true">
                    <path d="M17 9h-1V7a4 4 0 0 0-8 0v2H7a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2v-9a2 2 0 0 0-2-2ZM10 7a2 2 0 0 1 4 0v2h-4Zm3 9.7V18h-2v-1.3a2 2 0 1 1 2 0Z"/>
                </svg>

                <input
                    type="password"
                    name="password"
                    placeholder="KATA SANDI"
                    autocomplete="current-password"
                    aria-label="Kata sandi"
                    required
                >
            </label>

            <button class="login-button" type="submit">
                LOGIN
            </button>
        </form>

        <a class="back-link" href="../index.php">
            &larr; Kembali ke website
        </a>

        <div class="footer">
            HKBP Rajawali Pademangan
        </div>

    </main>
</body>
</html>
