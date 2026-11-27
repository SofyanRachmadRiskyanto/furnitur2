<?php
declare(strict_types=1);

require_once __DIR__ . '/config/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit('Metode tidak diizinkan.');
}

$submittedToken = (string) ($_POST['_csrf'] ?? '');
if (!hash_equals(csrfToken(), $submittedToken)) {
    http_response_code(403);
    exit('Sesi checkout kedaluwarsa. Kembali ke keranjang dan coba lagi.');
}

if (!isset($_SESSION['user']['id'])) {
    $_SESSION['flash'] = 'Silakan masuk untuk membuat pesanan.';
    header('Location: login.php', true, 303);
    exit;
}

$rawCart = (string) ($_POST['cart'] ?? '');
if ($rawCart === '' || strlen($rawCart) > 10000) {
    http_response_code(400);
    exit('Keranjang kosong atau tidak valid. Kembali ke toko dan periksa keranjang Anda.');
}

try {
    $submittedItems = json_decode($rawCart, true, 32, JSON_THROW_ON_ERROR);
} catch (JsonException) {
    http_response_code(400);
    exit('Data keranjang tidak valid. Kembali ke toko dan coba lagi.');
}

if (!is_array($submittedItems) || !array_is_list($submittedItems) || count($submittedItems) < 1 || count($submittedItems) > 50) {
    http_response_code(400);
    exit('Isi keranjang tidak valid. Kembali ke toko dan coba lagi.');
}

$products = require __DIR__ . '/config/products.php';
$items = [];
$total = 0;
$seenVariants = [];

foreach ($submittedItems as $submittedItem) {
    if (!is_array($submittedItem)) {
        http_response_code(400);
        exit('Item keranjang tidak valid.');
    }

    $productId = $submittedItem['product_id'] ?? null;
    $colorId = $submittedItem['color_id'] ?? null;
    $quantity = $submittedItem['quantity'] ?? null;

    if (!is_string($productId) || !isset($products[$productId])
        || !is_string($colorId)
        || !is_int($quantity) || $quantity < 1 || $quantity > 99) {
        http_response_code(400);
        exit('Produk, warna, atau jumlah pada keranjang tidak valid.');
    }

    $variantKey = $productId . '|' . $colorId;
    if (isset($seenVariants[$variantKey])) {
        http_response_code(400);
        exit('Item keranjang terduplikasi. Kembali ke toko dan coba lagi.');
    }
    $seenVariants[$variantKey] = true;

    $product = $products[$productId];
    $color = null;
    foreach ($product['colors'] as $availableColor) {
        if ($availableColor['id'] === $colorId) {
            $color = $availableColor;
            break;
        }
    }

    if ($color === null) {
        http_response_code(400);
        exit('Warna produk tidak valid. Kembali ke toko dan pilih warna yang tersedia.');
    }

    $lineTotal = $product['price'] * $quantity;
    if ($lineTotal > PHP_INT_MAX - $total) {
        http_response_code(400);
        exit('Total pesanan melebihi batas yang diizinkan.');
    }
    $total += $lineTotal;

    $items[] = [
        'product_id' => $productId,
        'product_name' => $product['name'],
        'color_id' => $color['id'],
        'color_name' => $color['name'],
        'unit_price' => $product['price'],
        'quantity' => $quantity,
        'line_total' => $lineTotal,
    ];
}

if ($total < 1) {
    http_response_code(400);
    exit('Total pesanan tidak valid.');
}

require_once __DIR__ . '/config/database.php';

try {
    $pdo = databaseConnection();
    $pdo->beginTransaction();

    $orderNumber = 'ORD-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(4)));
    $orderStatement = $pdo->prepare(
        'INSERT INTO orders (user_id, order_number, total_amount) VALUES (:user_id, :order_number, :total_amount)'
    );
    $orderStatement->execute([
        'user_id' => (int) $_SESSION['user']['id'],
        'order_number' => $orderNumber,
        'total_amount' => $total,
    ]);
    $orderId = (int) $pdo->lastInsertId();

    $itemStatement = $pdo->prepare(
        'INSERT INTO order_items (order_id, product_id, product_name, color_id, color_name, unit_price, quantity, line_total)
         VALUES (:order_id, :product_id, :product_name, :color_id, :color_name, :unit_price, :quantity, :line_total)'
    );

    foreach ($items as $item) {
        $itemStatement->execute(['order_id' => $orderId] + $item);
    }

    $pdo->commit();
    $_SESSION['order_created'] = $orderNumber;
    header('Location: payment.php?order=' . rawurlencode($orderNumber), true, 303);
    exit;
} catch (PDOException $exception) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log('Order creation error: ' . $exception->getMessage());
    http_response_code(503);
    exit('Pesanan belum tersimpan karena database tidak dapat diakses. Coba lagi nanti.');
}
