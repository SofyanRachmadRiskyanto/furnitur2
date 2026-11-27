<?php
declare(strict_types=1);

function qrisImageDirectory(): string
{
    return dirname(__DIR__) . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'qris';
}

function qrisImageFile(): ?string
{
    foreach (['png', 'jpg', 'webp'] as $extension) {
        $path = qrisImageDirectory() . DIRECTORY_SEPARATOR . 'qris.' . $extension;
        if (is_file($path)) {
            return $path;
        }
    }

    return null;
}
