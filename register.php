<?php
require_once __DIR__ . '/includes/auth.php';

if (isLoggedIn()) {
    header("Location: " . (getUserRole() === 'Admin' ? 'admin/dashboard.php' : 'index.php'));
    exit;
}

$errors = [];
$username = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    // Validasi Username
    if ($username === '') {
        $errors['username'] = 'Username must be filled.';
    } elseif (strlen($username) < 5 || strlen($username) > 20) {
        $errors['username'] = 'Username must be between 5 and 20 characters.';
    } else {
        $stmt = mysqli_prepare($conn, "SELECT userID FROM Users WHERE userName = ?");
        mysqli_stmt_bind_param($stmt, "s", $username);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_store_result($stmt);
        if (mysqli_stmt_num_rows($stmt) > 0) {
            $errors['username'] = 'Username is already taken.';
        }
        mysqli_stmt_close($stmt);
    }

    // Validasi Email
    if ($email === '') {
        $errors['email'] = 'Email must be filled.';
    } elseif (!str_ends_with(strtolower($email), '@gmail.com')) {
        $errors['email'] = 'Email must end with @gmail.com.';
    } else {
        $stmt = mysqli_prepare($conn, "SELECT userID FROM Users WHERE userEmail = ?");
        mysqli_stmt_bind_param($stmt, "s", $email);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_store_result($stmt);
        if (mysqli_stmt_num_rows($stmt) > 0) {
            $errors['email'] = 'Email is already registered.';
        }
        mysqli_stmt_close($stmt);
    }

    // Validasi Password
    if ($password === '') {
        $errors['password'] = 'Password must be filled.';
    } elseif (strlen($password) < 8) {
        $errors['password'] = 'Password must be at least 8 characters long.';
    }

    // Validasi Confirm Password
    if ($confirmPassword === '') {
        $errors['confirm_password'] = 'Confirm Password must be filled.';
    } elseif ($confirmPassword !== $password) {
        $errors['confirm_password'] = 'Confirm Password must match Password.';
    }

    // Jika tidak ada error, simpan ke database
    if (empty($errors)) {
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        $role = 'Member';
        $stmt = mysqli_prepare($conn, "INSERT INTO Users (userName, userEmail, userPassword, userRole) VALUES (?, ?, ?, ?)");
        mysqli_stmt_bind_param($stmt, "ssss", $username, $email, $hashedPassword, $role);
        if (mysqli_stmt_execute($stmt)) {
            mysqli_stmt_close($stmt);
            header("Location: login.php?registered=1");
            exit;
        }
        mysqli_stmt_close($stmt);
    }
}

include __DIR__ . '/includes/navbar.php';
?>

<div class="auth-wrapper">
    <h1 class="auth-title">Register</h1>

    <form method="POST" action="register.php" novalidate>
        <div class="form-group">
            <label for="username">Username</label>
            <input type="text" id="username" name="username" class="form-control" value="<?= htmlspecialchars($username) ?>">
            <?php if (isset($errors['username'])): ?>
                <span class="error-inline"><?= $errors['username'] ?></span>
            <?php endif; ?>
        </div>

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

        <div class="form-group">
            <label for="confirm_password">Confirm Password</label>
            <input type="password" id="confirm_password" name="confirm_password" class="form-control">
            <?php if (isset($errors['confirm_password'])): ?>
                <span class="error-inline"><?= $errors['confirm_password'] ?></span>
            <?php endif; ?>
        </div>

        <button type="submit" class="btn-primary">REGISTER</button>
    </form>

    <p class="auth-switch">
        Already have an account? <a href="login.php">Login here.</a>
    </p>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>