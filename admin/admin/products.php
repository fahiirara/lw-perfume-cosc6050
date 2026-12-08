<?php
require_once __DIR__ . '/../includes/auth.php';
requireRole('Admin');

$errorMsg   = '';
$successMsg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    $productId = (int) ($_POST['product_id'] ?? 0);

    // Validasi: produk hanya boleh dihapus jika tidak direferensikan di TransactionDetails
    $chk = mysqli_prepare($conn, "SELECT COUNT(*) AS cnt FROM TransactionDetails WHERE productID = ?");
    mysqli_stmt_bind_param($chk, "i", $productId);
    mysqli_stmt_execute($chk);
    $cnt = mysqli_fetch_assoc(mysqli_stmt_get_result($chk))['cnt'];
    mysqli_stmt_close($chk);

    if ($cnt > 0) {
        $errorMsg = 'Cannot delete product because it is referenced in existing transactions.';
    } else {
        $del = mysqli_prepare($conn, "DELETE FROM Products WHERE productID = ?");
        mysqli_stmt_bind_param($del, "i", $productId);
        mysqli_stmt_execute($del);
        mysqli_stmt_close($del);
        header("Location: products.php?msg=deleted");
        exit;
    }
}

if (isset($_GET['msg'])) {
    if ($_GET['msg'] === 'added')   $successMsg = 'Product added successfully.';
    if ($_GET['msg'] === 'updated') $successMsg = 'Product updated successfully.';
    if ($_GET['msg'] === 'deleted') $successMsg = 'Product deleted successfully.';
}

$sql = "SELECT p.*, b.brandName 
        FROM Products p 
        JOIN Brands b ON p.brandID = b.brandID 
        ORDER BY p.productID DESC";
$products = mysqli_query($conn, $sql);

include __DIR__ . '/../includes/navbar.php';
?>

<style>
.thumb-sm {
    width: 48px;
    height: 48px;
    object-fit: contain;
    background: #fafafa;
    border: 1px solid #eeeeee;
    padding: 3px;
    border-radius: 3px;
}

.btn-delete {
    background-color: #8b1a1a;
    color: #ffffff;
    border: none;
    padding: 7px 14px;
    border-radius: 3px;
    font-size: 12px;
    font-weight: 600;
    cursor: pointer;
}

.btn-delete:hover {
    background-color: #6e1414;
}
</style>

<div class="container">
    <div class="page-header">
        <h1 class="page-title">Manage Products</h1>
        <a href="product_form.php" class="btn-maroon-sm">ADD PRODUCT</a>
    </div>

    <?php if ($errorMsg !== ''): ?>
        <div class="alert-popup"><?= htmlspecialchars($errorMsg) ?></div>
    <?php endif; ?>

    <?php if ($successMsg !== ''): ?>
        <div class="alert-success"><?= htmlspecialchars($successMsg) ?></div>
    <?php endif; ?>

    <table class="data-table">
        <thead>
            <tr>
                <th>ID</th>
                <th>Image</th>
                <th>Product Name</th>
                <th>Brand</th>
                <th>Price</th>
                <th>Stock</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php while ($row = mysqli_fetch_assoc($products)): ?>
                <?php
                $imgPath = '../assets/images/products/' . $row['productImage'];
                $hasImg  = ($row['productImage'] !== '' && file_exists(__DIR__ . '/' . $imgPath));
                ?>
                <tr>
                    <td><?= $row['productID'] ?></td>
                    <td>
                        <?php if ($hasImg): ?>
                            <img src="<?= htmlspecialchars($imgPath) ?>" alt="" class="thumb-sm">
                        <?php else: ?>
                            <span style="font-size:11px; color:#999;">No Img</span>
                        <?php endif; ?>
                    </td>
                    <td><?= htmlspecialchars($row['productName']) ?></td>
                    <td><?= htmlspecialchars($row['brandName']) ?></td>
                    <td>Rp <?= number_format($row['productPrice'], 0, ',', '.') ?></td>
                    <td><?= $row['productStock'] ?></td>
                    <td>
                        <div style="display:flex; gap:8px;">
                            <a href="product_form.php?id=<?= $row['productID'] ?>" class="btn-outline">EDIT</a>
                            <form method="POST" action="products.php" onsubmit="return confirm('Delete this product?');">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="product_id" value="<?= $row['productID'] ?>">
                                <button type="submit" class="btn-delete">DELETE</button>
                            </form>
                        </div>
                    </td>
                </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>