<?php
require_once __DIR__ . '/includes/auth.php';

$productId = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$stmt = mysqli_prepare($conn, "SELECT p.*, b.brandName FROM Products p JOIN Brands b ON p.brandID = b.brandID WHERE p.productID = ?");
mysqli_stmt_bind_param($stmt, "i", $productId);
mysqli_stmt_execute($stmt);
$product = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

if (!$product) {
    header("Location: catalog.php");
    exit;
}

$errorMsg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Guest tidak boleh add to cart -> paksa redirect ke login.php
    if (getUserRole() !== 'Member') {
        header("Location: login.php");
        exit;
    }

    $qtyRaw = trim($_POST['quantity'] ?? '');
    if ($qtyRaw === '' || !is_numeric($qtyRaw)) {
        $errorMsg = 'Quantity cannot be empty.';
    } else {
        $qty = (int) $qtyRaw;
        if ($qty < 1) {
            $errorMsg = 'Quantity must be at least 1.';
        } elseif ($qty > $product['productStock']) {
            $errorMsg = 'Quantity cannot exceed available stock (' . $product['productStock'] . ').';
        } else {
            $userId = (int) $_SESSION['userID'];

            // Cek apakah produk sudah ada di cart user
            $chk = mysqli_prepare($conn, "SELECT quantity FROM Carts WHERE userID = ? AND productID = ?");
            mysqli_stmt_bind_param($chk, "ii", $userId, $productId);
            mysqli_stmt_execute($chk);
            $existing = mysqli_fetch_assoc(mysqli_stmt_get_result($chk));
            mysqli_stmt_close($chk);

            if ($existing) {
                $newQty = $existing['quantity'] + $qty;
                if ($newQty > $product['productStock']) {
                    $errorMsg = 'Total quantity in cart exceeds available stock (' . $product['productStock'] . ').';
                } else {
                    $upd = mysqli_prepare($conn, "UPDATE Carts SET quantity = ? WHERE userID = ? AND productID = ?");
                    mysqli_stmt_bind_param($upd, "iii", $newQty, $userId, $productId);
                    mysqli_stmt_execute($upd);
                    mysqli_stmt_close($upd);
                    header("Location: cart.php");
                    exit;
                }
            } else {
                $ins = mysqli_prepare($conn, "INSERT INTO Carts (userID, productID, quantity) VALUES (?, ?, ?)");
                mysqli_stmt_bind_param($ins, "iii", $userId, $productId, $qty);
                mysqli_stmt_execute($ins);
                mysqli_stmt_close($ins);
                header("Location: cart.php");
                exit;
            }
        }
    }
}

$imgPath = 'assets/images/products/' . $product['productImage'];
$hasImg  = ($product['productImage'] !== '' && file_exists(__DIR__ . '/' . $imgPath));

include __DIR__ . '/includes/navbar.php';
?>

<style>
.detail-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 48px;
    align-items: start;
}

.detail-img-box {
    background: #fafafa;
    border: 1px solid #eeeeee;
    border-radius: 4px;
    height: 420px;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 24px;
}

.detail-img-box img {
    max-width: 100%;
    max-height: 100%;
    object-fit: contain;
}

.detail-brand {
    font-size: 12px;
    font-weight: 700;
    letter-spacing: 1px;
    color: #888888;
    text-transform: uppercase;
    margin-bottom: 8px;
}

.detail-title {
    font-size: 28px;
    font-weight: 700;
    line-height: 1.25;
    margin-bottom: 16px;
}

.detail-price {
    font-size: 20px;
    font-weight: 700;
    color: #8b1a1a;
    margin-bottom: 16px;
}

.detail-desc {
    font-size: 14px;
    color: #555555;
    line-height: 1.6;
    margin-bottom: 20px;
}

.detail-stock {
    font-size: 13px;
    color: #666666;
    margin-bottom: 20px;
}

.qty-cart-row {
    display: flex;
    gap: 14px;
    align-items: center;
}

.qty-input {
    width: 90px;
    padding: 10px 12px;
    border: 1px solid #cccccc;
    border-radius: 3px;
    text-align: center;
    font-size: 14px;
}
</style>

<div class="container">
    <?php if ($errorMsg !== ''): ?>
        <div class="alert-popup"><?= htmlspecialchars($errorMsg) ?></div>
    <?php endif; ?>

    <div class="detail-grid">
        <div class="detail-img-box">
            <?php if ($hasImg): ?>
                <img src="<?= htmlspecialchars($imgPath) ?>" alt="<?= htmlspecialchars($product['productName']) ?>">
            <?php else: ?>
                <span style="color:#aaa;">No Image (<?= htmlspecialchars($product['productImage']) ?>)</span>
            <?php endif; ?>
        </div>

        <div>
            <div class="detail-brand"><?= htmlspecialchars($product['brandName']) ?></div>
            <h1 class="detail-title"><?= htmlspecialchars($product['productName']) ?></h1>
            <div class="detail-price">Rp <?= number_format($product['productPrice'], 0, ',', '.') ?></div>
            <p class="detail-desc"><?= htmlspecialchars($product['productDescription'] ?? '') ?></p>
            <div class="detail-stock">Stock Available: <strong><?= $product['productStock'] ?></strong></div>

            <form method="POST" action="product_detail.php?id=<?= $productId ?>">
                <label for="quantity" style="display:block; font-size:12px; color:#666; margin-bottom:6px;">Quantity</label>
                <div class="qty-cart-row">
                    <input type="number" id="quantity" name="quantity" class="qty-input" value="1">
                    <button type="submit" class="btn-primary" style="flex:1;">ADD TO CART</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>