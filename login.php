<?php
require_once __DIR__ . '/includes/auth.php';

if (isLoggedIn()) {
    header("Location: " . (getUserRole() === 'Admin' ? 'admin/dashboard.php' : 'index.php'));
    exit;
}

$errors = [];
$loginError = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $remember = isset($_POST['remember_me']);

    if ($email === '') {
        $errors['email'] = 'Email must be filled.';
    }
    if ($password === '') {
        $errors['password'] = 'Password must be filled.';
    }

    if (empty($errors)) {
        $stmt = mysqli_prepare($conn, "SELECT userID, userName, userPassword, userRole FROM Users WHERE userEmail = ?");
        mysqli_stmt_bind_param($stmt, "s", $email);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        $user = mysqli_fetch_assoc($res);
        mysqli_stmt_close($stmt);

        // Cocokkan password (support hash dari Register & plain text dari dummy SQL)
        if ($user && (password_verify($password, $user['userPassword']) || $password === $user['userPassword'])) {
            $_SESSION['userID']   = $user['userID'];
            $_SESSION['userName'] = $user['userName'];
            $_SESSION['userRole'] = $user['userRole'];

            if ($remember) {
                setcookie('remember_user_id', (string) $user['userID'], time() + (86400 * 7), '/');
            }

            if ($user['userRole'] === 'Admin') {
                header("Location: admin/dashboard.php");
            } else {
                header("Location: index.php");
            }
            exit;
        } else {
            $loginError = 'Invalid credentials.';
        }
    }
}

include __DIR__ . '/includes/navbar.php';
?>

<div class="auth-wrapper">
    <h1 class="auth-title">Login</h1>

    <?php if (isset($_GET['registered'])): ?>
        <div class="alert-success">Registration successful! Please login with your account.</div>
    <?php endif; ?>

    <?php if ($loginError !== ''): ?>
        <div class="alert-popup"><?= htmlspecialchars($loginError) ?></div>
    <?php endif; ?>

    <form method="POST" action="login.php" novalidate>
        <div class="form-group">
            <label for="email">Email</label>
            <input type="email" id="email" name="email" class="form-control" value="<?= htmlspecialchars($email) ?>">
            <?php if (isset($errors['email'])): ?>
                <span class="error-inline"><?= $errors['email'] ?></span>
            <?php endif; ?>
        </div>

        <div class="form-group">
            <label for="password">Password</label>
            <input type="password" id="password" name="password" class="form-control">
            <?php if (isset($errors['password'])): ?>
                <span class="error-inline"><?= $errors['password'] ?></span>
            <?php endif; ?>
        </div>

        <label class="checkbox-row">
            <input type="checkbox" name="remember_me" value="1">
            <span>Remember Me</span>
        </label>

        <button type="submit" class="btn-primary">LOGIN</button>
    </form>

    <p class="auth-switch">
        <a href="register.php">Register a new account.</a>
    </p>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>