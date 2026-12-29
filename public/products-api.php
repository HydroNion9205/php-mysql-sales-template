<?php
require_once '/var/www/src/config/session.php';

$pageTitle = 'Sản phẩm từ REST API';
require_once '/var/www/src/includes/frontend/header.php';
require_once '/var/www/src/includes/frontend/navbar.php';
?>

<div class="container py-4">
    <h1 class="h3 mb-4">
        Sản phẩm từ REST API
    </h1>

    <noscript>
        <div class="alert alert-warning">
            Trang này cần JavaScript để tải sản phẩm. Bạn hãy bật JavaScript trong trình duyệt
            hoặc xem tại <a href="/products.php" class="alert-link">trang sản phẩm</a>.
        </div>
    </noscript>

    <!-- Khi tắt JavaScript, form gửi sang trang sản phẩm để vẫn tìm kiếm được -->
    <form id="filter-form" method="get" action="/products.php" class="row g-3 mb-4">
        <div class="col-md-6">
            <label for="keyword" class="form-label">
                Từ khóa
            </label>
            <input
                type="text"
                id="keyword"
                name="keyword"
                class="form-control"
                placeholder="Tên hoặc mã sản phẩm"
            >
        </div>

        <div class="col-md-4">
            <label for="category" class="form-label">
                Danh mục
            </label>
            <select id="category" name="category" class="form-select">
                <option value="">
                    Tất cả danh mục
                </option>
            </select>
        </div>

        <div class="col-md-2 d-flex align-items-end">
            <button type="submit" class="btn btn-primary w-100">
                Tìm kiếm
            </button>
        </div>
    </form>

    <div id="loading" class="alert alert-info d-none">
        Đang tải dữ liệu sản phẩm...
    </div>

    <div
        id="error-message"
        class="alert alert-danger d-none"
    ></div>

    <div id="product-list" class="row g-4"></div>
</div>

<script>
const filterForm = document.getElementById('filter-form');
const keywordElement = document.getElementById('keyword');
const categoryElement = document.getElementById('category');
const loadingElement = document.getElementById('loading');
const errorElement = document.getElementById('error-message');
const productListElement = document.getElementById('product-list');

// Ô ẩn chứa token chống giả mạo cho form "Thêm vào giỏ" trong mỗi thẻ
const csrfField = <?= json_encode(csrf_field(), JSON_HEX_TAG) ?>;

function formatPrice(price) {
    // Cùng cách hiển thị với hàm format_price() trong PHP
    return Number(price).toLocaleString('vi-VN', { maximumFractionDigits: 0 }) + '\u00a0đ';
}

function escapeHtml(value) {
    // Thoát cả dấu nháy để an toàn khi chèn vào thuộc tính (alt="...")
    return String(value ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}

// Cùng kiểu thẻ với hàm render_product_card() trong src/includes/frontend/product_card.php
function createProductCard(product) {
    const productName = escapeHtml(product.name);
    const productCode = escapeHtml(product.code);
    const categoryName = escapeHtml(product.category);
    const detailUrl = '/product-detail.php?id=' + product.id;
    const inStock = product.stock > 0;
    const imageHtml = product.image
        ? `
            <img
                src="/uploads/products/${encodeURIComponent(product.image)}"
                alt="${productName}"
                class="product-img"
                loading="lazy"
            >
        `
        : `
            <div class="d-flex flex-column align-items-center justify-content-center text-muted">
                <i class="bi bi-image fs-1 opacity-50"></i>
                <span class="small mt-1">Chưa có ảnh</span>
            </div>
        `;

    return `
        <div class="col-md-6 col-lg-4">
            <div class="product-card">
                <div class="product-img-wrapper">
                    ${imageHtml}
                </div>
                <div class="product-body">
                    <div class="d-flex justify-content-between gap-2">
                        <span class="product-category">${categoryName}</span>
                        <span class="product-code">Mã: ${productCode}</span>
                    </div>
                    <h3 class="product-title" title="${productName}">
                        <a href="${detailUrl}" class="text-decoration-none text-dark">${productName}</a>
                    </h3>
                    <div class="product-stock${inStock ? '' : ' out-of-stock'}">
                        <span class="stock-indicator"></span>
                        <span>${inStock ? 'Còn ' + product.stock + ' sản phẩm' : 'Hết hàng'}</span>
                    </div>
                    <div class="product-price">${formatPrice(product.price)}</div>
                    <div class="product-actions">
                        <form method="post" action="/cart.php" class="flex-grow-1">
                            ${csrfField}
                            <input type="hidden" name="product_id" value="${product.id}">
                            <input type="hidden" name="quantity" value="1">
                            <button
                                type="submit"
                                name="add_to_cart"
                                class="btn btn-add-cart w-100"
                                title="Thêm ngay vào giỏ hàng"
                                ${inStock ? '' : 'disabled'}
                            >
                                <i class="bi bi-cart-plus"></i>
                                <span>Thêm vào giỏ</span>
                            </button>
                        </form>
                        <a href="${detailUrl}" class="btn btn-view-detail" title="Xem chi tiết sản phẩm">
                            <i class="bi bi-eye"></i>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    `;
}

async function loadCategories() {
    try {
        const response = await fetch('/api/categories.php');
        if (!response.ok) {
            throw new Error('Không thể tải danh mục.');
        }

        const result = await response.json();
        if (!result.success) {
            throw new Error('Dữ liệu danh mục không hợp lệ.');
        }

        result.data.forEach(category => {
            const option = document.createElement('option');
            option.value = category.id;
            option.textContent = category.name;
            categoryElement.appendChild(option);
        });
    } catch (error) {
        errorElement.textContent = error.message;
        errorElement.classList.remove('d-none');
    }
}

// Số thứ tự của lần tải mới nhất, để bỏ qua kết quả về trễ của lần chọn trước
let latestRequest = 0;

async function loadProducts() {
    const request = ++latestRequest;
    loadingElement.classList.remove('d-none');
    errorElement.classList.add('d-none');
    productListElement.innerHTML = '';

    const keyword = keywordElement.value.trim();
    const category = categoryElement.value;

    const params = new URLSearchParams();
    if (keyword !== '') {
        params.set('keyword', keyword);
    }
    if (category !== '') {
        params.set('category', category);
    }

    let apiUrl = '/api/products.php';
    if (params.toString() !== '') {
        apiUrl += '?' + params.toString();
    }

    try {
        const response = await fetch(apiUrl);
        if (!response.ok) {
            throw new Error('Không thể tải dữ liệu sản phẩm.');
        }

        const result = await response.json();
        if (request !== latestRequest) {
            return;
        }
        if (!result.success) {
            throw new Error('API trả về kết quả không hợp lệ.');
        }

        if (result.data.length === 0) {
            productListElement.innerHTML = `
                <div class="col-12">
                    <div class="alert alert-warning">
                        Không tìm thấy sản phẩm phù hợp.
                    </div>
                </div>
            `;
            return;
        }

        productListElement.innerHTML = result.data
            .map(createProductCard)
            .join('');
    } catch (error) {
        if (request === latestRequest) {
            errorElement.textContent = error.message;
            errorElement.classList.remove('d-none');
        }
    } finally {
        if (request === latestRequest) {
            loadingElement.classList.add('d-none');
        }
    }
}

filterForm.addEventListener('submit', function (event) {
    event.preventDefault();
    loadProducts();
});

// Chọn danh mục là lọc ngay, không cần bấm Tìm kiếm
categoryElement.addEventListener('change', loadProducts);

async function initializePage() {
    await loadCategories();
    await loadProducts();
}

initializePage();
</script>

<?php
require_once '/var/www/src/includes/frontend/footer.php';
?>
