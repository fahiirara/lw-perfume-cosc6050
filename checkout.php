<?php
require_once __DIR__ . '/includes/auth.php';
requireRole('Member');

$userId = (int) $_SESSION['userID'];
$selectedIds = $_SESSION['checkout_items'] ?? [];

if (empty($selectedIds)) {
    header("Location: cart.php");
    exit;
}

// Ambil item yang dipilih dari Carts + info produk
$placeholders = implode(',', array_fill(0, count($selectedIds), '?'));
$types = 'i' . str_repeat('i', count($selectedIds));
$params = array_merge([$userId], $selectedIds);

$sql = "SELECT c.productID, c.quantity, p.productName, p.productPrice, p.productStock, b.brandName
        FROM Carts c
        JOIN Products p ON c.productID = p.productID
        JOIN Brands b ON p.brandID = b.brandID
        WHERE c.userID = ? AND c.productID IN ($placeholders)";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, $types, ...$params);
mysqli_stmt_execute($stmt);
$items = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);
mysqli_stmt_close($stmt);

if (empty($items)) {
    header("Location: cart.php");
    exit;
}

$grandTotal = 0;
foreach ($items as $it) {
    $grandTotal += $it['productPrice'] * $it['quantity'];
}

$errorMsg = '';
$address  = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $address = trim($_POST['shipping_address'] ?? '');

    if ($address === '') {
        $errorMsg = 'Shipping Address must be filled.';
    } elseif (strlen($address) < 15) {
        $errorMsg = 'Shipping Address minimum 15 characters.';
    } else {
        // Cek stok sekali lagi sebelum transaksi diproses
        foreach ($items as $it) {
            if ($it['quantity'] > $it['productStock']) {
                $errorMsg = 'Stock is not enough for ' . $it['productName'] . '.';
                break;
            }
        }
    }

    if ($errorMsg === '') {
        // 1. Insert ke tabel Transactions
        $insTrx = mysqli_prepare($conn, "INSERT INTO Transactions (userID, transactionDate, totalAmount, shippingAddress) VALUES (?, NOW(), ?, ?)");
        mysqli_stmt_bind_param($insTrx, "iis", $userId, $grandTotal, $address);
        mysqli_stmt_execute($insTrx);
        $newTrxId = mysqli_insert_id($conn);
        mysqli_stmt_close($insTrx);

        // 2. Insert ke TransactionDetails, kurangi stok Products, & hapus dari Carts
        foreach ($items as $it) {
            $prodId   = (int) $it['productID'];
            $qty      = (int) $it['quantity'];
            $subtotal = $it['productPrice'] * $qty;

            $insDet = mysqli_prepare($conn, "INSERT INTO TransactionDetails (transactionID, productID, quantity, subtotalPrice) VALUES (?, ?, ?, ?)");
            mysqli_stmt_bind_param($insDet, "iiii", $newTrxId, $prodId, $qty, $subtotal);
            mysqli_stmt_execute($insDet);
            mysqli_stmt_close($insDet);

            $updStk = mysqli_prepare($conn, "UPDATE Products SET productStock = productStock - ? WHERE productID = ?");
            mysqli_stmt_bind_param($updStk, "ii", $qty, $prodId);
            mysqli_stmt_execute($updStk);
            mysqli_stmt_close($updStk);

            $delCart = mysqli_prepare($conn, "DELETE FROM Carts WHERE userID = ? AND productID = ?");
            mysqli_stmt_bind_param($delCart, "ii", $userId, $prodId);
            mysqli_stmt_execute($delCart);
            mysqli_stmt_close($delCart);
        }

        unset($_SESSION['checkout_items']);
        header("Location: history.php");
        exit;
    }
}

include __DIR__ . '/includes/navbar.php';
?>

<style>
.checkout-grid {
    display: grid;
    grid-template-columns: 1.5fr 1fr;
    gap: 28px;
    align-items: start;
}

.checkout-box {
    border: 1px solid #e5e5e5;
    padding: 24px;
    border-radius: 4px;
    background: #ffffff;
}

.summary-item {
    display: flex;
    justify-content: space-between;
    font-size: 13px;
    padding: 10px 0;
    border-bottom: 1px solid #f0f0f0;
}

.grand-total-row {
    display: flex;
    justify-content: space-between;
    font-size: 16px;
    font-weight: 700;
    margin-top: 16px;
    margin-bottom: 16px;
}
</style>

<div class="container">
    <h1 class="page-title" style="margin-bottom: 24px;">Checkout</h1>

    <?php if ($errorMsg !== ''): ?>
        <div class="alert-popup"><?= htmlspecialchars($errorMsg) ?></div>
    <?php endif; ?>

    <div class="checkout-grid">
        <div class="checkout-box">
            <h3 style="font-size:16px; margin-bottom:16px;">Shipping Details</h3>
            <form method="POST" action="checkout.php" novalidate>
                <div class="form-group">
                    <label for="shipping_address">Full Mailing Address</label>
                    <textarea id="shipping_address" name="shipping_address" class="form-control" rows="4" placeholder="Enter your full shipping address..."><?= htmlspecialchars($address) ?></textarea>
                </div>
                <button type="submit" class="btn-primary">PLACE ORDER</button>
            </form>
        </div>

        <div class="checkout-box">
            <h3 style="font-size:16px; margin-bottom:12px;">Order Summary</h3>

            <?php foreach ($items as $it): ?>
                <div class="summary-item">
                    <div>
                        <div style="font-weight:500;"><?= htmlspecialchars($it['productName']) ?></div>
                        <div style="font-size:11px; color:#888;"><?= htmlspecialchars($it['brandName']) ?> • x<?= $it['quantity'] ?></div>
                    </div>
                    <div style="font-weight:600;">Rp <?= number_format($it['productPrice'] * $it['quantity'], 0, ',', '.') ?></div>
                </div>
            <?php endforeach; ?>

            <div class="grand-total-row">
                <span>Grand Total</span>
                <span style="color:#8b1a1a;">Rp <?= number_format($grandTotal, 0, ',', '.') ?></span>
            </div>

            <div style="text-align:center;">
                <a href="cart.php" style="font-size:12px; color:#8b1a1a; font-weight:600;">&larr; BACK TO CART</a>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>