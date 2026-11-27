<?php
declare(strict_types=1);

require_once __DIR__ . '/config/bootstrap.php';
require_once __DIR__ . '/config/database.php';

header('Cache-Control: no-store, private');
header('Referrer-Policy: no-referrer');

$error = '';
$success = false;
$token = (string) ($_POST['token'] ?? $_GET['token'] ?? '');
$tokenIsValid = preg_match('/^[a-f0-9]{64}$/', $token) === 1;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $password = (string) ($_POST['password'] ?? '');
    $passwordConfirm = (string) ($_POST['password-confirm'] ?? '');
    $submittedToken = (string) ($_POST['_csrf'] ?? '');

    if (!hash_equals(csrfToken(), $submittedToken)) {
        http_response_code(403);
        $error = 'Sesi formulir kedaluwarsa. Muat ulang halaman dan coba lagi.';
    } elseif (!$tokenIsValid) {
        $error = 'Tautan reset tidak valid atau sudah kedaluwarsa. Minta tautan baru.';
    } elseif (strlen($password) < 8 || strlen($password) > 72) {
        $error = 'Kata sandi harus terdiri dari 8 sampai 72 byte.';
    } elseif ($password !== $passwordConfirm) {
        $error = 'Kata sandi tidak sama.';
    } else {
        try {
            $pdo = databaseConnection();
            $pdo->beginTransaction();
            $statement = $pdo->prepare(
                'SELECT user_id FROM password_resets
                 WHERE token_hash = :token_hash AND expires_at > UTC_TIMESTAMP()
                 LIMIT 1 FOR UPDATE'
            );
            $statement->execute(['token_hash' => hash('sha256', $token)]);
            $userId = $statement->fetchColumn();

            if ($userId === false) {
                $pdo->rollBack();
                $tokenIsValid = false;
                $error = 'Tautan reset tidak valid atau sudah kedaluwarsa. Minta tautan baru.';
            } else {
                $statement = $pdo->prepare('UPDATE users SET password_hash = :password_hash WHERE id = :user_id');
                $statement->execute([
                    'password_hash' => password_hash($password, PASSWORD_DEFAULT),
                    'user_id' => (int) $userId,
                ]);
                $statement = $pdo->prepare('DELETE FROM password_resets WHERE user_id = :user_id');
                $statement->execute(['user_id' => (int) $userId]);
                $pdo->commit();
                $success = true;
            }
        } catch (PDOException $exception) {
            if (isset($pdo) && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('Password reset completion error: ' . $exception->getMessage());
            http_response_code(503);
            $error = 'Kata sandi belum dapat diperbarui. Pastikan database furnitur dan tabel password_resets sudah tersedia.';
        }
    }
}

if (!$tokenIsValid && !$success && $error === '') {
    $error = 'Tautan reset tidak valid atau sudah kedaluwarsa. Minta tautan baru.';
}
?>
<!DOCTYPE html>
<html lang="id">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta name="description" content="Buat kata sandi baru untuk akun Furni.shop." />
    <link rel="stylesheet" href="style.css" />
    <title>Atur ulang kata sandi | Furni.shop</title>
  </head>
  <body class="auth-page">
    <main class="auth-layout">
      <aside class="auth-aside">
        <a href="index.php" class="logo">furni.shop</a>
        <div>
          <h1>Kata sandi baru.</h1>
          <p>Buat kata sandi baru agar Anda dapat kembali masuk ke akun Furni.shop.</p>
        </div>
        <p class="auth-aside__footer">Jaga keamanan akun Anda.</p>
      </aside>
      <section class="auth-form-wrap" aria-labelledby="reset-password-title">
        <div class="auth-form">
          <h2 id="reset-password-title">Atur ulang kata sandi</h2>
          <?php if ($success): ?>
            <p class="auth-status" role="status">Kata sandi berhasil diperbarui. Silakan masuk dengan kata sandi baru.</p>
            <p class="auth-switch"><a href="login.php">Masuk ke akun</a></p>
          <?php else: ?>
            <p class="auth-form__intro">Kata sandi harus terdiri dari 8 sampai 72 byte.</p>
            <?php if ($tokenIsValid): ?>
              <form method="post" action="reset-password.php">
                <input type="hidden" name="_csrf" value="<?= escapeHtml(csrfToken()) ?>" />
                <input type="hidden" name="token" value="<?= escapeHtml($token) ?>" />
                <div class="auth-field">
                  <label for="new-password">Kata sandi baru</label>
                  <input id="new-password" name="password" type="password" autocomplete="new-password" minlength="8" required />
                </div>
                <div class="auth-field">
                  <label for="confirm-password">Ulangi kata sandi</label>
                  <input id="confirm-password" name="password-confirm" type="password" autocomplete="new-password" minlength="8" required />
                </div>
                <button class="auth-submit" type="submit">Simpan kata sandi baru</button>
                <p class="auth-status" role="alert"><?= escapeHtml($error) ?></p>
              </form>
            <?php else: ?>
              <p class="auth-status" role="alert"><?= escapeHtml($error) ?></p>
              <p class="auth-switch"><a href="forgot-password.php">Minta tautan reset baru</a></p>
            <?php endif; ?>
          <?php endif; ?>
        </div>
      </section>
    </main>
  </body>
</html>
