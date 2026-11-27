const menuBtn = document.getElementById("menu-btn");
const navLinks = document.getElementById("nav-links");
const menuBtnIcon = menuBtn.querySelector("i");

menuBtn.addEventListener("click", (e) => {
  navLinks.classList.toggle("open");

  const isOpen = navLinks.classList.contains("open");
  menuBtnIcon.setAttribute("class", isOpen ? "ri-close-line" : "ri-menu-line");
});

navLinks.addEventListener("click", (e) => {
  navLinks.classList.remove("open");
  menuBtnIcon.setAttribute("class", "ri-menu-line");
});

const navSearch = document.getElementById("nav-search");
const productSearch = document.getElementById("product-search");
const productSearchToggle = document.getElementById("product-search-toggle");
const productGrid = document.getElementById("product-grid");
const productSearchStatus = document.getElementById("product-search-status");

const productCards = [...productGrid.querySelectorAll(".product__card")];

const aboutToggle = document.getElementById("about-toggle");
const aboutMore = document.getElementById("about-more");

aboutToggle.addEventListener("click", () => {
  const isExpanded = aboutToggle.getAttribute("aria-expanded") === "true";
  aboutToggle.setAttribute("aria-expanded", String(!isExpanded));
  aboutMore.hidden = isExpanded;
  aboutToggle.textContent = isExpanded ? "Pelajari Lebih Lanjut" : "Tutup Informasi";
});

function filterProducts(query) {
  const normalizedQuery = query.trim().toLocaleLowerCase("id");
  let visibleCount = 0;

  productCards.forEach((card) => {
    const matches = card.querySelector("h4").textContent.toLocaleLowerCase("id").includes(normalizedQuery);
    card.hidden = !matches;
    if (matches) visibleCount += 1;
  });

  if (normalizedQuery) {
    productSearchStatus.hidden = false;
    productSearchStatus.textContent = visibleCount
      ? `${visibleCount} produk ditemukan.`
      : `Produk "${query.trim()}" tidak ditemukan.`;
  } else {
    productSearchStatus.hidden = true;
    productSearchStatus.textContent = "";
  }
}

navSearch.addEventListener("submit", (event) => {
  event.preventDefault();
  navSearch.classList.add("open");
  productSearchToggle.setAttribute("aria-expanded", "true");
  filterProducts(productSearch.value);

  if (!productSearch.value.trim()) {
    productSearch.focus();
    return;
  }

  document.getElementById("product").scrollIntoView({ behavior: "smooth" });
});

productSearchToggle.addEventListener("click", () => {
  if (!navSearch.classList.contains("open")) {
    navSearch.classList.add("open");
    productSearchToggle.setAttribute("aria-expanded", "true");
    productSearch.focus();
    return;
  }

  navSearch.requestSubmit();
});

productSearch.addEventListener("input", () => {
  filterProducts(productSearch.value);
});

productSearch.addEventListener("keydown", (event) => {
  if (event.key === "Escape") {
    productSearch.value = "";
    filterProducts("");
    productSearch.blur();
    navSearch.classList.remove("open");
    productSearchToggle.setAttribute("aria-expanded", "false");
  }
});

const cartDialog = document.getElementById("cart-dialog");
const cartOpen = document.getElementById("cart-open");
const cartItems = document.getElementById("cart-items");
const cartEmpty = document.getElementById("cart-empty");
const cartCount = document.getElementById("cart-count");
const cartTotal = document.getElementById("cart-total");
const cartStatus = document.getElementById("cart-status");
const cartCheckout = document.getElementById("cart-checkout");
const cartContent = document.getElementById("cart-content");
const checkoutSummary = document.getElementById("checkout-summary");
const checkoutItems = document.getElementById("checkout-items");
const checkoutTotal = document.getElementById("checkout-total");
const productCatalog = new Map(
  productCards.map((card) => [
    card.dataset.productId,
    {
      id: card.dataset.productId,
      name: card.querySelector("h4").textContent.trim(),
      price: Number(card.dataset.price),
      image: card.querySelector("img").getAttribute("src"),
      colors: [...card.querySelectorAll(".product__color")].map((swatch) => ({
        id: swatch.dataset.colorId,
        name: swatch.dataset.colorName,
        hex: getComputedStyle(swatch).getPropertyValue("--swatch-color").trim(),
      })),
    },
  ])
);
const cartStorageKey = "furni-shop-cart";
const currencyFormatter = new Intl.NumberFormat("id-ID", {
  style: "currency",
  currency: "IDR",
  maximumFractionDigits: 0,
});
const colorImageFilters = {
  cokelat: "sepia(0.45) saturate(1.35) hue-rotate(345deg)",
  "abu-abu": "grayscale(0.8) brightness(0.9)",
  krem: "sepia(0.3) saturate(0.7) brightness(1.12)",
  hijau: "sepia(0.55) saturate(1.15) hue-rotate(65deg)",
  putih: "grayscale(0.2) brightness(1.15)",
  hitam: "grayscale(0.85) brightness(0.48)",
  emas: "sepia(0.8) saturate(1.7) hue-rotate(350deg)",
  natural: "sepia(0.35) saturate(0.9) brightness(1.05)",
  walnut: "sepia(0.65) saturate(1.3) hue-rotate(350deg) brightness(0.82)",
  biru: "grayscale(0.25) sepia(0.25) saturate(1.5) hue-rotate(165deg)",
};

let cart = {};

try {
  const storedCart = JSON.parse(localStorage.getItem(cartStorageKey) || "{}");
  if (storedCart && typeof storedCart === "object" && !Array.isArray(storedCart)) {
    cart = Object.fromEntries(Object.entries(storedCart).flatMap(([key, quantity]) => {
      if (!Number.isSafeInteger(quantity) || quantity < 1) return [];

      const [id, colorId] = key.split("|");
      const product = productCatalog.get(id);
      if (!product) return [];

      const color = product.colors.find((variant) => variant.id === colorId);
      if (color) return [[`${id}|${color.id}`, quantity]];

      if (!colorId && product.colors[0]) {
        return [[`${id}|${product.colors[0].id}`, quantity]];
      }

      return [];
    }));
  }
} catch {
  cartStatus.textContent = "Keranjang tersimpan tidak dapat dibaca; keranjang dimulai dari kosong.";
}

function saveCart() {
  try {
    localStorage.setItem(cartStorageKey, JSON.stringify(cart));
    cartStatus.textContent = "";
  } catch {
    cartStatus.textContent = "Keranjang tidak dapat disimpan di browser ini.";
  }
}

function cartQuantity() {
  return Object.values(cart).reduce((sum, quantity) => sum + quantity, 0);
}

function cartSubtotal() {
  return Object.entries(cart).reduce((sum, [key, quantity]) => {
    const [id] = key.split("|");
    return sum + productCatalog.get(id).price * quantity;
  }, 0);
}

function renderCart() {
  const entries = Object.entries(cart).filter(([key, quantity]) => {
    const [id, colorId] = key.split("|");
    return productCatalog.get(id)?.colors.some((color) => color.id === colorId) && quantity > 0;
  });
  const itemCount = cartQuantity();

  cartCount.textContent = String(itemCount);
  cartCount.setAttribute("aria-label", `${itemCount} item`);
  cartEmpty.hidden = entries.length > 0;
  cartCheckout.disabled = entries.length === 0;
  cartTotal.textContent = currencyFormatter.format(cartSubtotal());
  cartItems.replaceChildren();
  checkoutItems.replaceChildren();

  for (const [key, quantity] of entries) {
    const [id, colorId] = key.split("|");
    const product = productCatalog.get(id);
    const color = product.colors.find((variant) => variant.id === colorId);
    const row = document.createElement("article");
    row.className = "cart-item";

    const image = document.createElement("img");
    image.src = product.image;
    image.alt = "";
    image.style.filter = colorImageFilters[color.id] || "none";

    const details = document.createElement("div");
    details.className = "cart-item__details";

    const name = document.createElement("h3");
    name.textContent = `${product.name} — ${color.name}`;

    const price = document.createElement("p");
    price.textContent = currencyFormatter.format(product.price * quantity);

    const controls = document.createElement("div");
    controls.className = "cart-item__controls";

    for (const [action, label, text] of [
      ["decrease", `Kurangi ${product.name} warna ${color.name}`, "−"],
      ["increase", `Tambah ${product.name} warna ${color.name}`, "+"],
      ["remove", `Hapus ${product.name} warna ${color.name}`, "Hapus"],
    ]) {
      if (action === "remove") {
        const spacer = document.createElement("span");
        spacer.setAttribute("aria-hidden", "true");
        controls.append(spacer);
      }

      const button = document.createElement("button");
      button.type = "button";
      button.dataset.cartAction = action;
      button.dataset.cartKey = key;
      button.setAttribute("aria-label", label);
      button.textContent = text;
      controls.append(button);

      if (action === "decrease") {
        const quantityLabel = document.createElement("span");
        quantityLabel.setAttribute("aria-label", "Jumlah");
        quantityLabel.textContent = String(quantity);
        controls.append(quantityLabel);
      }
    }

    details.append(name, price, controls);
    row.append(image, details);
    cartItems.append(row);

    const checkoutRow = document.createElement("p");
    checkoutRow.className = "checkout-item";
    checkoutRow.textContent = `${product.name} (${color.name}) × ${quantity} — ${currencyFormatter.format(product.price * quantity)}`;
    checkoutItems.append(checkoutRow);
  }

  checkoutTotal.textContent = currencyFormatter.format(cartSubtotal());
}

productCards.forEach((card) => {
  const product = productCatalog.get(card.dataset.productId);
  const colorOptions = card.querySelector(".product__color-options");
  const selectedColorName = card.querySelector(".product__colors legend span");
  const selectedColor = {
    value: product.colors.find((color) => {
      return card.querySelector(`.product__color[data-color-id="${color.id}"]`)
        ?.getAttribute("aria-pressed") === "true";
    }) || product.colors[0],
  };

  colorOptions.querySelectorAll(".product__color").forEach((option) => {
    const color = product.colors.find((variant) => variant.id === option.dataset.colorId);
    option.addEventListener("click", () => {
      selectedColor.value = color;
      selectedColorName.textContent = color.name;
      card.querySelector("img").style.filter = colorImageFilters[color.id] || "none";
      colorOptions.querySelectorAll(".product__color").forEach((swatch) => {
        swatch.setAttribute("aria-pressed", String(swatch === option));
      });
    });
  });

  const addButton = card.querySelector(".product__add");
  addButton.addEventListener("click", () => {
    const key = `${product.id}|${selectedColor.value.id}`;
    cart[key] = (cart[key] || 0) + 1;
    saveCart();
    renderCart();
    addButton.textContent = "Ditambahkan";
    window.setTimeout(() => {
      addButton.innerHTML = '<i class="ri-shopping-cart-2-line" aria-hidden="true"></i> Tambah ke keranjang';
    }, 1200);
  });
});

cartOpen.addEventListener("click", () => {
  renderCart();
  cartContent.hidden = false;
  checkoutSummary.hidden = true;
  cartDialog.showModal();
});

cartDialog.addEventListener("click", (event) => {
  if (event.target === cartDialog) {
    cartDialog.close();
    return;
  }

  const actionButton = event.target.closest("[data-cart-action]");
  if (!actionButton) return;

  const key = actionButton.dataset.cartKey;
  const action = actionButton.dataset.cartAction;

  if (action === "remove" || (action === "decrease" && cart[key] === 1)) {
    delete cart[key];
  } else if (action === "decrease") {
    cart[key] -= 1;
  } else if (action === "increase") {
    cart[key] += 1;
  }

  saveCart();
  renderCart();
});

cartCheckout.addEventListener("click", () => {
  cartContent.hidden = true;
  checkoutSummary.hidden = false;
});

document.getElementById("back-to-cart").addEventListener("click", () => {
  checkoutSummary.hidden = true;
  cartContent.hidden = false;
});

document.getElementById("place-order").addEventListener("click", () => {
  const items = Object.entries(cart).map(([key, quantity]) => {
    const [productId, colorId] = key.split("|");
    return { product_id: productId, color_id: colorId, quantity };
  });

  if (items.length === 0) {
    cartStatus.textContent = "Keranjang kosong. Tambahkan produk sebelum checkout.";
    checkoutSummary.hidden = true;
    cartContent.hidden = false;
    return;
  }

  document.getElementById("order-cart-payload").value = JSON.stringify(items);
  document.getElementById("order-submit-form").requestSubmit();
});

document.querySelector("[data-cart-close]").addEventListener("click", () => {
  cartDialog.close();
});

renderCart();

const scrollRevealOption = {
  distance: "50px",
  origin: "bottom",
  duration: 1000,
};

ScrollReveal().reveal(".header__image img", {
  ...scrollRevealOption,
  origin: "right",
});
ScrollReveal().reveal(".header__content div", {
  duration: 1000,
  delay: 500,
});
ScrollReveal().reveal(".header__content h1", {
  ...scrollRevealOption,
  delay: 1000,
});
ScrollReveal().reveal(".header__content p", {
  ...scrollRevealOption,
  delay: 1500,
});

ScrollReveal().reveal(".deals__card", {
  ...scrollRevealOption,
  interval: 500,
});

ScrollReveal().reveal(".about__image img", {
  ...scrollRevealOption,
  origin: "right",
});
ScrollReveal().reveal(".about__card", {
  duration: 1000,
  interval: 500,
  delay: 500,
});

const swiper = new Swiper(".swiper", {
  loop: true,
});