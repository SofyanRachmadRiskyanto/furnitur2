<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;

final class IndexPageTest extends TestCase
{
    public function testGuestCanSeeTheProductCatalogAndAuthenticationOptions(): void
    {
        $html = $this->renderHomePage([]);
        $products = require dirname(__DIR__, 2) . '/config/products.php';

        self::assertSame(count($products), substr_count($html, 'class="product__card"'));
        foreach (array_keys($products) as $productId) {
            self::assertStringContainsString('data-product-id="' . $productId . '"', $html);
        }

        self::assertStringContainsString('href="login.php">Masuk</a>', $html);
        self::assertStringContainsString('href="register.php">Daftar</a>', $html);
        self::assertStringNotContainsString('href="orders.php"', $html);
    }

    public function testAuthenticatedNavigationEscapesTheUserName(): void
    {
        $html = $this->renderHomePage([
            'user' => ['name' => '<img src=x onerror=alert("boom")>'],
        ]);

        self::assertStringContainsString('href="orders.php">Pesanan</a>', $html);
        self::assertStringContainsString('Halo, &lt;img src=x onerror=alert(&quot;boom&quot;)&gt;', $html);
        self::assertStringNotContainsString('<img src=x onerror=alert("boom")>', $html);
        self::assertStringContainsString('action="logout.php"', $html);
    }

    /**
     * @param array<string, mixed> $session
     */
    private function renderHomePage(array $session): string
    {
        require_once dirname(__DIR__, 2) . '/config/bootstrap.php';
        $_SESSION = $session;

        ob_start();
        require dirname(__DIR__, 2) . '/index.php';

        return (string) ob_get_clean();
    }
}
