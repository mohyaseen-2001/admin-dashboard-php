<?php
require 'config.php';
if (!empty($_SESSION['admin_id'])) redirect('index.php');
$message = isset($_GET['created']) ? 'Admin created. Sign in below.' : '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    checkCsrf();
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $statement = $pdo->prepare("SELECT id,name,email,password,role,status FROM users WHERE email = ? LIMIT 1");
    $statement->execute([$email]);
    $admin = $statement->fetch();
    if ($admin && in_array($admin['role'], ['admin','super_admin'], true) && $admin['status'] === 'active' && password_verify($password, $admin['password'])) {
        session_regenerate_id(true);
        $_SESSION['admin_id'] = (int) $admin['id'];
        $_SESSION['admin_name'] = $admin['name'];
        $_SESSION['admin_role'] = $admin['role'];
        redirect('index.php');
    }
    $message = 'Invalid admin credentials or this account is inactive.';
}
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Admin sign in</title><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"><link rel="stylesheet" href="assets/admin.css"></head>
<body class="auth-page"><main class="auth-box"><p class="eyebrow">MASTERPIECE ADMIN</p><h1>Sign in</h1><?php if ($message): ?><div class="alert alert-info"><?= e($message) ?></div><?php endif; ?><?php if (!$message && (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role IN ('admin','super_admin')")->fetchColumn() === 0): ?><p>No administrator exists yet. <a href="setup-admin.php">Create the first admin</a>.</p><?php endif; ?><form method="post"><?= csrfField() ?><label class="form-label" for="email">Email</label><input class="form-control mb-3" id="email" name="email" type="email" autocomplete="username" required><label class="form-label" for="password">Password</label><input class="form-control mb-3" id="password" name="password" type="password" autocomplete="current-password" required><button class="btn btn-primary w-100">Sign in</button></form></main></body></html>
