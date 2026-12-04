<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Deteksi otomatis apakah file sedang dibuka dari dalam folder /admin/
$isInAdmin = (strpos($_SERVER['PHP_SELF'], '/admin/') !== false);
$basePath  = $isInAdmin ? '../' : '';

require_once __DIR__ . '/../config/db.php';

// Auto-login jika session kosong tapi Cookie Remember Me masih ada
if (!isset($_SESSION['userID']) && isset($_COOKIE['remember_user_id'])) {
    $cookieUserId = (int) $_COOKIE['remember_user_id'];
    $stmt = mysqli_prepare($conn, "SELECT userID, userName, userRole FROM Users WHERE userID = ?");
    mysqli_stmt_bind_param($stmt, "i", $cookieUserId);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    if ($row = mysqli_fetch_assoc($res)) {
        $_SESSION['userID']   = $row['userID'];
        $_SESSION['userName'] = $row['userName'];
        $_SESSION['userRole'] = $row['userRole'];
    }
    mysqli_stmt_close($stmt);
}

function isLoggedIn() {
    return isset($_SESSION['userID']);
}

function getUserRole() {
    return $_SESSION['userRole'] ?? 'Guest';
}

// Panggil fungsi ini di halaman yang hanya boleh dibuka oleh role tertentu
function requireRole($requiredRole) {
    global $basePath;
    $currentRole = getUserRole();

    if ($currentRole === 'Guest') {
        header("Location: " . $basePath . "login.php");
        exit;
    }

    if ($currentRole !== $requiredRole) {
        if ($currentRole === 'Admin') {
            header("Location: " . $basePath . "admin/dashboard.php");
        } else {
            header("Location: " . $basePath . "index.php");
        }
        exit;
    }
}
?>