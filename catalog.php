<?php
require_once __DIR__ . '/includes/auth.php';

// Ambil semua brand untuk dropdown filter
$brandsRes = mysqli_query($conn, "SELECT brandID, brandName FROM Brands ORDER BY brandName ASC");

// Ambil parameter filter dari $_GET
$search  = trim($_GET['search'] ?? '');
$brandId = $_GET['brand'] ?? '';
$sort    = $_GET['sort'] ?? 'newest';

// Susun query dinamis yang aman
$sql = "SELECT p.*, b.brandName 
        FROM Products p 
        JOIN Brands b ON p.brandID = b.brandID 
        WHERE 1=1";
$params = [];
$types  = "";

if ($search !== '') {
    $sql .= " AND (p.productName LIKE ? OR b.brandName LIKE ?)";
    $likeSearch = "%" . $search . "%";
    $params[] = $likeSearch;
    $params[] = $likeSearch;
    $types .= "ss";
}

if ($brandId !== '' && is_numeric($brandId)) {
    $sql .= " AND p.brandID = ?";
    $params[] = (int) $brandId;
    $types .= "i";
}

switch ($sort) {
    case 'highest':
        $sql .= " ORDER BY p.productPrice DESC";
        break;
    case 'lowest':
        $sql .= " ORDER BY p.productPrice ASC";
        break;
    case 'oldest':
        $sql .= " ORDER BY p.productID ASC";
        break;
    default: // newest
        $sql .= " ORDER BY p.productID DESC";
        break;
}

$stmt = mysqli_prepare($conn, $sql);
if (!empty($params)) {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}
mysqli_stmt_execute($stmt);
$productsRes = mysqli_stmt_get_result($stmt);
$products = mysqli_fetch_all($productsRes, MYSQLI_ASSOC);
mysqli_stmt_close($stmt);

include __DIR__ . '/includes/navbar.php';
?>

<style>
.catalog-filter {
    display: flex;
    gap: 12px;
    flex-wrap: wrap;
    margin-bottom: 12px;
}

.catalog-filter .form-control {
    flex: 1;
    min-width: 180px;
}

.btn-apply {
    background-color: #8b1a1a;
    color: #fff;
    border: none;
    padding: 10px 24px;
    border-radius: 3px;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
}

.btn-apply:hover {
    background-color: #6e1414;
}

.results-count {
    font-size: 13px;
    color: #777777;
    margin-bottom: 20px;
}

.product-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(230px, 1fr));
    gap: 20px;
}

.product-card {
    border: 1px solid #eeeeee;
    border-radius: 4px;
    overflow: hidden;
    background: #ffffff;
    transition: box-shadow 0.2s, transform 0.2s;
    display: block;
}

.product-card:hover {
    box-shadow: 0 6px 18px rgba(0, 0, 0, 0.08);
    transform: translateY(-2px);
}

.product-thumb {
    width: 100%;
    height: 220px;
    background-color: #fafafa;
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
    padding: 14px;
}

.product-thumb img {
    max-width: 100%;
    max-height: 100%;
    object-fit: contain;
}

.product-placeholder {
    color: #aaaaaa;
    font-size: 12px;
    text-align: center;
}

.product-info {
    padding: 14px 16px 18px;
}

.product-brand {
    font-size: 11px;
    font-weight: 700;
    color: #888888;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    margin-bottom: 4px;
}

.product-name {
    font-size: 14px;
    font-weight: 500;
    color: #222222;
    margin-bottom: 10px;
    line-height: 1.4;
    min-height: 40px;
}

.product-price {
    font-size: 14px;
    font-weight: 700;
    color: #222222;
}
</style>

<div class="container">
    <form method="GET" action="catalog.php" class="catalog-filter">
        <input type="text" name="search" class="form-control" placeholder="Search perfume..." value="<?= htmlspecialchars($search) ?>">

        <select name="brand" class="form-control" style="max-width: 220px;">
            <option value="">All Brands</option>
            <?php while ($b = mysqli_fetch_assoc($brandsRes)): ?>
                <option value="<?= $b['brandID'] ?>" <?= ($brandId == $b['brandID']) ? 'selected' : '' ?>>
                    <?= htmlspecialchars($b['brandName']) ?>
                </option>
            <?php endwhile; ?>
        </select>

        <select name="sort" class="form-control" style="max-width: 200px;">
            <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Newest First</option>
            <option value="oldest" <?= $sort === 'oldest' ? 'selected' : '' ?>>Oldest First</option>
            <option value="highest" <?= $sort === 'highest' ? 'selected' : '' ?>>Highest Price</option>
            <option value="lowest" <?= $sort === 'lowest' ? 'selected' : '' ?>>Lowest Price</option>
        </select>

        <button type="submit" class="btn-apply">Apply</button>
    </form>

    <p class="results-count">Results: <?= count($products) ?> products</p>

    <?php if (empty($products)): ?>
        <div class="alert-popup">No products found matching your criteria.</div>
    <?php else: ?>
        <div class="product-grid">
            <?php foreach ($products as $p): ?>
                <?php
                $imgPath = 'assets/images/products/' . $p['productImage'];
                $hasImg  = ($p['productImage'] !== '' && file_exists(__DIR__ . '/' . $imgPath));
                ?>
                <a href="product_detail.php?id=<?= $p['productID'] ?>" class="product-card">
                    <div class="product-thumb">
                        <?php if ($hasImg): ?>
                            <img src="<?= htmlspecialchars($imgPath) ?>" alt="<?= htmlspecialchars($p['productName']) ?>">
                        <?php else: ?>
                            <div class="product-placeholder">No Image<br>(<?= htmlspecialchars($p['productImage']) ?>)</div>
                        <?php endif; ?>
                    </div>
                    <div class="product-info">
                        <div class="product-brand"><?= htmlspecialchars($p['brandName']) ?></div>
                        <div class="product-name"><?= htmlspecialchars($p['productName']) ?></div>
                        <div class="product-price">Rp <?= number_format($p['productPrice'], 0, ',', '.') ?></div>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>