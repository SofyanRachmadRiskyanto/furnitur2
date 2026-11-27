<?php
declare(strict_types=1);

require_once __DIR__ . '/config/bootstrap.php';
require_once __DIR__ . '/config/login_authenticator.php';

$error = '';
$email = '';
$flash = (string) ($_SESSION['flash'] ?? '');
unset($_SESSION['flash']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim((string) ($_POST['email'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $submittedToken = (string) ($_POST['_csrf'] ?? '');

    if (!hash_equals(csrfToken(), $submittedToken)) {
        http_response_code(403);
        $error = 'Sesi formulir kedaluwarsa. Muat ulang halaman dan coba lagi.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
        $error = 'Email atau kata sandi tidak valid.';
    } else {
        try {
            require_once __DIR__ . '/config/database.php';
            $authenticator = new LoginAuthenticator(
                new PdoLoginUserRepository(databaseConnection())
            );
            $user = $authenticator->authenticate($email, $password);

            if ($user && password_verify($password, $user['password_hash'])) {
                session_regenerate_id(true);
                $_SESSION['user'] = [
                    'id' => (int) $user['id'],
                    'name' => $user['name'],
                    'email' => $user['email'],
                ];
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

                header('Location: index.php', true, 303);
                exit;
            }

            $error = 'Email atau kata sandi salah.';
        } catch (PDOException $exception) {
            error_log('Database login error: ' . $exception->getMessage());
            http_response_code(503);
            $error = 'Database belum dapat diakses. Pastikan MySQL Laragon aktif dan database furnitur sudah dibuat.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta name="description" content="Masuk ke akun Furni.shop." />
    <link
      href="https://cdn.jsdelivr.net/npm/remixicon@4.9.0/fonts/remixicon.css"
      rel="stylesheet"
    />
    <link rel="stylesheet" href="style.css" />
    <title>Masuk | Furni.shop</title>
  </head>
  <body class="auth-page">
    <main class="auth-layout">
      <aside class="auth-aside">
        <a href="index.php" class="logo">furni.shop</a>
        <div>
          <h1>Selamat datang kembali.</h1>
          <p>Masuk untuk melanjutkan menemukan furnitur yang cocok untuk rumah Anda.</p>
        </div>
        <p class="auth-aside__footer">Temukan kenyamanan di setiap sudut rumah.</p>
      </aside>
      <section class="auth-form-wrap" aria-labelledby="login-title">
        <form class="auth-form" method="post" action="login.php">
          <h2 id="login-title">Masuk ke akun</h2>
          <p class="auth-form__intro">Masukkan email dan kata sandi Anda.</p>
          <?php if ($flash !== ''): ?>
            <p class="auth-status" role="status"><?= escapeHtml($flash) ?></p>
          <?php endif; ?>
          <input type="hidden" name="_csrf" value="<?= escapeHtml(csrfToken()) ?>" />
          <div class="auth-field">
            <label for="login-email">Alamat email</label>
            <input id="login-email" name="email" type="email" autocomplete="email" value="<?= escapeHtml($email) ?>" required />
          </div>
          <div class="auth-field">
            <label for="login-password">Kata sandi</label>
            <input id="login-password" name="password" type="password" autocomplete="current-password" required />
            <a class="auth-forgot-link" href="forgot-password.php">Lupa kata sandi?</a>
          </div>
          <button class="auth-submit" type="submit">Masuk</button>
          <p class="auth-status" aria-live="polite"><?= escapeHtml($error) ?></p>
          <p class="auth-switch">Belum punya akun? <a href="register.php">Daftar sekarang</a></p>
        </form>
      </section>
    </main>
  </body>
</html>
