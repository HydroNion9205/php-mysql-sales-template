<?php
require_once '/var/www/src/includes/admin/auth.php';
$pageTitle = 'Sửa sản phẩm';
require_once '/var/www/src/config/database.php';
require_once '/var/www/src/includes/validation.php';
require_once '/var/www/src/includes/admin/product_images.php';

$error = '';

$productID = isset($_GET['id']) ? (int) $_GET['id'] : 0;
if ($productID <= 0) {
    $_SESSION['flash_error'] = 'Mã sản phẩm không hợp lệ.';
    header('Location: /admin/products/');
    exit;
}

/*
 * Đọc dữ liệu hiện tại của sản phẩm
 */
$sql = "
    SELECT *
    FROM products
    WHERE ProductID = ?
";
$stmt = $conn->prepare($sql);
$stmt->bind_param('i', $productID);
$stmt->execute();
$result = $stmt->get_result();
$product = $result->fetch_assoc();
$stmt->close();

if (!$product) {
    $_SESSION['flash_error'] = 'Không tìm thấy sản phẩm cần sửa.';
    header('Location: /admin/products/');
    exit;
}

$sqlCategories = "
    SELECT CategoryID, CategoryName
    FROM categories
    ORDER BY CategoryName
";
$categories = $conn->query($sqlCategories);

$sqlSuppliers = "
    SELECT SupplierID, SupplierName
    FROM suppliers
    ORDER BY SupplierName
";
$suppliers = $conn->query($sqlSuppliers);

// Các ô thông tin trong form và cột tương ứng
$formFields = [
    'product_code'   => 'ProductCode',
    'product_name'   => 'ProductName',
    'description'    => 'Description',
    'unit'           => 'Unit',
    'price'          => 'Price',
    'stock_quantity' => 'StockQuantity',
    'category_id'    => 'CategoryID',
    'supplier_id'    => 'SupplierID',
    'is_active'      => 'IsActive'
];

/*
 * Các nút thao tác với ảnh sẽ tải lại trang. Nhớ tạm phần đang sửa trong phiên
 * để điền lại vào form sau khi chuyển hướng.
 */
$redirectKeepingEdits = function (string $resultParam) use ($productID, $formFields): never {
    $_SESSION['product_draft'] = [
        'product_id' => $productID,
        'fields'     => array_intersect_key($_POST, $formFields)
    ];
    header('Location: /admin/products/edit.php?id=' . $productID . '&' . $resultParam . '=1');
    exit;
};

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // -------------------------------------------------------------------------
    // 1. Nhánh xử lý: Xóa ảnh (delete_image)
    // -------------------------------------------------------------------------
    if (isset($_POST['delete_image'])) {
        $imageID = (int) $_POST['delete_image'];

        try {
            $conn->begin_transaction();

            // 1.1. Đọc thông tin ảnh trước khi xóa
            $sqlImage = "
                SELECT
                    ProductImageID,
                    ImageFile,
                    IsPrimary,
                    SortOrder
                FROM product_images
                WHERE ProductImageID = ?
                  AND ProductID = ?
            ";
            $stmtImage = $conn->prepare($sqlImage);
            $stmtImage->bind_param('ii', $imageID, $productID);
            $stmtImage->execute();
            $imageToDelete = $stmtImage->get_result()->fetch_assoc();
            $stmtImage->close();

            if (!$imageToDelete) {
                throw new Exception('Không tìm thấy ảnh cần xóa.');
            }

            // 1.2. Xóa mẩu tin trong bảng product_images
            $sqlDelete = "
                DELETE FROM product_images
                WHERE ProductImageID = ?
                  AND ProductID = ?
            ";
            $stmtDelete = $conn->prepare($sqlDelete);
            $stmtDelete->bind_param('ii', $imageID, $productID);
            $stmtDelete->execute();

            if ($stmtDelete->affected_rows !== 1) {
                throw new Exception('Không thể xóa ảnh.');
            }
            $stmtDelete->close();

            // 1.3. Nếu ảnh bị xóa là ảnh chính, chọn ảnh còn lại đầu tiên làm ảnh chính mới
            if ((int) $imageToDelete['IsPrimary'] === 1) {
                $sqlNewPrimary = "
                    UPDATE product_images
                    SET IsPrimary = 1
                    WHERE ProductImageID = (
                        SELECT ProductImageID
                        FROM (
                            SELECT ProductImageID
                            FROM product_images
                            WHERE ProductID = ?
                            ORDER BY SortOrder, ProductImageID
                            LIMIT 1
                        ) AS remaining_images
                    )
                ";
                $stmtNewPrimary = $conn->prepare($sqlNewPrimary);
                $stmtNewPrimary->bind_param('i', $productID);
                $stmtNewPrimary->execute();
                $stmtNewPrimary->close();
            }

            // 1.4. Chuẩn hóa lại SortOrder cho các ảnh đứng sau ảnh vừa xóa
            $deletedSortOrder = (int) $imageToDelete['SortOrder'];
            $sqlReorder = "
                UPDATE product_images
                SET SortOrder = SortOrder - 1
                WHERE ProductID = ?
                  AND SortOrder > ?
            ";
            $stmtReorder = $conn->prepare($sqlReorder);
            $stmtReorder->bind_param('ii', $productID, $deletedSortOrder);
            $stmtReorder->execute();
            $stmtReorder->close();

            // Xác nhận giao dịch CSDL thành công
            $conn->commit();

            // 1.5. Xóa file vật lý khỏi thư mục sau khi commit DB thành công
            $filePath = '/var/www/html/uploads/products/' . $imageToDelete['ImageFile'];
            if (file_exists($filePath)) {
                unlink($filePath);
            }

            $redirectKeepingEdits('image_deleted');

        } catch (Throwable $e) {
            $conn->rollback();
            $error = $e->getMessage();
        }
    }

    // -------------------------------------------------------------------------
    // 2. Nhánh xử lý: Thêm ảnh mới (add_images)
    // -------------------------------------------------------------------------
    elseif (isset($_POST['add_images'])) {
        try {
            $newImages = read_uploaded_images($_FILES['product_images'] ?? null);

            if (count($newImages) === 0) {
                throw new RuntimeException('Vui lòng chọn ít nhất một ảnh.');
            }

            $conn->begin_transaction();
            add_product_images($conn, $productID, $product['ProductName'], $newImages);
            $conn->commit();

            $redirectKeepingEdits('images_added');
        } catch (Throwable $e) {
            $conn->rollback();
            $error = $e->getMessage();
        }
    }

    // -------------------------------------------------------------------------
    // 3. Nhánh xử lý: Đổi ảnh chính (set_primary_image)
    // -------------------------------------------------------------------------
    elseif (isset($_POST['set_primary_image'])) {
        $imageID = (int) $_POST['set_primary_image'];

        try {
            $conn->begin_transaction();

            // Đặt tất cả ảnh của sản phẩm về IsPrimary = 0
            $sqlResetPrimary = "
                UPDATE product_images
                SET IsPrimary = 0
                WHERE ProductID = ?
            ";
            $stmtResetPrimary = $conn->prepare($sqlResetPrimary);
            $stmtResetPrimary->bind_param('i', $productID);
            $stmtResetPrimary->execute();
            $stmtResetPrimary->close();

            // Đặt ảnh được chọn thành IsPrimary = 1
            $sqlSetPrimary = "
                UPDATE product_images
                SET IsPrimary = 1
                WHERE ProductImageID = ?
                  AND ProductID = ?
            ";
            $stmtSetPrimary = $conn->prepare($sqlSetPrimary);
            $stmtSetPrimary->bind_param('ii', $imageID, $productID);
            $stmtSetPrimary->execute();

            if ($stmtSetPrimary->affected_rows !== 1) {
                throw new Exception('Không thể đặt ảnh chính.');
            }
            $stmtSetPrimary->close();

            $conn->commit();

            $redirectKeepingEdits('primary_updated');

        } catch (Throwable $e) {
            $conn->rollback();
            $error = $e->getMessage();
        }
    }

    // -------------------------------------------------------------------------
    // 4. Nhánh xử lý: Cập nhật thông tin sản phẩm thông thường
    // -------------------------------------------------------------------------
    else {
        $productCode = trim($_POST['product_code'] ?? '');
        $productName = trim($_POST['product_name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $unit = trim($_POST['unit'] ?? '');
        $price = (float) ($_POST['price'] ?? 0);
        $stockQuantity = (int) ($_POST['stock_quantity'] ?? 0);
        $categoryID = (int) ($_POST['category_id'] ?? 0);
        $supplierID = (int) ($_POST['supplier_id'] ?? 0);
        $isActive = isset($_POST['is_active']) ? 1 : 0;

        if ($productCode === '') {
            $error = 'Mã sản phẩm không được để trống.';
        } elseif ($productName === '') {
            $error = 'Tên sản phẩm không được để trống.';
        } elseif ($price < 0) {
            $error = 'Giá sản phẩm không hợp lệ.';
        } elseif ($stockQuantity < 0) {
            $error = 'Số lượng tồn kho không hợp lệ.';
        } elseif ($categoryID <= 0) {
            $error = 'Vui lòng chọn danh mục.';
        } elseif ($supplierID <= 0) {
            $error = 'Vui lòng chọn nhà cung cấp.';
        } elseif (($error = product_limit_error(
            $productCode,
            $productName,
            $description,
            $unit,
            $price,
            $stockQuantity
        )) === '') {
            $sql = "
                UPDATE products
                SET ProductCode = ?,
                    ProductName = ?,
                    Description = ?,
                    Unit = ?,
                    Price = ?,
                    StockQuantity = ?,
                    IsActive = ?,
                    SupplierID = ?,
                    CategoryID = ?
                WHERE ProductID = ?
            ";

            try {
                // Ảnh đang chọn trong form cũng được lưu cùng lúc với thông tin sản phẩm
                $newImages = read_uploaded_images($_FILES['product_images'] ?? null);

                $conn->begin_transaction();
                $stmt = $conn->prepare($sql);
                $stmt->bind_param(
                    'ssssdiiiii',
                    $productCode,
                    $productName,
                    $description,
                    $unit,
                    $price,
                    $stockQuantity,
                    $isActive,
                    $supplierID,
                    $categoryID,
                    $productID
                );

                $stmt->execute();
                $stmt->close();

                if (count($newImages) > 0) {
                    add_product_images($conn, $productID, $productName, $newImages);
                }
                $conn->commit();

                $_SESSION['flash_success'] = count($newImages) > 0
                    ? 'Đã cập nhật sản phẩm và thêm ' . count($newImages) . ' ảnh.'
                    : 'Đã cập nhật sản phẩm.';
                header('Location: /admin/products/');
                exit;
            } catch (mysqli_sql_exception $e) {
                $conn->rollback();

                if ($e->getCode() === 1062) {
                    $error = "Mã sản phẩm '" . $productCode . "' đã tồn tại. Vui lòng chọn mã khác.";
                } elseif ($e->getCode() === 1452) {
                    $error = 'Danh mục hoặc nhà cung cấp không tồn tại.';
                } else {
                    $error = 'Không thể cập nhật sản phẩm.';
                }
            } catch (RuntimeException $e) {
                $conn->rollback();
                $error = $e->getMessage();
            }
        }

        // Trình duyệt không giữ lại file đã chọn khi form báo lỗi
        if ($error !== '' && !empty($_FILES['product_images']['name'][0])) {
            $error .= ' Ảnh vừa chọn chưa được lưu, vui lòng chọn lại.';
        }
    }
}

/*
 * Đọc danh sách ảnh hiện có của sản phẩm
 */
$sqlImages = "
    SELECT
        ProductImageID,
        ImageFile,
        AltText,
        IsPrimary,
        SortOrder
    FROM product_images
    WHERE ProductID = ?
    ORDER BY SortOrder, ProductImageID
";
$stmtImages = $conn->prepare($sqlImages);
$stmtImages->bind_param('i', $productID);
$stmtImages->execute();
$productImages = $stmtImages->get_result();

// Dữ liệu đang sửa: từ form vừa gửi, hoặc phần nhớ tạm trước khi chuyển hướng
$draft = $_SESSION['product_draft'] ?? null;
unset($_SESSION['product_draft']);

$formInput = $_POST;
$hasUnsavedEdits = false;

if ($_SERVER['REQUEST_METHOD'] !== 'POST' && ($draft['product_id'] ?? 0) === $productID) {
    $formInput = $draft['fields'];

    foreach ($formFields as $field => $column) {
        // Trình duyệt gửi ký tự xuống dòng dạng CRLF
        $newValue = str_replace("\r\n", "\n", (string) ($formInput[$field] ?? '0'));
        $savedValue = str_replace("\r\n", "\n", (string) $product[$column]);
        $hasUnsavedEdits = $hasUnsavedEdits || $newValue !== $savedValue;
    }
}

$selectedCategoryID = $formInput['category_id'] ?? $product['CategoryID'];
$selectedSupplierID = $formInput['supplier_id'] ?? $product['SupplierID'];
$currentIsActive = !empty($formInput)
    ? (isset($formInput['is_active']) ? 1 : 0)
    : (int) $product['IsActive'];

require_once '/var/www/src/includes/admin/header.php';
require_once '/var/www/src/includes/admin/navbar.php';
?>

<div class="container mt-4">
    <h2 class="mb-4">Sửa sản phẩm</h2>

    <?php if ($error !== ''): ?>
        <div class="alert alert-danger">
            <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>

    <?php if (isset($_GET['primary_updated']) && $_GET['primary_updated'] === '1'): ?>
        <div class="alert alert-success">
            Đã cập nhật ảnh chính.
        </div>
    <?php endif; ?>

    <?php if (isset($_GET['images_added']) && $_GET['images_added'] === '1'): ?>
        <div class="alert alert-success">
            Đã thêm hình ảnh sản phẩm.
        </div>
    <?php endif; ?>

    <?php if (isset($_GET['image_deleted']) && $_GET['image_deleted'] === '1'): ?>
        <div class="alert alert-success">
            Đã xóa hình ảnh sản phẩm.
        </div>
    <?php endif; ?>

    <?php if ($hasUnsavedEdits): ?>
        <div class="alert alert-warning">
            Các thông tin bạn đang sửa chưa được lưu. Bấm "Cập nhật sản phẩm" để lưu.
        </div>
    <?php endif; ?>

    <form method="post" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <!--
            Nút submit mặc định: khi nhấn Enter trong ô nhập liệu, trình duyệt dùng nút submit
            đầu tiên của form. Nếu không có nút này, Enter sẽ kích hoạt nút "Xóa ảnh" đầu tiên.
        -->
        <button type="submit" tabindex="-1" aria-hidden="true"
                style="position:absolute;left:-9999px;width:1px;height:1px;overflow:hidden;">
            Cập nhật sản phẩm
        </button>
        <div class="row">
            <div class="col-md-4 mb-3">
                <label for="productCode" class="form-label">Mã sản phẩm</label>
                <input
                    type="text"
                    class="form-control"
                    id="productCode"
                    name="product_code"
                    maxlength="50"
                    value="<?= htmlspecialchars($formInput['product_code'] ?? $product['ProductCode']) ?>"
                    required
                >
            </div>

            <div class="col-md-8 mb-3">
                <label for="productName" class="form-label">Tên sản phẩm</label>
                <input
                    type="text"
                    class="form-control"
                    id="productName"
                    name="product_name"
                    maxlength="255"
                    value="<?= htmlspecialchars($formInput['product_name'] ?? $product['ProductName']) ?>"
                    required
                >
            </div>
        </div>

        <div class="mb-3">
            <label for="description" class="form-label">Mô tả</label>
            <textarea
                class="form-control"
                id="description"
                name="description"
                rows="3"
            ><?= htmlspecialchars($formInput['description'] ?? $product['Description'] ?? '') ?></textarea>
        </div>

        <div class="row">
            <div class="col-md-4 mb-3">
                <label for="unit" class="form-label">Đơn vị</label>
                <input
                    type="text"
                    class="form-control"
                    id="unit"
                    name="unit"
                    maxlength="20"
                    value="<?= htmlspecialchars($formInput['unit'] ?? $product['Unit'] ?? '') ?>"
                >
            </div>

            <div class="col-md-4 mb-3">
                <label for="price" class="form-label">Giá</label>
                <input
                    type="number"
                    step="0.01"
                    min="0"
                    max="9999999999.99"
                    class="form-control"
                    id="price"
                    name="price"
                    value="<?= htmlspecialchars($formInput['price'] ?? $product['Price']) ?>"
                    required
                >
            </div>

            <div class="col-md-4 mb-3">
                <label for="stockQuantity" class="form-label">Tồn kho</label>
                <input
                    type="number"
                    min="0"
                    class="form-control"
                    id="stockQuantity"
                    name="stock_quantity"
                    max="2147483647"
                    value="<?= htmlspecialchars($formInput['stock_quantity'] ?? $product['StockQuantity']) ?>"
                    required
                >
            </div>
        </div>

        <div class="row">
            <div class="col-md-6 mb-3">
                <label for="categoryId" class="form-label">Danh mục</label>
                <select id="categoryId" name="category_id" class="form-select" required>
                    <option value="">-- Chọn danh mục --</option>
                    <?php while ($category = $categories->fetch_assoc()): ?>
                        <option
                            value="<?= $category['CategoryID'] ?>"
                            <?= ((int) $selectedCategoryID === (int) $category['CategoryID']) ? 'selected' : '' ?>
                        >
                            <?= htmlspecialchars($category['CategoryName']) ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>

            <div class="col-md-6 mb-3">
                <label for="supplierId" class="form-label">Nhà cung cấp</label>
                <select id="supplierId" name="supplier_id" class="form-select" required>
                    <option value="">-- Chọn nhà cung cấp --</option>
                    <?php while ($supplier = $suppliers->fetch_assoc()): ?>
                        <option
                            value="<?= $supplier['SupplierID'] ?>"
                            <?= ((int) $selectedSupplierID === (int) $supplier['SupplierID']) ? 'selected' : '' ?>
                        >
                            <?= htmlspecialchars($supplier['SupplierName']) ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>
        </div>

        <div class="form-check mb-3">
            <input
                class="form-check-input"
                type="checkbox"
                id="isActive"
                name="is_active"
                value="1"
                <?= ($currentIsActive === 1) ? 'checked' : '' ?>
            >
            <label class="form-check-label" for="isActive">
                Đang kinh doanh
            </label>
        </div>

        <hr class="my-4">

        <h4 class="mb-3">Hình ảnh sản phẩm</h4>

        <div class="row mb-4">
            <?php if ($productImages->num_rows === 0): ?>
                <div class="col-12">
                    <p class="text-muted">Sản phẩm này hiện chưa có hình ảnh nào.</p>
                </div>
            <?php endif; ?>

            <?php while ($image = $productImages->fetch_assoc()): ?>
                <div class="col-md-3 mb-3">
                    <div class="card h-100">
                        <img
                            src="/uploads/products/<?= htmlspecialchars($image['ImageFile']) ?>"
                            class="card-img-top"
                            alt="<?= htmlspecialchars($image['AltText'] ?? '') ?>"
                            style="height: 180px; object-fit: cover;"
                        >
                        <div class="card-body d-flex flex-column justify-content-between">
                            <div>
                                <small class="text-muted">
                                    Thứ tự: <?= (int) $image['SortOrder'] ?>
                                </small>
                                <?php if ((int) $image['IsPrimary'] === 1): ?>
                                    <div class="mt-2">
                                        <span class="badge bg-success">Ảnh chính</span>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <div class="mt-3">
                                <?php if ((int) $image['IsPrimary'] !== 1): ?>
                                    <button
                                        type="submit"
                                        class="btn btn-outline-primary btn-sm mb-1"
                                        name="set_primary_image"
                                        value="<?= $image['ProductImageID'] ?>"
                                        formaction="/admin/products/edit.php?id=<?= $productID ?>"
                                        formmethod="post"
                                    >
                                        Đặt làm ảnh chính
                                    </button>
                                <?php endif; ?>

                                <button
                                    type="submit"
                                    class="btn btn-outline-danger btn-sm mb-1"
                                    name="delete_image"
                                    value="<?= $image['ProductImageID'] ?>"
                                    formaction="/admin/products/edit.php?id=<?= $productID ?>"
                                    formmethod="post"
                                    onclick="return confirm('Bạn có chắc muốn xóa ảnh này?');"
                                >
                                    Xóa ảnh
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endwhile; ?>
        </div>

        <div class="mb-3">
            <label for="productImages" class="form-label">
                Thêm hình ảnh
            </label>
            <input
                type="file"
                class="form-control"
                id="productImages"
                name="product_images[]"
                accept="image/jpeg,image/png,image/webp"
                multiple
            >
            <div class="form-text">
                Chấp nhận JPG, PNG hoặc WebP. Mỗi ảnh tối đa 2 MB, mỗi sản phẩm tối đa 4 ảnh.
            </div>
        </div>

        <button
            type="submit"
            class="btn btn-outline-success mb-4"
            name="add_images"
            value="1"
        >
            Thêm ảnh
        </button>

        <hr class="my-4">

        <button type="submit" class="btn btn-warning">Cập nhật sản phẩm</button>
        <a href="/admin/products/" class="btn btn-secondary">Hủy</a>
    </form>
</div>

<?php
require_once '/var/www/src/includes/admin/footer.php';
$conn->close();
