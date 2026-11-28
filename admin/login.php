<?php
// admin/login.php - Examiner & Staff Authentication Portal
require_once __DIR__ . '/../includes/config.php';

$page_title = "Staff & Examiner Login - NYTIL Management Portal";
$login_error = "";
$login_info = "";

if (isset($_GET['timeout']) && $_GET['timeout'] === '1') {
    $login_info = "Your session has expired due to 30 minutes of inactivity. Please log in again.";
}

// Redirect if already logged in
if (is_logged_in()) {
    header("Location: index.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Brute-force rate limiting: 5 attempts per 15 minutes (900 seconds)
    if (!check_rate_limit('admin_login', 5, 900)) {
        $login_error = "Too many failed login attempts. For security, login is temporarily locked for 15 minutes. Please wait and try again.";
    } else {
        $csrf = $_POST['csrf_token'] ?? '';
        if (!verify_csrf($csrf)) {
            $login_error = "Security token mismatch. Please reload the page and try again.";
        } else {
            $username = trim($_POST['username'] ?? '');
            $password = trim($_POST['password'] ?? '');

            if (empty($username) || empty($password)) {
                $login_error = "Please enter both username and password.";
            } else {
                try {
                    // Prepared statement to prevent SQL injection
                    $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? OR email = ? LIMIT 1");
                    $stmt->execute([$username, $username]);
                    $user = $stmt->fetch();

                    if ($user && password_verify($password, $user['password'])) {
                        // Clear rate limit on successful authentication
                        clear_rate_limit('admin_login');

                        // Regenerate session ID to prevent session fixation
                        session_regenerate_id(true);
                        $_SESSION['user_id'] = $user['id'];
                        $_SESSION['user_name'] = $user['full_name'];
                        $_SESSION['user_role'] = $user['role'];
                        $_SESSION['user_email'] = $user['email'];
                        $_SESSION['last_activity'] = time();
                        $_SESSION['user_agent_hash'] = hash('sha256', $_SERVER['HTTP_USER_AGENT'] ?? 'standard_client');

                        header("Location: index.php");
                        exit;
                    } else {
                        $login_error = "Invalid username/email or password.";
                    }
                } catch (Exception $e) {
                    $login_error = "Database authentication error. Please try again.";
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo e($page_title); ?></title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="icon" type="image/png" href="<?php echo SITE_URL; ?>/images/nytil-logo.png">
    <style>
        body {
            background: linear-gradient(135deg, #0b1a30 0%, #1e3c72 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .login-card {
            max-width: 450px;
            width: 100%;
            background: #ffffff;
            border-radius: 16px;
            box-shadow: 0 15px 35px rgba(0,0,0,0.25);
            overflow: hidden;
        }
        .login-header {
            background: #0f2b48;
            padding: 30px 25px;
            text-align: center;
            color: #ffffff;
        }
    </style>
</head>
<body>

<div class="login-card">
    <div class="login-header">
        <a href="<?php echo SITE_URL; ?>/index.php">
            <img src="<?php echo SITE_URL; ?>/images/nytil-logo.png" alt="NYTIL Logo" style="max-height: 55px; background:white; padding:4px 8px; border-radius:6px;" class="mb-3">
        </a>
        <h4 class="fw-bold mb-1">Administrative Portal</h4>
        <small class="text-white-50">BIT 2103 Examination & Production Management</small>
    </div>
    <div class="p-4 p-md-5">
        <?php if (!empty($login_info)): ?>
            <div class="alert alert-info py-2 px-3 small d-flex align-items-center mb-3" role="alert">
                <i class="fas fa-info-circle me-2"></i>
                <div><?php echo e($login_info); ?></div>
            </div>
        <?php endif; ?>

        <?php if (!empty($login_error)): ?>
            <div class="alert alert-danger py-2 px-3 small d-flex align-items-center mb-3" role="alert">
                <i class="fas fa-exclamation-circle me-2"></i>
                <div><?php echo e($login_error); ?></div>
            </div>
        <?php endif; ?>

        <form method="POST" action="login.php">
            <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">

            <div class="mb-3">
                <label class="form-label fw-semibold text-secondary">Username or Email</label>
                <div class="input-group">
                    <span class="input-group-text bg-light"><i class="fas fa-user text-muted"></i></span>
                    <input type="text" name="username" class="form-control" placeholder="Enter username or email" required autofocus>
                </div>
            </div>

            <div class="mb-4">
                <label class="form-label fw-semibold text-secondary">Password</label>
                <div class="input-group">
                    <span class="input-group-text bg-light"><i class="fas fa-lock text-muted"></i></span>
                    <input type="password" name="password" class="form-control" placeholder="Enter password" required>
                </div>
            </div>

            <button type="submit" class="btn btn-danger w-100 py-2 fw-bold shadow-sm">
                <i class="fas fa-sign-in-alt me-2"></i> Authenticate & Enter
            </button>
        </form>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
