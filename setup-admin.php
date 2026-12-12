<?php
require 'config.php';
$existingAdmins = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role IN ('admin','super_admin')")->fetchColumn();
if ($existingAdmins > 0) {
    http_response_code(403);
    exit('An admin account already exists. Remove or restrict setup-admin.php after initial setup.');
}
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    checkCsrf();
    $name = trim($_POST['name'] ?? '');
    $email = filter_var(trim($_POST['email'] ?? ''), FILTER_VALIDATE_EMAIL);
    $password = $_POST['password'] ?? '';
    if ($name === '' || !$email || strlen($password) < 10) {
        $message = 'Enter a name, valid email, and password with at least 10 characters.';
    } else {
        $statement = $pdo->prepare("INSERT INTO users (name,email,password,role,status) VALUES (?,?,?,'super_admin','active')");
        try {
            $statement->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT)]);
            redirect('login.php?created=1');
        } catch (PDOException $error) {
            $message = 'Could not create the admin. Check whether this email already exists.';
        }
    }
}
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Initial admin setup</title><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"><link rel="stylesheet" href="assets/admin.css"></head>
<body class="auth-page"><main class="auth-box"><p class="eyebrow">FIRST RUN SETUP</p><h1>Create the first admin</h1><p>This page works only before an admin account has been created.</p><?php if ($message): ?><div class="alert alert-warning"><?= e($message) ?></div><?php endif; ?><form method="post"><?= csrfField() ?><label class="form-label" for="name">Full name</label><input class="form-control mb-3" id="name" name="name" required><label class="form-label" for="email">Email</label><input class="form-control mb-3" id="email" type="email" name="email" required><label class="form-label" for="password">Password (10+ characters)</label><input class="form-control mb-3" id="password" type="password" name="password" minlength="10" required><button class="btn btn-primary w-100">Create super admin</button></form></main></body></html>
