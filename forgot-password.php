<?php
declare(strict_types=1);

require_once __DIR__ . '/config/bootstrap.php';
require_once __DIR__ . '/config/database.php';

$error = '';
$message = '';
$email = '';
$resetToken = (string) ($_GET['token'] ?? '');
$showPasswordForm = false;

if ($resetToken !== '') {
    if (preg_match('/^[a-f0-9]{64}$/', $resetToken) !== 1) {
        $error = 'Tautan reset tidak valid atau sudah kedaluwarsa. Minta tautan baru.';
    } else {
        try {
            $pdo = databaseConnection();
            $statement = $pdo->prepare(
                'SELECT 1 FROM password_resets
                 WHERE token_hash = :token_hash AND expires_at > UTC_TIMESTAMP()
                 LIMIT 1'
            );
            $statement->execute(['token_hash' => hash('sha256', $resetToken)]);
            $showPasswordForm = $statement->fetchColumn() !== false;

            if (!$showPasswordForm) {
                $error = 'Tautan reset tidak valid atau sudah kedaluwarsa. Minta tautan baru.';
            }
        } catch (PDOException $exception) {
            error_log('Password reset token lookup error: ' . $exception->getMessage());
            http_response_code(503);
            $error = 'Tautan reset belum dapat diperiksa. Pastikan database furnitur dan tabel password_resets sudah tersedia.';
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$showPasswordForm) {
    $email = trim((string) ($_POST['email'] ?? ''));
    $submittedToken = (string) ($_POST['_csrf'] ?? '');

    if (!hash_equals(csrfToken(), $submittedToken)) {
        http_response_code(403);
        $error = 'Sesi formulir kedaluwarsa. Muat ulang halaman dan coba lagi.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Masukkan alamat email yang valid.';
    } else {
        $baseUrl = getenv('FURNITUR_BASE_URL') ?: '';
        $mailFrom = getenv('FURNITUR_MAIL_FROM') ?: '';
        $parsedBaseUrl = parse_url($baseUrl);
        $validBaseUrl = filter_var($baseUrl, FILTER_VALIDATE_URL)
            && is_array($parsedBaseUrl)
            && in_array($parsedBaseUrl['scheme'] ?? '', ['http', 'https'], true)
            && isset($parsedBaseUrl['host'])
            && !isset($parsedBaseUrl['user'])
            && !isset($parsedBaseUrl['pass'])
            && !isset($parsedBaseUrl['query'])
            && !isset($parsedBaseUrl['fragment']);

        if (!$validBaseUrl || !filter_var($mailFrom, FILTER_VALIDATE_EMAIL)) {
            http_response_code(503);
            $error = 'Layanan pemulihan kata sandi belum dikonfigurasi. Silakan hubungi administrator.';
        } else {
            try {
                $pdo = databaseConnection();
                $statement = $pdo->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
                $statement->execute(['email' => $email]);
                $userId = $statement->fetchColumn();

                if ($userId !== false) {
                    $token = bin2hex(random_bytes(32));
                    $tokenHash = hash('sha256', $token);
                    $statement = $pdo->prepare(
                        'INSERT INTO password_resets (user_id, token_hash, expires_at)
                         VALUES (:user_id, :token_hash, DATE_ADD(UTC_TIMESTAMP(), INTERVAL 1 HOUR))
                         ON DUPLICATE KEY UPDATE
                           token_hash = VALUES(token_hash),
                           expires_at = VALUES(expires_at),
                           created_at = CURRENT_TIMESTAMP'
                    );
                    $statement->execute([
                        'user_id' => (int) $userId,
                        'token_hash' => $tokenHash,
                    ]);

                    $resetUrl = rtrim($baseUrl, '/') . '/forgot-password.php?token=' . urlencode($token);
                    $subject = 'Atur ulang kata sandi Furni.shop';
                    $body = "Kami menerima permintaan untuk mengatur ulang kata sandi akun Furni.shop Anda.\n\n"
                        . "Buka tautan berikut dalam satu jam untuk membuat kata sandi baru:\n"
                        . $resetUrl
                        . "\n\nJika Anda tidak meminta perubahan ini, abaikan email ini.";
                    $headers = "From: {$mailFrom}\r\n"
                        . "Content-Type: text/plain; charset=UTF-8\r\n"
                        . "X-Mailer: PHP/" . PHP_VERSION;

                    if (!mail($email, $subject, $body, $headers)) {
                        $statement = $pdo->prepare(
                            'DELETE FROM password_resets WHERE user_id = :user_id AND token_hash = :token_hash'
                        );
                        $statement->execute([
                            'user_id' => (int) $userId,
                            'token_hash' => $tokenHash,
                        ]);
                        error_log('Password reset email could not be sent.');
                    }
                }

                $message = 'Jika alamat email terdaftar dan layanan email tersedia, instruksi untuk mengatur ulang kata sandi akan dikirim.';
            } catch (PDOException $exception) {
                error_log('Password reset request error: ' . $exception->getMessage());
                http_response_code(503);
                $error = 'Permintaan belum dapat diproses. Pastikan database furnitur dan tabel password_resets sudah tersedia.';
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
    <meta name="description" content="Minta tautan untuk mengatur ulang kata sandi Furni.shop." />
    <link rel="stylesheet" href="style.css" />
    <title>Lupa kata sandi | Furni.shop</title>
  </head>
  <body class="auth-page">
    <main class="auth-layout">
      <aside class="auth-aside">
        <a href="index.php" class="logo">furni.shop</a>
        <div>
          <h1>Atur ulang kata sandi.</h1>
          <p>Kami akan mengirimkan tautan untuk membuat kata sandi baru ke email akun Anda.</p>
        </div>
        <p class="auth-aside__footer">Akses kembali akun Furni.shop Anda.</p>
      </aside>
      <section class="auth-form-wrap" aria-labelledby="forgot-password-title">
        <?php if ($showPasswordForm): ?>
          <form class="auth-form" method="post" action="reset-password.php">
            <h2 id="forgot-password-title">Atur ulang kata sandi</h2>
            <p class="auth-form__intro">Kata sandi harus terdiri dari 8 sampai 72 byte.</p>
            <input type="hidden" name="_csrf" value="<?= escapeHtml(csrfToken()) ?>" />
            <input type="hidden" name="token" value="<?= escapeHtml($resetToken) ?>" />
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
        <form class="auth-form" method="post" action="forgot-password.php">
          <h2 id="forgot-password-title">Lupa kata sandi?</h2>
          <p class="auth-form__intro">Masukkan email yang Anda gunakan saat mendaftar.</p>
          <?php if ($message !== ''): ?>
            <p class="auth-status" role="status"><?= escapeHtml($message) ?></p>
          <?php endif; ?>
          <input type="hidden" name="_csrf" value="<?= escapeHtml(csrfToken()) ?>" />
          <div class="auth-field">
            <label for="reset-email">Reset password</label>
            <input id="reset-email" name="email" type="email" autocomplete="email" maxlength="254" value="<?= escapeHtml($email) ?>" required />
          </div>
          <button class="auth-submit" type="submit">Kirim tautan reset</button>
          <p class="auth-status" role="alert"><?= escapeHtml($error) ?></p>
          <p class="auth-switch"><a href="login.php">Kembali ke halaman masuk</a></p>
        </form>
        <?php endif; ?>
      </section>
    </main>
  </body>
</html>
