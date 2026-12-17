<?php
require_once __DIR__ . '/../includes/auth.php';
requireRole('Admin');

$errorMsg   = '';
$successMsg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add' || $action === 'edit') {
        $brandName   = trim($_POST['brand_name'] ?? '');
        $brandOrigin = trim($_POST['brand_origin'] ?? '');
        $brandId     = (int) ($_POST['brand_id'] ?? 0);

        if ($brandName === '') {
            $errorMsg = 'Brand Name must be filled.';
        } elseif (strlen($brandName) > 30) {
            $errorMsg = 'Brand Name maximum 30 characters.';
        } elseif ($brandOrigin === '') {
            $errorMsg = 'Brand Origin must be filled.';
        } elseif (strlen($brandOrigin) > 100) {
            $errorMsg = 'Brand Origin maximum 100 characters.';
        } else {
            if ($action === 'add') {
                $stmt = mysqli_prepare($conn, "INSERT INTO Brands (brandName, brandOrigin) VALUES (?, ?)");
                mysqli_stmt_bind_param($stmt, "ss", $brandName, $brandOrigin);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
                header("Location: brands.php?msg=added");
                exit;
            } else {
                $stmt = mysqli_prepare($conn, "UPDATE Brands SET brandName = ?, brandOrigin = ? WHERE brandID = ?");
                mysqli_stmt_bind_param($stmt, "ssi", $brandName, $brandOrigin, $brandId);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
                header("Location: brands.php?msg=updated");
                exit;
            }
        }
    } elseif ($action === 'delete') {
        $brandId = (int) ($_POST['brand_id'] ?? 0);

        // Validasi: tidak boleh dihapus jika masih direferensikan di tabel Products
        $chk = mysqli_prepare($conn, "SELECT COUNT(*) AS cnt FROM Products WHERE brandID = ?");
        mysqli_stmt_bind_param($chk, "i", $brandId);
        mysqli_stmt_execute($chk);
        $cnt = mysqli_fetch_assoc(mysqli_stmt_get_result($chk))['cnt'];
        mysqli_stmt_close($chk);

        if ($cnt > 0) {
            $errorMsg = 'Cannot delete brand because it is still referenced in products.';
        } else {
            $del = mysqli_prepare($conn, "DELETE FROM Brands WHERE brandID = ?");
            mysqli_stmt_bind_param($del, "i", $brandId);
            mysqli_stmt_execute($del);
            mysqli_stmt_close($del);
            header("Location: brands.php?msg=deleted");
            exit;
        }
    }
}

if (isset($_GET['msg'])) {
    if ($_GET['msg'] === 'added')   $successMsg = 'Brand added successfully.';
    if ($_GET['msg'] === 'updated') $successMsg = 'Brand updated successfully.';
    if ($_GET['msg'] === 'deleted') $successMsg = 'Brand deleted successfully.';
}

$brands = mysqli_query($conn, "SELECT * FROM Brands ORDER BY brandID ASC");

include __DIR__ . '/../includes/navbar.php';
?>

<style>
.modal-overlay {
    display: none;
    position: fixed;
    inset: 0;
    background: rgba(0, 0, 0, 0.45);
    z-index: 999;
    align-items: center;
    justify-content: center;
}

.modal-overlay.show {
    display: flex;
}

.modal-box {
    background: #ffffff;
    width: 100%;
    max-width: 420px;
    padding: 28px;
    border-radius: 4px;
    box-shadow: 0 8px 24px rgba(0, 0, 0, 0.2);
}

.modal-title {
    font-size: 18px;
    font-weight: 600;
    margin-bottom: 18px;
}

.modal-actions {
    display: flex;
    justify-content: flex-end;
    gap: 10px;
    margin-top: 20px;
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
        <h1 class="page-title">Manage Brands</h1>
        <button type="button" class="btn-maroon-sm" style="border:none; cursor:pointer;" onclick="openAddModal()">ADD BRAND</button>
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
                <th>Brand Name</th>
                <th>Origin</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php while ($row = mysqli_fetch_assoc($brands)): ?>
                <tr>
                    <td><?= $row['brandID'] ?></td>
                    <td><?= htmlspecialchars($row['brandName']) ?></td>
                    <td><?= htmlspecialchars($row['brandOrigin']) ?></td>
                    <td style="display:flex; gap:8px;">
                        <button type="button" class="btn-outline"
                            onclick="openEditModal(<?= $row['brandID'] ?>, '<?= htmlspecialchars($row['brandName'], ENT_QUOTES) ?>', '<?= htmlspecialchars($row['brandOrigin'], ENT_QUOTES) ?>')">
                            EDIT
                        </button>
                        <form method="POST" action="brands.php" onsubmit="return confirm('Delete this brand?');">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="brand_id" value="<?= $row['brandID'] ?>">
                            <button type="submit" class="btn-delete">DELETE</button>
                        </form>
                    </td>
                </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
</div>

<!-- Modal Add / Edit Brand -->
<div class="modal-overlay" id="brandModal">
    <div class="modal-box">
        <h2 class="modal-title" id="modalTitle">Add Brand</h2>
        <form method="POST" action="brands.php">
            <input type="hidden" name="action" id="modalAction" value="add">
            <input type="hidden" name="brand_id" id="modalBrandId" value="">

            <div class="form-group">
                <label for="modalBrandName">Brand Name</label>
                <input type="text" id="modalBrandName" name="brand_name" class="form-control">
            </div>

            <div class="form-group">
                <label for="modalBrandOrigin">Origin</label>
                <input type="text" id="modalBrandOrigin" name="brand_origin" class="form-control">
            </div>

            <div class="modal-actions">
                <button type="button" class="btn-outline" onclick="closeModal()">CANCEL</button>
                <button type="submit" class="btn-maroon-sm" style="border:none; cursor:pointer;">SAVE CHANGES</button>
            </div>
        </form>
    </div>
</div>

<script>
function openAddModal() {
    document.getElementById('modalTitle').textContent = 'Add Brand';
    document.getElementById('modalAction').value = 'add';
    document.getElementById('modalBrandId').value = '';
    document.getElementById('modalBrandName').value = '';
    document.getElementById('modalBrandOrigin').value = '';
    document.getElementById('brandModal').classList.add('show');
}

function openEditModal(id, name, origin) {
    document.getElementById('modalTitle').textContent = 'Edit Brand';
    document.getElementById('modalAction').value = 'edit';
    document.getElementById('modalBrandId').value = id;
    document.getElementById('modalBrandName').value = name;
    document.getElementById('modalBrandOrigin').value = origin;
    document.getElementById('brandModal').classList.add('show');
}

function closeModal() {
    document.getElementById('brandModal').classList.remove('show');
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>