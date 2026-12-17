<?php
require_once __DIR__ . '/../includes/auth.php';
requireRole('Admin');

$totalProducts     = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM Products"))['total'];
$totalBrands       = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM Brands"))['total'];
$totalTransactions = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM Transactions"))['total'];

include __DIR__ . '/../includes/navbar.php';
?>

<style>
.dashboard-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
    gap: 24px;
    margin-top: 24px;
}

.summary-card {
    border: 1px solid #e5e5e5;
    border-radius: 4px;
    padding: 28px 20px;
    text-align: center;
    background: #ffffff;
}

.summary-label {
    font-size: 13px;
    color: #666666;
    margin-bottom: 12px;
}

.summary-value {
    font-size: 38px;
    font-weight: 700;
    color: #8b1a1a;
    margin-bottom: 20px;
}
</style>

<div class="container">
    <h1 class="page-title">Admin Dashboard</h1>

    <div class="dashboard-grid">
        <div class="summary-card">
            <div class="summary-label">Total Products</div>
            <div class="summary-value"><?= $totalProducts ?></div>
            <a href="products.php" class="btn-outline">MANAGE PRODUCTS</a>
        </div>

        <div class="summary-card">
            <div class="summary-label">Total Brands</div>
            <div class="summary-value"><?= $totalBrands ?></div>
            <a href="brands.php" class="btn-outline">MANAGE BRANDS</a>
        </div>

        <div class="summary-card">
            <div class="summary-label">Total Transactions</div>
            <div class="summary-value"><?= $totalTransactions ?></div>
            <a href="transactions.php" class="btn-outline">VIEW TRANSACTIONS</a>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>