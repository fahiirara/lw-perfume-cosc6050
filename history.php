<?php
require_once __DIR__ . '/includes/auth.php';
requireRole('Member');

$userId = (int) $_SESSION['userID'];

$stmt = mysqli_prepare($conn, "SELECT * FROM Transactions WHERE userID = ? ORDER BY transactionDate DESC, transactionID DESC");
mysqli_stmt_bind_param($stmt, "i", $userId);
mysqli_stmt_execute($stmt);
$transactions = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);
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

.trx-card {
    border: 1px solid #e5e5e5;
    border-radius: 4px;
    padding: 20px 24px;
    margin-bottom: 20px;
    background: #ffffff;
}

.trx-header {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 12px;
    padding-bottom: 14px;
    border-bottom: 1px solid #eeeeee;
    margin-bottom: 12px;
    font-size: 13px;
}

.trx-meta-label {
    color: #888888;
    font-size: 11px;
    margin-bottom: 3px;
}

.trx-meta-val {
    font-weight: 600;
}

.trx-item-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 10px 0;
    border-top: 1px solid #f5f5f5;
    font-size: 13px;
}

.trx-item-left {
    display: flex;
    align-items: center;
    gap: 12px;
}

.trx-item-img {
    width: 44px;
    height: 44px;
    object-fit: contain;
    background: #fafafa;
    border: 1px solid #eeeeee;
    padding: 2px;
}
</style>

<div class="container">
    <h1 class="page-title" style="margin-bottom: 24px;">Transaction History</h1>

    <?php if (empty($transactions)): ?>
        <div class="empty-box">
            <p style="color:#888888;">You have no transactions yet.</p>
        </div>
    <?php else: ?>
        <?php foreach ($transactions as $trx): ?>
            <?php
            $tId = (int) $trx['transactionID'];
            $detStmt = mysqli_prepare($conn, "SELECT td.*, p.productName, p.productImage, b.brandName 
                                              FROM TransactionDetails td
                                              JOIN Products p ON td.productID = p.productID
                                              JOIN Brands b ON p.brandID = b.brandID
                                              WHERE td.transactionID = ?");
            mysqli_stmt_bind_param($detStmt, "i", $tId);
            mysqli_stmt_execute($detStmt);
            $items = mysqli_fetch_all(mysqli_stmt_get_result($detStmt), MYSQLI_ASSOC);
            mysqli_stmt_close($detStmt);
            ?>
            <div class="trx-card">
                <div class="trx-header">
                    <div>
                        <div class="trx-meta-label">Transaction Date</div>
                        <div class="trx-meta-val"><?= date('d F Y, H:i', strtotime($trx['transactionDate'])) ?></div>
                    </div>
                    <div>
                        <div class="trx-meta-label">Total Amount</div>
                        <div class="trx-meta-val" style="color:#8b1a1a;">Rp <?= number_format($trx['totalAmount'], 0, ',', '.') ?></div>
                    </div>
                    <div style="text-align:right;">
                        <div class="trx-meta-label">Trx ID</div>
                        <div class="trx-meta-val">#<?= $trx['transactionID'] ?></div>
                    </div>
                </div>

                <div style="font-size:13px; color:#555; margin-bottom:14px;">
                    <strong>Delivery Address:</strong><br>
                    <?= htmlspecialchars($trx['shippingAddress']) ?>
                </div>

                <?php foreach ($items as $item): ?>
                    <?php
                    $imgPath = 'assets/images/products/' . $item['productImage'];
                    $hasImg  = ($item['productImage'] !== '' && file_exists(__DIR__ . '/' . $imgPath));
                    ?>
                    <div class="trx-item-row">
                        <div class="trx-item-left">
                            <?php if ($hasImg): ?>
                                <img src="<?= htmlspecialchars($imgPath) ?>" alt="" class="trx-item-img">
                            <?php endif; ?>
                            <div>
                                <div style="font-size:11px; color:#888; font-weight:600;"><?= htmlspecialchars($item['brandName']) ?></div>
                                <div><?= htmlspecialchars($item['productName']) ?></div>
                            </div>
                        </div>
                        <div style="color:#666;">x<?= $item['quantity'] ?></div>
                        <div style="font-weight:600;">Rp <?= number_format($item['subtotalPrice'], 0, ',', '.') ?></div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>