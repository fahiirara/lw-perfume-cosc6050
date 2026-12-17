<?php
require_once __DIR__ . '/../includes/auth.php';
requireRole('Admin');

$editId = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$isEdit = ($editId > 0);

$brandId     = '';
$productName = '';
$description = '';
$price       = '';
$stock       = '';
$oldImage    = '';

if ($isEdit) {
    $stmt = mysqli_prepare($conn, "SELECT * FROM Products WHERE productID = ?");
    mysqli_stmt_bind_param($stmt, "i", $editId);
    mysqli_stmt_execute($stmt);
    $existing = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);

    if (!$existing) {
        header("Location: products.php");
        exit;
    }

    $brandId     = $existing['brandID'];
    $productName = $existing['productName'];
    $description = $existing['productDescription'];
    $price       = $existing['productPrice'];
    $stock       = $existing['productStock'];
    $oldImage    = $existing['productImage'];
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $brandId     = $_POST['brand_id'] ?? '';
    $productName = trim($_POST['product_name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $price       = trim($_POST['price'] ?? '');
    $stock       = trim($_POST['stock'] ?? '');

    // Validasi Brand
    if ($brandId === '' || !is_numeric($brandId)) {
        $errors['brand_id'] = 'Brand must be chosen from existing brand list.';
    } else {
        $chkBrand = mysqli_prepare($conn, "SELECT brandID FROM Brands WHERE brandID = ?");
        $bIdInt = (int) $brandId;
        mysqli_stmt_bind_param($chkBrand, "i", $bIdInt);
        mysqli_stmt_execute($chkBrand);
        mysqli_stmt_store_result($chkBrand);
        if (mysqli_stmt_num_rows($chkBrand) === 0) {
            $errors['brand_id'] = 'Selected brand does not exist.';
        }
        mysqli_stmt_close($chkBrand);
    }

    // Validasi Name
    if ($productName === '') {
        $errors['product_name'] = 'Product Name must be filled.';
    } elseif (strlen($productName) < 3) {
        $errors['product_name'] = 'Product Name minimum 3 characters.';
    }

    // Validasi Price
    if ($price === '') {
        $errors['price'] = 'Price must be filled.';
    } elseif (!is_numeric($price) || (int) $price <= 0) {
        $errors['price'] = 'Price must be numeric and greater than 0.';
    }

    // Validasi Stock
    if ($stock === '') {
        $errors['stock'] = 'Stock must be filled.';
    } elseif (!is_numeric($stock) || (int) $stock < 0) {
        $errors['stock'] = 'Stock must be numeric and >= 0.';
    }

    // Validasi Image
    $finalImage = $oldImage;
    $hasNewFile = isset($_FILES['product_image']) && $_FILES['product_image']['error'] !== UPLOAD_ERR_NO_FILE;

    if (!$isEdit && !$hasNewFile) {
        $errors['product_image'] = 'Product Image must be uploaded.';
    } elseif ($hasNewFile) {
        $fileName = $_FILES['product_image']['name'];
        $fileTmp  = $_FILES['product_image']['tmp_name'];
        $ext      = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
        $allowed  = ['jpg', 'jpeg', 'png'];

        if (!in_array($ext, $allowed)) {
            $errors['product_image'] = 'Image must be valid format (.jpg, .jpeg, or .png).';
        } else {
            $uploadDir = __DIR__ . '/../assets/images/products/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0777, true);
            }
            $newFileName = time() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '_', $fileName);
            if (move_uploaded_file($fileTmp, $uploadDir . $newFileName)) {
                $finalImage = $newFileName;
            } else {
                $errors['product_image'] = 'Failed to upload image.';
            }
        }
    }

    // Simpan ke database jika valid
    if (empty($errors)) {
        $bIdInt   = (int) $brandId;
        $priceInt = (int) $price;
        $stockInt = (int) $stock;

        if ($isEdit) {
            $stmt = mysqli_prepare($conn, "UPDATE Products SET brandID=?, productName=?, productDescription=?, productPrice=?, productStock=?, productImage=? WHERE productID=?");
            mysqli_stmt_bind_param($stmt, "issiisi", $bIdInt, $productName, $description, $priceInt, $stockInt, $finalImage, $editId);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
            header("Location: products.php?msg=updated");
            exit;
        } else {
            $stmt = mysqli_prepare($conn, "INSERT INTO Products (brandID, productName, productDescription, productPrice, productStock, productImage) VALUES (?, ?, ?, ?, ?, ?)");
            mysqli_stmt_bind_param($stmt, "issiis", $bIdInt, $productName, $description, $priceInt, $stockInt, $finalImage);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
            header("Location: products.php?msg=added");
            exit;
        }
    }
}

$brandsRes = mysqli_query($conn, "SELECT brandID, brandName FROM Brands ORDER BY brandName ASC");

include __DIR__ . '/../includes/navbar.php';
?>

<div class="container" style="max-width: 640px;">
    <h1 class="page-title" style="text-align:center; margin-bottom:28px;">
        <?= $isEdit ? 'Edit Product' : 'Add Product' ?>
    </h1>

    <form method="POST" action="product_form.php<?= $isEdit ? '?id=' . $editId : '' ?>" enctype="multipart/form-data" novalidate>
        <div class="form-group">
            <label for="brand_id">Brand</label>
            <select id="brand_id" name="brand_id" class="form-control">
                <option value="">Select Brand</option>
                <?php while ($b = mysqli_fetch_assoc($brandsRes)): ?>
                    <option value="<?= $b['brandID'] ?>" <?= ($brandId == $b['brandID']) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($b['brandName']) ?>
                    </option>
                <?php endwhile; ?>
            </select>
            <?php if (isset($errors['brand_id'])): ?>
                <span class="error-inline"><?= $errors['brand_id'] ?></span>
            <?php endif; ?>
        </div>

        <div class="form-group">
            <label for="product_name">Product Name</label>
            <input type="text" id="product_name" name="product_name" class="form-control" value="<?= htmlspecialchars($productName) ?>">
            <?php if (isset($errors['product_name'])): ?>
                <span class="error-inline"><?= $errors['product_name'] ?></span>
            <?php endif; ?>
        </div>

        <div class="form-group">
            <label for="description">Description</label>
            <textarea id="description" name="description" class="form-control" rows="4"><?= htmlspecialchars($description) ?></textarea>
        </div>

        <div class="form-group">
            <label for="price">Price (Rp)</label>
            <input type="number" id="price" name="price" class="form-control" value="<?= htmlspecialchars($price) ?>">
            <?php if (isset($errors['price'])): ?>
                <span class="error-inline"><?= $errors['price'] ?></span>
            <?php endif; ?>
        </div>

        <div class="form-group">
            <label for="stock">Stock</label>
            <input type="number" id="stock" name="stock" class="form-control" value="<?= htmlspecialchars($stock) ?>">
            <?php if (isset($errors['stock'])): ?>
                <span class="error-inline"><?= $errors['stock'] ?></span>
            <?php endif; ?>
        </div>

        <div class="form-group">
            <label for="product_image">Product Image</label>
            <?php if ($isEdit && $oldImage !== '' && file_exists(__DIR__ . '/../assets/images/products/' . $oldImage)): ?>
                <div style="margin-bottom:8px;">
                    <img src="../assets/images/products/<?= htmlspecialchars($oldImage) ?>" alt="" style="width:70px; height:70px; object-fit:contain; border:1px solid #eee; padding:4px;">
                </div>
            <?php endif; ?>
            <input type="file" id="product_image" name="product_image" class="form-control" accept=".jpg,.jpeg,.png">
            <small style="color:#888888; font-size:11px;">Accepted formats: .jpg, .jpeg, .png</small>
            <?php if (isset($errors['product_image'])): ?>
                <span class="error-inline"><?= $errors['product_image'] ?></span>
            <?php endif; ?>
        </div>

        <div style="display:flex; gap:12px; margin-top:24px;">
            <a href="products.php" class="btn-outline" style="flex:1; text-align:center; padding:11px;">CANCEL</a>
            <button type="submit" class="btn-primary" style="flex:1;">SAVE PRODUCT</button>
        </div>
    </form>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>