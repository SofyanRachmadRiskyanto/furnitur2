<?php
declare(strict_types=1);

require_once __DIR__ . '/config/qris.php';

$imagePath = qrisImageFile();
if ($imagePath === null) {
    http_response_code(404);
    exit;
}

$mimeTypes = [
    'png' => 'image/png',
    'jpg' => 'image/jpeg',
    'webp' => 'image/webp',
];
$extension = strtolower(pathinfo($imagePath, PATHINFO_EXTENSION));
if (!isset($mimeTypes[$extension])) {
    http_response_code(404);
    exit;
}

header('Content-Type: ' . $mimeTypes[$extension]);
header('Content-Length: ' . (string) filesize($imagePath));
header('Cache-Control: public, max-age=300');
header('X-Content-Type-Options: nosniff');
readfile($imagePath);
