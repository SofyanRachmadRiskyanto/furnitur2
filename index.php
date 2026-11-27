<?php
declare(strict_types=1);

require_once __DIR__ . '/config/bootstrap.php';
$products = require __DIR__ . '/config/products.php';
?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <link
      href="https://cdn.jsdelivr.net/npm/remixicon@4.3.0/fonts/remixicon.css"
      rel="stylesheet"
    />
    <link
      rel="stylesheet"
      href="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.css"
    />
    <link rel="stylesheet" href="style.css?v=20261008-orders" />
    <title>Web Design Mastery | furni.shop</title>
  </head>
  <body>
    <nav>
      <div class="nav__header">
        <div class="nav__logo">
          <a href="#" class="logo">furni.shop</a>
        </div>
        <div class="nav__menu__btn" id="menu-btn">
          <i class="ri-menu-line"></i>
        </div>
      </div>
      <ul class="nav__links" id="nav-links">
        <li><a href="#home">Home</a></li>
        <li><a href="#about">About</a></li>
        <li><a href="#product">Products</a></li>
        <li><a href="#contact">Contact</a></li>
        <li>
          <button class="nav__cart" id="cart-open" type="button" aria-haspopup="dialog" aria-controls="cart-dialog">
            <i class="ri-shopping-cart-2-line" aria-hidden="true"></i>
            <span>Keranjang</span>
            <span class="nav__cart-count" id="cart-count" aria-label="0 item">0</span>
          </button>
        </li>
        <?php if (isset($_SESSION['user'])): ?>
          <li><a href="orders.php">Pesanan</a></li>
          <li class="nav__user">
            <span class="nav__avatar" aria-hidden="true">
              <i class="ri-user-line"></i>
            </span>
            <span class="nav__greeting">Halo, <?= escapeHtml($_SESSION['user']['name']) ?></span>
          </li>
          <li>
            <form method="post" action="logout.php">
              <input type="hidden" name="_csrf" value="<?= escapeHtml(csrfToken()) ?>" />
              <button class="nav__logout" type="submit">Keluar</button>
            </form>
          </li>
        <?php else: ?>
          <li><a href="login.php">Masuk</a></li>
          <li><a href="register.php">Daftar</a></li>
        <?php endif; ?>
      </ul>
      <form class="nav__search" id="nav-search" role="search">
        <input
          id="product-search"
          type="search"
          name="q"
          placeholder="Cari produk"
          aria-label="Cari produk"
          aria-controls="product-grid"
          autocomplete="off"
        />
        <button
          id="product-search-toggle"
          type="button"
          aria-label="Buka pencarian produk"
          aria-expanded="false"
        >
          <i class="ri-search-2-line" aria-hidden="true"></i>
        </button>
      </form>
    </nav>

    <dialog class="cart-dialog" id="cart-dialog" aria-labelledby="cart-title">
      <section class="cart-panel">
        <header class="cart-header">
          <h2 id="cart-title">Keranjang belanja</h2>
          <button class="cart-close" type="button" aria-label="Tutup keranjang" data-cart-close>
            <i class="ri-close-line" aria-hidden="true"></i>
          </button>
        </header>
        <div class="cart-content" id="cart-content">
          <p class="cart-empty" id="cart-empty">Keranjang Anda masih kosong.</p>
          <div class="cart-items" id="cart-items"></div>
          <p class="cart-status" id="cart-status" aria-live="polite"></p>
          <div class="cart-summary" id="cart-summary">
            <span>Subtotal</span>
            <strong id="cart-total">Rp0</strong>
          </div>
          <button class="cart-checkout" id="cart-checkout" type="button" disabled>
            Lanjut ke checkout
          </button>
        </div>
        <section class="checkout-summary" id="checkout-summary" hidden aria-labelledby="checkout-title">
          <h3 id="checkout-title">Ringkasan checkout</h3>
          <div class="checkout-items" id="checkout-items"></div>
          <div class="cart-summary">
            <span>Total belanja</span>
            <strong id="checkout-total">Rp0</strong>
          </div>
          <p class="checkout-note">Konfirmasi checkout akan menyimpan pesanan ini ke akun Anda. Pembayaran belum diproses.</p>
          <button class="cart-checkout" id="place-order" type="button">
            Buat Pesanan
          </button>
          <button class="cart-checkout cart-checkout--secondary" id="back-to-cart" type="button">
            Kembali ke keranjang
          </button>
        </section>
        <form id="order-submit-form" method="post" action="checkout.php" hidden>
          <input type="hidden" name="_csrf" value="<?= escapeHtml(csrfToken()) ?>" />
          <input type="hidden" id="order-cart-payload" name="cart" value="" />
        </form>
      </section>
    </dialog>

    <header class="section__container header__container" id="home">
      <div class="header__image">
        <img src="assets/header.jpg" alt="header" />
      </div>
      <div class="header__content">
        <div>
          <h1>Kami membantu anda menciptakan interior modern</h1>
          <p>
            Kami akan membantu anda meciptakan interior yang elegan dan mewah yang dirancang oleh desainer interior profesional
          </p>
        </div>
      </div>
    </header>

    <section class="section__container deals__container">
      <div class="deals__card">
        <h2 class="section__header">Penawaran menarik</h2>
        <p>Belanja online untuk penjualan ritel lansung kr pelanggan</p>
      </div>
      <div class="deals__card">
        <span><i class="ri-cash-line"></i></span>
        <h4>Pengembalian dana 1.5%</h4>
        <p>Dapatkan hadiah cashback 5% untuk setiap pembalian furnitur yang anda lakukan!</p>
      </div>
      <div class="deals__card">
        <span><i class="ri-calendar-schedule-line"></i></span>
        <h4>Jangka waktu 30 hari</h4>
        <p>
          Manfaatkan jangka waktu 30 hari kami, sepenuhnya bebas bunga!
        </p>
      </div>
      <div class="deals__card">
        <span><i class="ri-money-rupee-circle-line"></i></span>
        <h4>Save money</h4>
        <p>
          Temukan harga yang tak tertandingi dan hemat banyak uang untuk furniture berkualitas tinggi!
        </p>
      </div>
    </section>

    <section class="section__container about__container" id="about">
      <div class="about__header">
        <div>
          <h2 class="section__header">Tentang kami</h2>
          <p class="section__description">
            Semangat kami terhadap keahlian luar biasa mendorong kami untuk memilih karya terbaik untuk setiap ruangan di rumah anda.
          </p>
        </div>
        <button class="about__btn" id="about-toggle" type="button" aria-expanded="false" aria-controls="about-more">
          Pelajari Lebih Lanjut
        </button>
      </div>
      <div class="about__more" id="about-more" hidden>
        <h3>Furni.shop membantu Anda menata rumah</h3>
        <p>
          Temukan pilihan furnitur untuk berbagai ruangan, lihat detail harga dan variasi warna,
          lalu masukkan produk yang Anda sukai ke keranjang. Pilih warna sebelum menambahkan barang
          agar pesanan sesuai dengan pilihan Anda.
        </p>
        <p>
          Setelah checkout, rincian pesanan tersimpan di akun Anda dan dapat dilihat kembali pada
          menu Pesanan. Pembayaran tersedia melalui transfer bank, QRIS, atau COD. Transfer bank
          dan QRIS dilakukan secara manual; ikuti informasi yang tersedia di halaman pembayaran
          atau hubungi admin toko jika Anda membutuhkan bantuan.
        </p>
      </div>
      <div class="about__content">
        <div class="about__image">
          <img src="assets/about.png" alt="about" />
        </div>
        <div class="about__grid">
          <div class="about__card">
            <h3>1.</h3>
            <h4>Siapa kita</h4>
            <p>
              Furni.shop adalah toko furnitur untuk membantu Anda menemukan pilihan yang cocok dengan kebutuhan dan gaya rumah.
            </p>
          </div>
          <div class="about__card">
            <h3>2.</h3>
            <h4>Apa yang kita lakukan</h4>
            <p>
              Kami menampilkan pilihan furnitur, informasi harga, dan variasi warna agar Anda dapat menentukan produk dengan mudah.
            </p>
          </div>
          <div class="about__card">
            <h3>3.</h3>
            <h4>Bagaimana kami membantu</h4>
            <p>Pilih warna produk, tambahkan ke keranjang, lalu periksa kembali jumlah dan ringkasan belanja sebelum checkout.</p>
          </div>
          <div class="about__card">
            <h3>4.</h3>
            <h4>Menciptakan kisah sukses</h4>
            <p>
              Lihat kembali item, status, dan metode pembayaran pada halaman pesanan, lalu cetak struk sebagai catatan transaksi Anda.
            </p>
          </div>
        </div>
      </div>
    </section>

    <section class="section__container product__container" id="product">
      <h2 class="section__header">Produk</h2>
      <p class="product__search-status" id="product-search-status" aria-live="polite" hidden></p>
      <div class="product__grid" id="product-grid">
        <?php foreach ($products as $id => $product): ?>
          <div class="product__card" data-product-id="<?= escapeHtml($id) ?>" data-price="<?= (int) $product['price'] ?>">
            <h4><?= escapeHtml($product['name']) ?></h4>
            <p>Rp<?= number_format($product['price'], 0, ',', '.') ?></p>
            <img src="<?= escapeHtml($product['image']) ?>" alt="<?= escapeHtml($product['name']) ?>" />
            <fieldset class="product__colors">
              <legend>Warna: <span><?= escapeHtml($product['colors'][0]['name']) ?></span></legend>
              <div class="product__color-options">
                <?php foreach ($product['colors'] as $colorIndex => $color): ?>
                  <button
                    class="product__color"
                    type="button"
                    data-color-id="<?= escapeHtml($color['id']) ?>"
                    data-color-name="<?= escapeHtml($color['name']) ?>"
                    style="--swatch-color: <?= escapeHtml($color['hex']) ?>"
                    aria-label="<?= escapeHtml($color['name']) ?>"
                    aria-pressed="<?= $colorIndex === 0 ? 'true' : 'false' ?>"
                    title="<?= escapeHtml($color['name']) ?>"
                  ></button>
                <?php endforeach; ?>
              </div>
            </fieldset>
            <button class="product__add" type="button"><i class="ri-shopping-cart-2-line" aria-hidden="true"></i> Tambah ke keranjang</button>
          </div>
        <?php endforeach; ?>
      </div>
    </section>

    <section class="section__container client__container">
      <div class="client__content">
        <h2 class="section__header">Apa kata klien kami yang puas?</h2>
        <p class="section__description">
          Testimoni yang Menyoroti Komitmen Kami terhadap Kualitas, Layanan Luar Biasa, dan Kepuasan Pelanggan
        </p>
        <!-- Slider main container -->
        <div class="swiper">
          <!-- Additional required wrapper -->
          <div class="swiper-wrapper">
            <!-- Slides -->
            <div class="swiper-slide">
              <div class="client__card">
                <img src="assets/user-4.jpeg" alt="user" />
                <div>
                  <p>
                  Apa kata klien kami yang puas
                  Testimoni yang Menyoroti Komitmen Kami terhadap Kualitas, Layanan Luar Biasa, dan Kepuasan Pelanggan

                  Furni.shop mengubah ruang tamu saya dengan furnitur mereka yang indah dan terjangkau. Cashback 5% adalah bonus yang menyenangkan!

                  </p>
                  <h4 style="color: #000000;">Sofyan Rachmad Rizkyanto</h4>
                  <h5>Real Estate Agent</h5>
                </div>
              </div>
            </div>
            <div class="swiper-slide">
              <div class="client__card">
                <img src="assets/user-2.jpg" alt="user" />
                <div>
                  <p>
                    Exceptional quality and service! The furniture is stunning,
                    and the 30-day payment terms made it incredibly convenient.
                  </p>
                  <h4>Sarah Thompson</h4>
                  <h5>Interior Designer</h5>
                </div>
              </div>
            </div>
            <div class="swiper-slide">
              <div class="client__card">
                <img src="assets/user-3.jpg" alt="user" />
                <div>
                  <p>
                    The 30-day terms made it easy for us to furnish our new home
                    without financial stress. Highly recommended!
                  </p>
                  <h4>Michael Lee</h4>
                  <h5>Entrepreneur</h5>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>

    <footer class="footer" id="contact">
      <div class="section__container footer__container">
        <div class="footer__col">
          <div class="footer__logo">
            <a href="#" class="logo">furni.shop</a>
          </div>
          <p>
            Join us in transforming your living spaces with furniture that
            blends elegance and practicality seamlessly.
          </p>
          <ul class="footer__socials">
            <li>
              <a href="#"><i class="ri-facebook-fill"></i></a>
            </li>
            <li>
              <a href="#"><i class="ri-twitter-fill"></i></a>
            </li>
            <li>
              <a href="#"><i class="ri-linkedin-fill"></i></a>
            </li>
            <li>
              <a href="#"><i class="ri-pinterest-fill"></i></a>
            </li>
          </ul>
        </div>
        <div class="footer__col">
          <h4>Services</h4>
          <ul class="footer__links">
            <li><a href="#">Contact Us</a></li>
            <li><a href="#">Press</a></li>
            <li><a href="#">Payrol</a></li>
            <li><a href="#">Library</a></li>
            <li><a href="#">Blog</a></li>
            <li><a href="#">Help Center</a></li>
          </ul>
        </div>
        <div class="footer__col">
          <h4>Resources</h4>
          <ul class="footer__links">
            <li><a href="#">Pricing</a></li>
            <li><a href="#">FAQs</a></li>
            <li><a href="#">Contact Support</a></li>
            <li><a href="#">Privacy Policy</a></li>
            <li><a href="#">Terms</a></li>
          </ul>
        </div>
        <div class="footer__col">
          <h4>Support</h4>
          <ul class="footer__links">
            <li><a href="#">Contact</a></li>
            <li><a href="#">Affiliates</a></li>
            <li><a href="#">Sitemap</a></li>
            <li><a href="#">Cancelation Policy</a></li>
            <li><a href="#">Security</a></li>
          </ul>
        </div>
      </div>
      <div class="footer__bar">
        Copyright © 2024 Web Design Mastery. All rights reserved.
      </div>
    </footer>

    <script src="https://unpkg.com/scrollreveal"></script>
    <script src="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.js"></script>
    <script src="main.js?v=20261008-orders"></script>
  </body>
</html>
