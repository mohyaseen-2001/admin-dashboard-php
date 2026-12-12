<?php
require 'config.php'; requireAdmin(); require 'includes/activity.php';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    checkCsrf();
    $userId = (int) ($_POST['user_id'] ?? 0);
    $action = $_POST['action'] ?? '';
    $findUser = $pdo->prepare('SELECT id,role,status,deleted_at FROM users WHERE id = ?');
    $findUser->execute([$userId]); $target = $findUser->fetch();
    if (!$target) { $error = 'User was not found.'; }
    elseif ($userId === (int) $_SESSION['admin_id'] && $action !== 'save_role') { $error = 'You cannot ban or archive your own account.'; }
    elseif ($action === 'save_role') {
        requireSuperAdmin();
        $newRole = $_POST['role'] ?? '';
        if (!in_array($newRole, ['user','admin','super_admin'], true)) $error = 'Invalid role.';
        elseif ($userId === (int) $_SESSION['admin_id'] && $newRole !== $target['role']) $error = 'You cannot change your own role.';
        elseif ($target['role'] === 'super_admin' && $userId !== (int) $_SESSION['admin_id'] && $newRole !== 'super_admin') $error = 'Another super admin cannot be demoted here.';
        else { $update = $pdo->prepare('UPDATE users SET role = ? WHERE id = ?'); $update->execute([$newRole,$userId]); logActivity($pdo,'Updated user role','User #' . $userId . ' set to ' . $newRole); }
    } elseif ($action === 'toggle_status') {
        if ($target['role'] !== 'user' && ($_SESSION['admin_role'] ?? '') !== 'super_admin') $error = 'Only a super admin can change an admin account.';
        else { $newStatus = $target['status'] === 'active' ? 'banned' : 'active'; $update = $pdo->prepare('UPDATE users SET status = ? WHERE id = ?'); $update->execute([$newStatus,$userId]); logActivity($pdo,'Changed user status','User #' . $userId . ' is ' . $newStatus); }
    } elseif ($action === 'archive') {
        if ($target['role'] !== 'user' && ($_SESSION['admin_role'] ?? '') !== 'super_admin') $error = 'Only a super admin can archive an admin account.';
        else { $update = $pdo->prepare("UPDATE users SET deleted_at = COALESCE(deleted_at, NOW()), status = 'banned' WHERE id = ?"); $update->execute([$userId]); logActivity($pdo,'Archived user','User #' . $userId); }
    }
}
$search = trim($_GET['q'] ?? ''); $roleFilter = $_GET['role'] ?? ''; $statusFilter = $_GET['status'] ?? '';
$where = ['deleted_at IS NULL']; $params = [];
if ($search !== '') { $where[] = '(name LIKE ? OR email LIKE ?)'; $params[] = "%$search%"; $params[] = "%$search%"; }
if (in_array($roleFilter,['user','admin','super_admin'],true)) { $where[] = 'role = ?'; $params[] = $roleFilter; }
if (in_array($statusFilter,['active','banned'],true)) { $where[] = 'status = ?'; $params[] = $statusFilter; }
$whereSql = implode(' AND ', $where); $limit = 10; $page = pageValue();
$count = $pdo->prepare("SELECT COUNT(*) FROM users WHERE $whereSql"); $count->execute($params); $total = (int) $count->fetchColumn(); $pages = max(1,(int) ceil($total/$limit)); $page = min($page,$pages); $offset = ($page-1)*$limit;
$list = $pdo->prepare("SELECT id,name,email,role,status,created_at FROM users WHERE $whereSql ORDER BY created_at DESC LIMIT $limit OFFSET $offset"); $list->execute($params); $users = $list->fetchAll();
require 'includes/header.php';
?>
<div class="page-heading"><div><p class="eyebrow">PEOPLE</p><h1>Users</h1><p class="text-muted">Review accounts, roles, and access status.</p></div></div>
<?php if ($error): ?><div class="alert alert-warning"><?= e($error) ?></div><?php endif; ?>
<section class="content-card"><form class="toolbar" method="get"><input class="form-control search-input" name="q" placeholder="Search name or email" value="<?= e($search) ?>"><select class="form-select" name="role"><option value="">All roles</option><?php foreach (['user','admin','super_admin'] as $role): ?><option value="<?= e($role) ?>" <?= $roleFilter===$role?'selected':'' ?>><?= e(ucwords(str_replace('_',' ',$role))) ?></option><?php endforeach; ?></select><select class="form-select" name="status"><option value="">All statuses</option><option value="active" <?= $statusFilter==='active'?'selected':'' ?>>Active</option><option value="banned" <?= $statusFilter==='banned'?'selected':'' ?>>Banned</option></select><button class="btn btn-primary">Search</button></form>
<div class="table-responsive"><table class="table align-middle"><thead><tr><th>User</th><th>Role</th><th>Status</th><th>Joined</th><th>Actions</th></tr></thead><tbody><?php foreach ($users as $user): ?><tr><td><strong><?= e($user['name']) ?></strong><br><small class="text-muted"><?= e($user['email']) ?></small></td><td><?php if ($_SESSION['admin_role']==='super_admin'): ?><form class="d-flex gap-2" method="post"><?= csrfField() ?><input type="hidden" name="user_id" value="<?= (int)$user['id'] ?>"><input type="hidden" name="action" value="save_role"><select class="form-select form-select-sm" name="role"><?php foreach (['user','admin','super_admin'] as $role): ?><option value="<?= e($role) ?>" <?= $user['role']===$role?'selected':'' ?>><?= e(ucwords(str_replace('_',' ',$role))) ?></option><?php endforeach; ?></select><button class="btn btn-sm btn-outline-primary">Save</button></form><?php else: ?><span class="status-pill"><?= e(ucwords(str_replace('_',' ',$user['role']))) ?></span><?php endif; ?></td><td><span class="status-pill"><?= e(ucfirst($user['status'])) ?></span></td><td><?= e(date('M j, Y',strtotime($user['created_at']))) ?></td><td><div class="d-flex gap-2"><form method="post"><?= csrfField() ?><input type="hidden" name="user_id" value="<?= (int)$user['id'] ?>"><input type="hidden" name="action" value="toggle_status"><button class="btn btn-sm btn-outline-secondary"><?= $user['status']==='active'?'Ban':'Unban' ?></button></form><form method="post" onsubmit="return confirm('Archive this user account?')"><?= csrfField() ?><input type="hidden" name="user_id" value="<?= (int)$user['id'] ?>"><input type="hidden" name="action" value="archive"><button class="btn btn-sm btn-outline-danger">Archive</button></form></div></td></tr><?php endforeach; ?><?php if (!$users): ?><tr><td colspan="5" class="text-center text-muted">No users found.</td></tr><?php endif; ?></tbody></table></div>
<?php renderPagination($page,$pages); ?></section>
<?php require 'includes/footer.php'; ?>
