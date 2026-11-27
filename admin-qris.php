<?php
declare(strict_types=1);

require_once __DIR__ . '/config/bootstrap.php';
require_once __DIR__ . '/config/qris.php';

$error = '';
$notice = (string) ($_SESSION['qris_admin_notice'] ?? '');
unset($_SESSION['qris_admin_notice']);
$adminPassword = getenv('FURNITUR_ADMIN_PASSWORD');
$adminPasswordHashFile = rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR)
    . DIRECTORY_SEPARATOR . 'furnitur_qris_admin_password.hash';
$storedAdminPasswordHash = is_file($adminPasswordHashFile)
    ? trim((string) file_get_contents($adminPasswordHashFile))
    : '';
$isLocalRequest = in_array((string) ($_SERVER['REMOTE_ADDR'] ?? ''), ['127.0.0.1', '::1'], true);
$isAdminPasswordConfigured = is_string($adminPassword) && $adminPassword !== '';
$isAdminSetupRequired = !$isAdminPasswordConfigured && $storedAdminPasswordHash === '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $submittedToken = (string) ($_POST['_csrf'] ?? '');
    if (!hash_equals(csrfToken(), $submittedToken)) {
        http_response_code(403);
        $error = 'Sesi formulir kedaluwarsa. Muat ulang halaman dan coba lagi.';
    } elseif (isset($_SESSION['qris_admin'])) {
        if (isset($_POST['logout'])) {
            unset($_SESSION['qris_admin']);
            session_regenerate_id(true);
            header('Location: admin-qris.php', true, 303);
            exit;
        }

        $file = $_FILES['qris_image'] ?? null;
        if (!is_array($file)
            || !isset($file['error'], $file['tmp_name'], $file['size'])
            || !is_int($file['error'])
            || !is_string($file['tmp_name'])
            || !is_int($file['size'])) {
            http_response_code(400);
            $error = 'Pilih file gambar QRIS yang ingin diunggah.';
        } elseif ($file['error'] !== UPLOAD_ERR_OK) {
            http_response_code(400);
            $error = $file['error'] === UPLOAD_ERR_NO_FILE
                ? 'Pilih gambar QRIS terlebih dahulu.'
                : 'Gambar gagal diunggah. Pastikan ukurannya tidak lebih dari 5 MB.';
        } elseif (!is_uploaded_file($file['tmp_name']) || (int) $file['size'] < 1 || (int) $file['size'] > 5 * 1024 * 1024) {
            http_response_code(400);
            $error = 'Ukuran gambar harus lebih dari 0 dan maksimal 5 MB.';
        } else {
            $imageInfo = @getimagesize($file['tmp_name']);
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mimeType = $finfo->file($file['tmp_name']);
            $extensions = [
                'image/png' => 'png',
                'image/jpeg' => 'jpg',
                'image/webp' => 'webp',
            ];

            if ($imageInfo === false
                || !isset($extensions[$mimeType])
                || $imageInfo['mime'] !== $mimeType
                || $imageInfo[0] < 100
                || $imageInfo[1] < 100
                || $imageInfo[0] > 6000
                || $imageInfo[1] > 6000) {
                http_response_code(400);
                $error = 'File harus berupa gambar PNG, JPG, atau WebP dengan dimensi 100–6000 piksel.';
            } else {
                $directory = qrisImageDirectory();
                if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
                    http_response_code(500);
                    $error = 'Folder penyimpanan QRIS tidak dapat dibuat.';
                } else {
                    $destination = $directory . DIRECTORY_SEPARATOR . 'qris.' . $extensions[$mimeType];
                    if (!move_uploaded_file($file['tmp_name'], $destination)) {
                        http_response_code(500);
                        $error = 'Gambar QRIS tidak dapat disimpan. Periksa izin tulis folder assets.';
                    } else {
                        foreach (['png', 'jpg', 'webp'] as $extension) {
                            $oldImage = $directory . DIRECTORY_SEPARATOR . 'qris.' . $extension;
                            if ($oldImage !== $destination && is_file($oldImage) && !unlink($oldImage)) {
                                error_log('Could not remove previous QRIS image: ' . $oldImage);
                            }
                        }

                        $_SESSION['qris_admin_notice'] = 'Gambar QRIS berhasil diperbarui.';
                        header('Location: admin-qris.php', true, 303);
                        exit;
                    }
                }
            }
        }
    } else {
        $submittedPassword = (string) ($_POST['admin_password'] ?? '');
        if ($isAdminSetupRequired) {
            $confirmPassword = (string) ($_POST['confirm_password'] ?? '');
            if (!$isLocalRequest) {
                http_response_code(403);
                $error = 'Pengaturan admin pertama kali hanya dapat dilakukan dari komputer server.';
            } elseif (strlen($submittedPassword) < 12) {
                http_response_code(400);
                $error = 'Kata sandi admin harus memiliki minimal 12 karakter.';
            } elseif (!hash_equals($submittedPassword, $confirmPassword)) {
                http_response_code(400);
                $error = 'Konfirmasi kata sandi tidak sama.';
            } else {
                $passwordFile = @fopen($adminPasswordHashFile, 'x');
                if ($passwordFile === false) {
                    $storedAdminPasswordHash = is_file($adminPasswordHashFile)
                        ? trim((string) file_get_contents($adminPasswordHashFile))
                        : '';
                    if ($storedAdminPasswordHash === '') {
                        http_response_code(500);
                        $error = 'Kata sandi admin tidak dapat disimpan. Pastikan folder temporary PHP dapat ditulis.';
                    } else {
                        http_response_code(409);
                        $error = 'Pengaturan admin sudah selesai. Masuk menggunakan kata sandi yang telah dibuat.';
                        $isAdminSetupRequired = false;
                    }
                } else {
                    $passwordHash = password_hash($submittedPassword, PASSWORD_DEFAULT);
                    if ($passwordHash === false
                        || fwrite($passwordFile, $passwordHash . PHP_EOL) === false
                        || !fflush($passwordFile)) {
                        fclose($passwordFile);
                        @unlink($adminPasswordHashFile);
                        http_response_code(500);
                        $error = 'Kata sandi admin tidak dapat disimpan. Coba lagi.';
                    } else {
                        fclose($passwordFile);
                        session_regenerate_id(true);
                        $_SESSION['qris_admin'] = true;
                        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
                        header('Location: admin-qris.php', true, 303);
                        exit;
                    }
                }
            }
        } elseif ($isAdminPasswordConfigured && hash_equals($adminPassword, $submittedPassword)) {
            session_regenerate_id(true);
            $_SESSION['qris_admin'] = true;
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
            header('Location: admin-qris.php', true, 303);
            exit;
        } elseif (!$isAdminPasswordConfigured
            && $storedAdminPasswordHash !== ''
            && password_verify($submittedPassword, $storedAdminPasswordHash)) {
            session_regenerate_id(true);
            $_SESSION['qris_admin'] = true;
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
            header('Location: admin-qris.php', true, 303);
            exit;
        } elseif (!$isAdminPasswordConfigured && $storedAdminPasswordHash === '') {
            http_response_code(503);
            $error = 'Akses admin belum dikonfigurasi. Muat ulang halaman untuk memulai pengaturan admin.';
        } else {
            http_response_code(403);
            $error = 'Kata sandi admin tidak sesuai.';
        }
    }
}

$imageExists = qrisImageFile() !== null;
?>
<!DOCTYPE html>
<html lang="id">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <link rel="stylesheet" href="style.css?v=20261008-qris-admin" />
    <title>Kelola QRIS | Furni.shop</title>
  </head>
  <body class="orders-page">
    <header class="orders-header">
      <a href="index.php" class="logo">furni.shop</a>
      <a class="orders-back" href="orders.php">Pesanan Saya</a>
    </header>
    <main class="orders-container">
      <h1 class="section__header">Kelola QRIS</h1>
      <p class="orders-intro">Unggah gambar QRIS resmi toko agar pelanggan dapat memindainya saat memilih metode QRIS.</p>
      <?php if ($notice !== ''): ?>
        <p class="orders-success" role="status"><?= escapeHtml($notice) ?></p>
      <?php endif; ?>
      <?php if ($error !== ''): ?>
        <p class="orders-error" role="alert"><?= escapeHtml($error) ?></p>
      <?php endif; ?>
      <?php if (!isset($_SESSION['qris_admin']) && $isAdminSetupRequired): ?>
        <section class="payment-card">
          <form class="qris-admin-form" method="post" action="admin-qris.php">
            <input type="hidden" name="_csrf" value="<?= escapeHtml(csrfToken()) ?>" />
            <label for="admin-password">Buat kata sandi admin (minimal 12 karakter)</label>
            <input id="admin-password" name="admin_password" type="password" autocomplete="new-password" minlength="12" required />
            <label for="confirm-password">Konfirmasi kata sandi</label>
            <input id="confirm-password" name="confirm_password" type="password" autocomplete="new-password" minlength="12" required />
            <button class="payment-submit" type="submit">Atur kata sandi admin</button>
          </form>
          <p class="qris-admin-help">Pengaturan pertama kali hanya tersedia dari komputer server. Kata sandi disimpan dalam bentuk hash di luar folder situs.</p>
        </section>
      <?php elseif (!isset($_SESSION['qris_admin'])): ?>
        <section class="payment-card">
          <form class="qris-admin-form" method="post" action="admin-qris.php">
            <input type="hidden" name="_csrf" value="<?= escapeHtml(csrfToken()) ?>" />
            <label for="admin-password">Kata sandi admin</label>
            <input id="admin-password" name="admin_password" type="password" autocomplete="current-password" required />
            <button class="payment-submit" type="submit">Masuk sebagai admin</button>
          </form>
          <?php if ($isAdminPasswordConfigured): ?>
            <p class="qris-admin-help">Masukkan kata sandi admin yang diatur pada environment Laragon.</p>
          <?php endif; ?>
        </section>
      <?php else: ?>
        <section class="payment-card">
          <?php if ($imageExists): ?>
            <img class="qris-preview" src="qris-image.php?v=<?= (string) filemtime(qrisImageFile()) ?>" alt="QRIS toko yang saat ini digunakan" />
          <?php else: ?>
            <p class="qris-admin-help">Belum ada gambar QRIS. Unggah gambar resmi untuk menampilkannya kepada pelanggan.</p>
          <?php endif; ?>
          <form class="qris-admin-form" method="post" action="admin-qris.php" enctype="multipart/form-data">
            <input type="hidden" name="_csrf" value="<?= escapeHtml(csrfToken()) ?>" />
            <label for="qris-image">Gambar QRIS (PNG, JPG, atau WebP; maks. 5 MB)</label>
            <input id="qris-image" name="qris_image" type="file" accept="image/png,image/jpeg,image/webp" required />
            <button class="payment-submit" type="submit"><?= $imageExists ? 'Ganti gambar QRIS' : 'Unggah QRIS' ?></button>
          </form>
          <form method="post" action="admin-qris.php">
            <input type="hidden" name="_csrf" value="<?= escapeHtml(csrfToken()) ?>" />
            <button class="qris-admin-logout" type="submit" name="logout" value="1">Keluar dari admin</button>
          </form>
        </section>
      <?php endif; ?>
    </main>
  </body>
</html>
