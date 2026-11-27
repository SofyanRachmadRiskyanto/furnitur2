<?php
declare(strict_types=1);

require_once __DIR__ . '/config/bootstrap.php';
require_once __DIR__ . '/config/qris.php';

if (!isset($_SESSION['user']['id'])) {
    $_SESSION['flash'] = 'Silakan masuk untuk melanjutkan pembayaran.';
    header('Location: login.php', true, 303);
    exit;
}

$orderNumber = trim((string) ($_POST['order_number'] ?? $_GET['order'] ?? ''));
if (preg_match('/^ORD-\d{8}-[A-F0-9]{8}$/', $orderNumber) !== 1) {
    http_response_code(400);
    exit('Nomor pesanan tidak valid.');
}

$error = '';
$order = null;
$bankOptions = [
    'bri' => 'BRI',
    'bni' => 'BNI',
    'bank_jatim' => 'Bank Jatim',
    'bca' => 'BCA',
    'mandiri' => 'Mandiri',
];
$selectedBank = '';
$qrisImagePath = qrisImageFile();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $submittedToken = (string) ($_POST['_csrf'] ?? '');
    $method = (string) ($_POST['payment_method'] ?? '');
    $selectedBank = (string) ($_POST['payment_bank'] ?? '');

    if (!hash_equals(csrfToken(), $submittedToken)) {
        http_response_code(403);
        $error = 'Sesi pembayaran kedaluwarsa. Muat ulang halaman dan coba lagi.';
    } elseif (!in_array($method, ['bank_transfer', 'qris', 'cod'], true)) {
        http_response_code(400);
        $error = 'Pilih metode pembayaran yang tersedia.';
    } elseif ($method === 'bank_transfer' && !isset($bankOptions[$selectedBank])) {
        http_response_code(400);
        $error = 'Pilih bank yang tersedia untuk transfer.';
    } else {
        try {
            require_once __DIR__ . '/config/database.php';
            $pdo = databaseConnection();
            $statement = $pdo->prepare(
                'UPDATE orders
                 SET payment_method = :payment_method,
                     payment_status = :payment_status,
                     payment_bank = :payment_bank
                 WHERE order_number = :order_number AND user_id = :user_id'
            );
            $statement->execute([
                'payment_method' => $method,
                'payment_status' => $method === 'cod' ? 'Bayar saat barang diterima' : 'Menunggu pembayaran',
                'payment_bank' => $method === 'bank_transfer' ? $selectedBank : null,
                'order_number' => $orderNumber,
                'user_id' => (int) $_SESSION['user']['id'],
            ]);

            if ($statement->rowCount() === 0) {
                $check = $pdo->prepare(
                    'SELECT payment_method, payment_bank FROM orders WHERE order_number = :order_number AND user_id = :user_id'
                );
                $check->execute([
                    'order_number' => $orderNumber,
                    'user_id' => (int) $_SESSION['user']['id'],
                ]);
                $existing = $check->fetch();
                $savedBank = $method === 'bank_transfer' ? $selectedBank : null;
                if (!$existing || $existing['payment_method'] !== $method || $existing['payment_bank'] !== $savedBank) {
                    http_response_code(404);
                    $error = 'Pesanan tidak ditemukan pada akun Anda.';
                }
            }

            if ($error === '') {
                $_SESSION['payment_notice'] = 'Metode pembayaran untuk ' . $orderNumber . ' berhasil disimpan.';
                header('Location: orders.php', true, 303);
                exit;
            }
        } catch (PDOException $exception) {
            error_log('Payment method update error: ' . $exception->getMessage());
            http_response_code(503);
            $error = 'Metode pembayaran belum dapat disimpan. Pastikan database Laragon aktif dan skema pembayaran sudah diterapkan.';
        }
    }
}

try {
    require_once __DIR__ . '/config/database.php';
    $statement = databaseConnection()->prepare(
        'SELECT order_number, total_amount, payment_method, payment_status, payment_bank
         FROM orders
         WHERE order_number = :order_number AND user_id = :user_id'
    );
    $statement->execute([
        'order_number' => $orderNumber,
        'user_id' => (int) $_SESSION['user']['id'],
    ]);
    $order = $statement->fetch() ?: null;
    if ($order === null) {
        http_response_code(404);
        $error = 'Pesanan tidak ditemukan pada akun Anda.';
    } elseif ($_SERVER['REQUEST_METHOD'] !== 'POST' || $selectedBank === '') {
        $selectedBank = (string) ($order['payment_bank'] ?? '');
    }
} catch (PDOException $exception) {
    error_log('Payment page error: ' . $exception->getMessage());
    http_response_code(503);
    $error = 'Informasi pembayaran belum dapat dimuat. Pastikan database Laragon aktif dan skema pembayaran sudah diterapkan.';
}

function formatPaymentRupiah(int $amount): string
{
    return 'Rp' . number_format($amount, 0, ',', '.');
}
?>
<!DOCTYPE html>
<html lang="id">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <link href="https://cdn.jsdelivr.net/npm/remixicon@4.9.0/fonts/remixicon.css" rel="stylesheet" />
    <link rel="stylesheet" href="style.css?v=20261008-payment" />
    <title>Pembayaran | Furni.shop</title>
  </head>
  <body class="orders-page">
    <header class="orders-header">
      <a href="index.php" class="logo">furni.shop</a>
      <a class="orders-back" href="orders.php">Pesanan Saya</a>
    </header>
    <main class="orders-container">
      <h1 class="section__header">Pembayaran</h1>
      <p class="orders-intro">Pilih metode pembayaran untuk menyelesaikan pesanan Anda.</p>
      <?php if ($order === null): ?>
        <p class="orders-error" role="alert"><?= escapeHtml($error) ?></p>
        <a class="payment-back-link" href="orders.php">Kembali ke pesanan</a>
      <?php else: ?>
        <section class="payment-card" aria-labelledby="payment-order">
          <p class="order-card__label">Nomor pesanan</p>
          <h2 id="payment-order"><?= escapeHtml($order['order_number']) ?></h2>
          <p class="payment-total">Total pembayaran <strong><?= formatPaymentRupiah((int) $order['total_amount']) ?></strong></p>
          <?php if ($error !== ''): ?>
            <p class="orders-error" role="alert"><?= escapeHtml($error) ?></p>
          <?php endif; ?>
          <form method="post" action="payment.php">
            <input type="hidden" name="_csrf" value="<?= escapeHtml(csrfToken()) ?>" />
            <input type="hidden" name="order_number" value="<?= escapeHtml($orderNumber) ?>" />
            <fieldset class="payment-methods">
              <legend>Metode pembayaran</legend>
              <label class="payment-option">
                <input type="radio" name="payment_method" value="bank_transfer" required <?= $order['payment_method'] === 'bank_transfer' ? 'checked' : '' ?> />
                <span>
                  <strong>Transfer bank</strong>
                  <small>Transfer manual. Informasi rekening akan diberikan oleh admin toko.</small>
                </span>
              </label>
              <div class="payment-bank-field" id="payment-bank-field">
                <label for="payment-bank">Pilih bank tujuan</label>
                <select id="payment-bank" name="payment_bank" <?= $order['payment_method'] === 'bank_transfer' ? 'required' : '' ?>>
                  <option value="">Pilih bank</option>
                  <?php foreach ($bankOptions as $bankId => $bankName): ?>
                    <option value="<?= escapeHtml($bankId) ?>" <?= $selectedBank === $bankId ? 'selected' : '' ?>><?= escapeHtml($bankName) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <label class="payment-option">
                <input type="radio" name="payment_method" value="cod" required <?= $order['payment_method'] === 'cod' ? 'checked' : '' ?> />
                <span>
                  <strong>Bayar di tempat (COD)</strong>
                  <small>Bayar kepada kurir saat pesanan diterima.</small>
                </span>
              </label>
              <label class="payment-option">
                <input type="radio" name="payment_method" value="qris" required <?= $order['payment_method'] === 'qris' ? 'checked' : '' ?> />
                <span>
                  <strong>QRIS</strong>
                  <small>Pindai kode QRIS resmi toko untuk membayar pesanan ini.</small>
                </span>
              </label>
              <div class="payment-qris-field" id="payment-qris-field" hidden>
                <?php if ($qrisImagePath !== null): ?>
                  <img
                    class="qris-preview"
                    src="qris-image.php?v=<?= (string) filemtime($qrisImagePath) ?>"
                    alt="Kode QRIS resmi toko"
                  />
                  <p>Pindai kode QRIS menggunakan aplikasi pembayaran dan masukkan jumlah <?= formatPaymentRupiah((int) $order['total_amount']) ?>.</p>
                <?php else: ?>
                  <p class="qris-unavailable">Kode QRIS toko belum diunggah. Silakan hubungi admin toko sebelum membayar.</p>
                <?php endif; ?>
                <a class="qris-admin-link" href="admin-qris.php">Admin toko: unggah atau ganti gambar QRIS</a>
              </div>
            </fieldset>
            <?php if ($order['payment_method'] !== null): ?>
              <p class="payment-current">
                Metode tersimpan:
                <?= $order['payment_method'] === 'bank_transfer'
                    ? 'Transfer bank ' . escapeHtml($bankOptions[$order['payment_bank']] ?? '')
                    : ($order['payment_method'] === 'qris' ? 'QRIS' : 'Bayar di tempat (COD)') ?>
                — <?= escapeHtml($order['payment_status']) ?>
              </p>
            <?php endif; ?>
            <button class="payment-submit" type="submit">Simpan metode pembayaran</button>
          </form>
        </section>
      <?php endif; ?>
    </main>
    <?php if ($order !== null): ?>
      <script>
        const bankField = document.getElementById("payment-bank-field");
        const bankSelect = document.getElementById("payment-bank");
        const qrisField = document.getElementById("payment-qris-field");
        const paymentMethods = document.querySelectorAll('input[name="payment_method"]');

        function updateBankField() {
          const selectedMethod = document.querySelector('input[name="payment_method"]:checked')?.value;
          const isBankTransfer = selectedMethod === "bank_transfer";
          bankField.hidden = !isBankTransfer;
          bankSelect.required = isBankTransfer;
          if (!isBankTransfer) bankSelect.value = "";
          qrisField.hidden = selectedMethod !== "qris";
        }

        paymentMethods.forEach((input) => input.addEventListener("change", updateBankField));
        updateBankField();
      </script>
    <?php endif; ?>
  </body>
</html>
