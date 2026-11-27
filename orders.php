<?php
declare(strict_types=1);

require_once __DIR__ . '/config/bootstrap.php';

if (!isset($_SESSION['user']['id'])) {
    $_SESSION['flash'] = 'Silakan masuk untuk melihat pesanan Anda.';
    header('Location: login.php', true, 303);
    exit;
}

$error = '';
$orders = [];
$bankNames = [
    'bri' => 'BRI',
    'bni' => 'BNI',
    'bank_jatim' => 'Bank Jatim',
    'bca' => 'BCA',
    'mandiri' => 'Mandiri',
];
$createdOrder = (string) ($_SESSION['order_created'] ?? '');
$paymentNotice = (string) ($_SESSION['payment_notice'] ?? '');
unset($_SESSION['order_created']);
unset($_SESSION['payment_notice']);
$showCreatedOrder = preg_match('/^ORD-\d{8}-[A-F0-9]{8}$/', $createdOrder) === 1;

try {
    require_once __DIR__ . '/config/database.php';
    $statement = databaseConnection()->prepare(
        'SELECT o.id, o.order_number, o.status, o.total_amount, o.payment_method, o.payment_status, o.payment_bank, o.created_at,
                i.product_name, i.color_name, i.unit_price, i.quantity, i.line_total
         FROM orders AS o
         LEFT JOIN order_items AS i ON i.order_id = o.id
         WHERE o.user_id = :user_id
         ORDER BY o.created_at DESC, o.id DESC, i.id ASC'
    );
    $statement->execute(['user_id' => (int) $_SESSION['user']['id']]);

    foreach ($statement->fetchAll() as $row) {
        $orderId = (int) $row['id'];
        if (!isset($orders[$orderId])) {
            $orders[$orderId] = [
                'number' => $row['order_number'],
                'status' => $row['status'],
                'total' => (int) $row['total_amount'],
                'payment_method' => $row['payment_method'],
                'payment_status' => $row['payment_status'],
                'payment_bank' => $row['payment_bank'],
                'created_at' => $row['created_at'],
                'items' => [],
            ];
        }

        if ($row['product_name'] !== null) {
            $orders[$orderId]['items'][] = [
                'name' => $row['product_name'],
                'color' => $row['color_name'],
                'unit_price' => (int) $row['unit_price'],
                'quantity' => (int) $row['quantity'],
                'line_total' => (int) $row['line_total'],
            ];
        }
    }
} catch (PDOException $exception) {
    error_log('Order history error: ' . $exception->getMessage());
    http_response_code(503);
    $error = 'Daftar pesanan belum dapat dimuat. Pastikan database Laragon aktif dan skema pesanan sudah diterapkan.';
}

function formatRupiah(int $amount): string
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
    <link rel="stylesheet" href="style.css?v=20261008-orders" />
    <title>Pesanan Saya | Furni.shop</title>
  </head>
  <body class="orders-page">
    <header class="orders-header">
      <a href="index.php" class="logo">furni.shop</a>
      <a class="orders-back" href="index.php">Kembali ke toko</a>
    </header>
    <main class="orders-container">
      <h1 class="section__header">Pesanan Saya</h1>
      <p class="orders-intro">Riwayat pesanan akun <?= escapeHtml($_SESSION['user']['name']) ?>.</p>
      <?php if ($showCreatedOrder): ?>
        <p class="orders-success" role="status">Pesanan <?= escapeHtml($createdOrder) ?> berhasil dibuat.</p>
      <?php endif; ?>
      <?php if ($paymentNotice !== ''): ?>
        <p class="orders-success" role="status"><?= escapeHtml($paymentNotice) ?></p>
      <?php endif; ?>
      <?php if ($error !== ''): ?>
        <p class="orders-error" role="alert"><?= escapeHtml($error) ?></p>
      <?php elseif ($orders === []): ?>
        <section class="orders-empty">
          <i class="ri-file-list-3-line" aria-hidden="true"></i>
          <h2>Belum ada pesanan</h2>
          <p>Produk yang Anda checkout akan muncul di halaman ini.</p>
          <a class="cart-checkout orders-shop-link" href="index.php#product">Lihat produk</a>
        </section>
      <?php else: ?>
        <div class="orders-list">
          <?php foreach ($orders as $order): ?>
            <article class="order-card">
              <header class="order-card__header">
                <div>
                  <p class="receipt-title">Struk Pesanan</p>
                  <p class="order-card__label">Nomor pesanan</p>
                  <h2><?= escapeHtml($order['number']) ?></h2>
                  <p class="order-card__date"><?= escapeHtml(date('d M Y, H:i', strtotime($order['created_at']))) ?></p>
                </div>
                <span class="order-status"><?= escapeHtml($order['status']) ?></span>
              </header>
              <div class="receipt-customer">
                <span>Pembeli</span>
                <strong><?= escapeHtml($_SESSION['user']['name']) ?></strong>
                <span>Email</span>
                <strong><?= escapeHtml($_SESSION['user']['email']) ?></strong>
              </div>
              <div class="order-payment">
                <span>Metode pembayaran</span>
                <strong>
                  <?= $order['payment_method'] === 'bank_transfer'
                      ? 'Transfer bank'
                      : ($order['payment_method'] === 'qris' ? 'QRIS' : ($order['payment_method'] === 'cod' ? 'Bayar di tempat (COD)' : 'Belum dipilih')) ?>
                  <?= $order['payment_method'] === 'bank_transfer' && $order['payment_bank'] !== null ? ' · ' . escapeHtml($bankNames[$order['payment_bank']] ?? '') : '' ?>
                  · <?= escapeHtml($order['payment_status']) ?>
                </strong>
                <a href="payment.php?order=<?= rawurlencode($order['number']) ?>">
                  <?= $order['payment_method'] === null ? 'Pilih metode pembayaran' : 'Lihat pembayaran' ?>
                </a>
              </div>
              <div class="receipt-table-wrap">
                <table class="receipt-table">
                  <thead>
                    <tr>
                      <th scope="col">Item</th>
                      <th scope="col">Harga</th>
                      <th scope="col">Qty</th>
                      <th scope="col">Subtotal</th>
                    </tr>
                  </thead>
                  <tbody>
                <?php foreach ($order['items'] as $item): ?>
                    <tr>
                      <td>
                        <strong><?= escapeHtml($item['name']) ?></strong>
                        <small>Warna <?= escapeHtml($item['color']) ?></small>
                      </td>
                      <td><?= formatRupiah($item['unit_price']) ?></td>
                      <td><?= $item['quantity'] ?></td>
                      <td><?= formatRupiah($item['line_total']) ?></td>
                    </tr>
                <?php endforeach; ?>
                  </tbody>
                </table>
              </div>
              <footer class="order-card__total">
                <span>Total pesanan</span>
                <strong><?= formatRupiah($order['total']) ?></strong>
              </footer>
              <button class="receipt-print" type="button" data-print-order>
                <i class="ri-printer-line" aria-hidden="true"></i>
                Cetak struk
              </button>
            </article>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </main>
    <?php if ($showCreatedOrder): ?>
      <script>localStorage.removeItem("furni-shop-cart");</script>
    <?php endif; ?>
    <script>
      document.querySelectorAll("[data-print-order]").forEach((button) => {
        button.addEventListener("click", () => {
          const receipt = button.closest(".order-card");
          if (!receipt) return;

          document.querySelectorAll(".order-card--printing").forEach((card) => {
            card.classList.remove("order-card--printing");
          });
          receipt.classList.add("order-card--printing");
          document.body.classList.add("receipt-printing");
          window.print();
        });
      });

      window.addEventListener("afterprint", () => {
        document.body.classList.remove("receipt-printing");
        document.querySelectorAll(".order-card--printing").forEach((card) => {
          card.classList.remove("order-card--printing");
        });
      });
    </script>
  </body>
</html>
