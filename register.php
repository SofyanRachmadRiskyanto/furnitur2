<?php
declare(strict_types=1);

require_once __DIR__ . '/config/bootstrap.php';

$error = '';
$name = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim((string) ($_POST['name'] ?? ''));
    $email = trim((string) ($_POST['email'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $passwordConfirm = (string) ($_POST['password-confirm'] ?? '');
    $submittedToken = (string) ($_POST['_csrf'] ?? '');

    if (!hash_equals(csrfToken(), $submittedToken)) {
        http_response_code(403);
        $error = 'Sesi formulir kedaluwarsa. Muat ulang halaman dan coba lagi.';
    } elseif ($name === '' || strlen($name) > 150 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Masukkan nama dan alamat email yang valid.';
    } elseif (strlen($password) < 8 || strlen($password) > 72) {
        $error = 'Kata sandi harus terdiri dari 8 sampai 72 byte.';
    } elseif ($password !== $passwordConfirm) {
        $error = 'Kata sandi tidak sama.';
    } else {
        try {
            require_once __DIR__ . '/config/database.php';
            $pdo = databaseConnection();
            $statement = $pdo->prepare(
                'INSERT INTO users (name, email, password_hash) VALUES (:name, :email, :password_hash)'
            );
            $statement->execute([
                'name' => $name,
                'email' => $email,
                'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            ]);

            session_regenerate_id(true);
            $_SESSION['user'] = [
                'id' => (int) $pdo->lastInsertId(),
                'name' => $name,
                'email' => $email,
            ];
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

            header('Location: index.php', true, 303);
            exit;
        } catch (PDOException $exception) {
            if ($exception->getCode() === '23000') {
                $error = 'Email tersebut sudah terdaftar.';
            } else {
                error_log('Database registration error: ' . $exception->getMessage());
                http_response_code(503);
                $error = 'Database belum dapat diakses. Pastikan MySQL Laragon aktif dan database furnitur sudah dibuat.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta name="description" content="Buat akun Furni.shop." />
    <link
      href="https://cdn.jsdelivr.net/npm/remixicon@4.9.0/fonts/remixicon.css"
      rel="stylesheet"
    />
    <link rel="stylesheet" href="style.css" />
    <title>Daftar | Furni.shop</title>
  </head>
  <body class="auth-page">
    <main class="auth-layout">
      <aside class="auth-aside">
        <a href="index.php" class="logo">furni.shop</a>
        <div>
          <h1>Buat ruang yang terasa seperti rumah.</h1>
          <p>Buat akun untuk menikmati pengalaman belanja furnitur yang lebih mudah.</p>
        </div>
        <p class="auth-aside__footer">Mulai wujudkan rumah impian Anda.</p>
      </aside>
      <section class="auth-form-wrap" aria-labelledby="register-title">
        <form class="auth-form" method="post" action="register.php">
          <h2 id="register-title">Buat akun</h2>
          <p class="auth-form__intro">Isi informasi berikut untuk mendaftar.</p>
          <input type="hidden" name="_csrf" value="<?= escapeHtml(csrfToken()) ?>" />
          <div class="auth-field">
            <label for="register-name">Nama lengkap</label>
            <input id="register-name" name="name" type="text" autocomplete="name" maxlength="150" value="<?= escapeHtml($name) ?>" required />
          </div>
          <div class="auth-field">
            <label for="register-email">Alamat email</label>
            <input id="register-email" name="email" type="email" autocomplete="email" maxlength="254" value="<?= escapeHtml($email) ?>" required />
          </div>
          <div class="auth-field">
            <label for="register-password">Kata sandi</label>
            <input id="register-password" name="password" type="password" autocomplete="new-password" minlength="8" required />
          </div>
          <div class="auth-field">
            <label for="register-password-confirm">Ulangi kata sandi</label>
            <input id="register-password-confirm" name="password-confirm" type="password" autocomplete="new-password" minlength="8" required />
          </div>
          <button class="auth-submit" type="submit">Daftar</button>
          <p class="auth-status" aria-live="polite"><?= escapeHtml($error) ?></p>
          <p class="auth-switch">Sudah punya akun? <a href="login.php">Masuk</a></p>
        </form>
      </section>
    </main>
    <script src="auth.js"></script>
  </body>
</html>
