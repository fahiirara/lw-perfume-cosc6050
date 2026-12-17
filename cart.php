<?php
require_once __DIR__ . '/includes/auth.php';
requireRole('Member');

$userId   = (int) $_SESSION['userID'];
$errorMsg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'remove') {
        $prodId = (int) ($_POST['product_id'] ?? 0);
        $del = mysqli_prepare($conn, "DELETE FROM Carts WHERE userID = ? AND productID = ?");
        mysqli_stmt_bind_param($del, "ii", $userId, $prodId);
        mysqli_stmt_execute($del);
        mysqli_stmt_close($del);
        header("Location: cart.php");
        exit;
    }

    if ($action === 'update_qty') {
        $prodId = (int) ($_POST['product_id'] ?? 0);
        $newQty = (int) ($_POST['quantity'] ?? 0);

        $stkStmt = mysqli_prepare($conn, "SELECT productStock FROM Products WHERE productID = ?");
        mysqli_stmt_bind_param($stkStmt, "i", $prodId);
        mysqli_stmt_execute($stkStmt);
        $prod = mysqli_fetch_assoc(mysqli_stmt_get_result($stkStmt));
        mysqli_stmt_close($stkStmt);

        if ($newQty < 1) {
            $errorMsg = 'Quantity must be at least 1.';
        } elseif ($prod && $newQty > $prod['productStock']) {
            $errorMsg = 'Quantity cannot exceed available stock (' . $prod['productStock'] . ').';
        } else {
            $upd = mysqli_prepare($conn, "UPDATE Carts SET quantity = ? WHERE userID = ? AND productID = ?");
            mysqli_stmt_bind_param($upd, "iii", $newQty, $userId, $prodId);
            mysqli_stmt_execute($upd);
            mysqli_stmt_close($upd);
            header("Location: cart.php");
            exit;
        }
    }

    if ($action === 'checkout') {
        $selected = $_POST['selected_products'] ?? [];
        if (empty($selected)) {
            $errorMsg = 'Please select at least one item to checkout.';
        } else {
            $_SESSION['checkout_items'] = array_map('intval', $selected);
            header("Location: checkout.php");
            exit;
        }
    }
}

$sql = "SELECT c.productID, c.quantity, p.productName, p.productPrice, p.productStock, p.productImage, b.brandName
        FROM Carts c
        JOIN Products p ON c.productID = p.productID
        JOIN Brands b ON p.brandID = b.brandID
        WHERE c.userID = ?";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $userId);
mysqli_stmt_execute($stmt);
$cartItems = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);
mysqli_stmt_close($stmt);

include __DIR__ . '/includes/navbar.php';
?>

<style>
.empty-box {
    border: 1px solid #eeeeee;
    background: #fafafa;
    padding: 48px 24px;
    text-align: center;
    border-radius: 4px;
}

.cart-layout {
    display: grid;
    grid-template-columns: 2fr 1fr;
    gap: 28px;
    align-items: start;
}

.summary-box {
    border: 1px solid #e5e5e5;
    padding: 24px;
    border-radius: 4px;
    background: #ffffff;
}

.summary-total {
    font-size: 20px;
    font-weight: 700;
    color: #8b1a1a;
    margin: 10px 0 20px;
}

.cart-product-cell {
    display: flex;
    align-items: center;
    gap: 12px;
}

.cart-thumb {
    width: 56px;
    height: 56px;
    object-fit: contain;
    border: 1px solid #eeeeee;
    padding: 3px;
}
</style>

<div class="container">
    <h1 class="page-title" style="margin-bottom: 24px;">Shopping Cart</h1>

    <?php if ($errorMsg !== ''): ?>
        <div class="alert-popup"><?= htmlspecialchars($errorMsg) ?></div>
    <?php endif; ?>

    <?php if (empty($cartItems)): ?>
        <div class="empty-box">
            <p style="color:#888888; margin-bottom:18px;">Your cart is empty.</p>
            <a href="catalog.php" class="btn-maroon-sm">CONTINUE SHOPPING</a>
        </div>
    <?php else: ?>
        <div class="cart-layout">
            <div>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th><input type="checkbox" id="selectAll" checked onchange="toggleAll(this)"></th>
                            <th>Product</th>
                            <th>Price</th>
                            <th>Quantity</th>
                            <th>Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($cartItems as $item): ?>
                            <?php
                            $subtotal = $item['productPrice'] * $item['quantity'];
                            $imgPath  = 'assets/images/products/' . $item['productImage'];
                            $hasImg   = ($item['productImage'] !== '' && file_exists(__DIR__ . '/' . $imgPath));
                            ?>
                            <tr>
                                <td>
                                    <input type="checkbox" class="item-check"
                                           value="<?= $item['productID'] ?>"
                                           data-subtotal="<?= $subtotal ?>"
                                           checked
                                           onchange="updateSelectedTotal()">
                                </td>
                                <td>
                                    <div class="cart-product-cell">
                                        <?php if ($hasImg): ?>
                                            <img src="<?= htmlspecialchars($imgPath) ?>" alt="" class="cart-thumb">
                                        <?php endif; ?>
                                        <div>
                                            <div style="font-size:11px; color:#888; font-weight:700;"><?= htmlspecialchars($item['brandName']) ?></div>
                                            <div style="font-weight:500;"><?= htmlspecialchars($item['productName']) ?></div>
                                            <form method="POST" action="cart.php" style="margin-top:4px;">
                                                <input type="hidden" name="action" value="remove">
                                                <input type="hidden" name="product_id" value="<?= $item['productID'] ?>">
                                                <button type="submit" style="background:none; border:none; color:#8b1a1a; font-size:12px; cursor:pointer; padding:0;">Remove</button>
                                            </form>
                                        </div>
                                    </div>
                                </td>
                                <td>Rp <?= number_format($item['productPrice'], 0, ',', '.') ?></td>
                                <td>
                                    <form method="POST" action="cart.php" style="display:flex; gap:6px; align-items:center;">
                                        <input type="hidden" name="action" value="update_qty">
                                        <input type="hidden" name="product_id" value="<?= $item['productID'] ?>">
                                        <input type="number" name="quantity" value="<?= $item['quantity'] ?>" min="1" max="<?= $item['productStock'] ?>"
                                               style="width:58px; padding:5px; border:1px solid #ccc; border-radius:3px;">
                                        <button type="submit" class="btn-outline" style="padding:5px 8px; font-size:11px;">Update</button>
                                    </form>
                                </td>
                                <td style="font-weight:600;">Rp <?= number_format($subtotal, 0, ',', '.') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <div class="summary-box">
                <h3 style="font-size:16px; margin-bottom:12px;">Order Summary</h3>
                <div style="font-size:13px; color:#666;">Selected Total</div>
                <div class="summary-total" id="selectedTotalText">Rp 0</div>

                <form method="POST" action="cart.php" id="checkoutForm" onsubmit="return prepareCheckout()">
                    <input type="hidden" name="action" value="checkout">
                    <div id="hiddenInputs"></div>
                    <button type="submit" class="btn-primary">PROCEED TO CHECKOUT</button>
                </form>
            </div>
        </div>

        <script>
        function formatRp(num) {
            return 'Rp ' + num.toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');
        }

        function updateSelectedTotal() {
            const checks = document.querySelectorAll('.item-check');
            let total = 0;
            let allChecked = true;
            checks.forEach(cb => {
                if (cb.checked) {
                    total += parseInt(cb.dataset.subtotal, 10);
                } else {
                    allChecked = false;
                }
            });
            document.getElementById('selectAll').checked = allChecked;
            document.getElementById('selectedTotalText').textContent = formatRp(total);
        }

        function toggleAll(master) {
            document.querySelectorAll('.item-check').forEach(cb => cb.checked = master.checked);
            updateSelectedTotal();
        }

        function prepareCheckout() {
            const container = document.getElementById('hiddenInputs');
            container.innerHTML = '';
            const checked = document.querySelectorAll('.item-check:checked');
            if (checked.length === 0) {
                alert('Please select at least one item to checkout.');
                return false;
            }
            checked.forEach(cb => {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'selected_products[]';
                input.value = cb.value;
                container.appendChild(input);
            });
            return true;
        }

        updateSelectedTotal();
        </script>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>