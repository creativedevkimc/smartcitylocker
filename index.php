<?php
/**
 * File:        index.php
 * Description: Login page — authenticates admin users via username/password
 *              with bcrypt verification and PHP session management.
 * Author:      Castillo - Group 13 — IS226 Web Information Systems
 * Project:     Smart City Transit Locker Network
 */

$pageTitle = 'Login';
require_once 'config/database.php';
require_once 'includes/functions.php';

if (isLoggedIn()) {
    redirect(BASE_URL . '/dashboard.php');
}

$loginError = '';
if ($_POST) {
    if (!validateCsrfToken($_POST['csrf_token'] ?? '')) {
        $loginError = 'Invalid form submission. Please refresh and try again.';
    } else {
        $user = sanitize($conn, $_POST['username'] ?? '');
        $pass = $_POST['password'] ?? '';

        // look up the admin account
        $q = $conn->prepare("SELECT admin_id, username, password, full_name FROM admin_users WHERE username = ?");
        $q->bind_param("s", $user);
        $q->execute();
        $res = $q->get_result();

    if ($res->num_rows == 1) {
        $admin = $res->fetch_assoc();
        if (password_verify($pass, $admin['password'])) {
            // regenerate session ID to prevent fixation attacks
            session_regenerate_id(true);
            // set session and go to dashboard
            $_SESSION['admin_id'] = $admin['admin_id'];
            $_SESSION['username'] = $admin['username'];
            $_SESSION['full_name'] = $admin['full_name'];
            redirect(BASE_URL . '/dashboard.php');
        } else {
            $loginError = 'Invalid username or password.';
        }
    } else {
        $loginError = 'Invalid username or password.';
    }
    $q->close();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Login to Smart City Transit Locker Network Administration">
    <title>Login - Smart City Transit Locker Network</title>
    <link rel="icon" type="image/svg+xml" href="<?= BASE_URL ?>/img/favicon.svg">
    <link href="<?= BASE_URL ?>/css/bootstrap.min.css" rel="stylesheet">
    <link href="<?= BASE_URL ?>/css/bootstrap-icons.css" rel="stylesheet">
    <link href="<?= BASE_URL ?>/css/style.css" rel="stylesheet">
</head>
<body class="login-page">
    <main role="main" aria-label="Login form">
        <div class="login-container">
            <div class="card">
                <div class="card-body">
                    <div class="text-center mb-4">
                        <div class="login-icon" aria-hidden="true">
                            <i class="bi bi-lock"></i>
                        </div>
                        <h1 class="h4">Smart City Transit Locker</h1>
                        <p class="text-muted mb-0">Sign in to the Admin Panel</p>
                    </div>
                    <?php if ($loginError): ?>
                        <div class="alert alert-danger" role="alert">
                            <i class="bi bi-exclamation-triangle" aria-hidden="true"></i> <?= $loginError ?>
                        </div>
                    <?php endif; ?>
                    <form method="POST" aria-label="Login">
                        <?= csrfField() ?>
                        <div class="mb-3">
                            <label for="username" class="form-label">Username</label>
                            <div class="input-group">
                                <span class="input-group-text" aria-hidden="true"><i class="bi bi-person"></i></span>
                                <input type="text"
                                       class="form-control"
                                       id="username"
                                       name="username"
                                       placeholder="Enter username"
                                       autocomplete="username"
                                       required
                                       autofocus
                                >
                            </div>
                        </div>
                        <div class="mb-4">
                            <label for="password" class="form-label">Password</label>
                            <div class="input-group">
                                <span class="input-group-text" aria-hidden="true"><i class="bi bi-key"></i></span>
                                <input type="password"
                                       class="form-control"
                                       id="password"
                                       name="password"
                                       placeholder="Enter password"
                                       autocomplete="current-password"
                                       required
                                >
                            </div>
                        </div>
                        <button type="submit" class="btn btn-primary w-100 py-2 text-center display-block">
                             Sign In <i class="bi bi-box-arrow-in-right" aria-hidden="true"></i>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </main>
    <script src="<?= BASE_URL ?>/js/bootstrap.bundle.min.js"></script>
</body>
</html>
