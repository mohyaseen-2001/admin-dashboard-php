<?php
require 'config.php'; requireAdmin(); require 'includes/activity.php';
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    checkCsrf(); $action = $_POST['action'] ?? '';
    if ($action === 'save') {
        $id = (int) ($_POST['id'] ?? 0); $name = trim($_POST['name'] ?? ''); $description = trim($_POST['description'] ?? '');
        if ($name === '' || strlen($name) > 100) $message = 'Category name is required and must be 100 characters or less.';
        else {
            try {
                if ($id > 0) { $stmt = $pdo->prepare('UPDATE categories SET name=?,description=? WHERE id=?'); $stmt->execute([$name,$description,$id]); logActivity($pdo,'Updated category',$name); }
                else { $stmt = $pdo->prepare('INSERT INTO categories (name,description) VALUES (?,?)'); $stmt->execute([$name,$description]); logActivity($pdo,'Added category',$name); }
                redirect('categories.php?saved=1');
            } catch (PDOException $error) { $message = 'Category name already exists or could not be saved.'; }
        }
    } elseif ($action === 'delete') {
        $id=(int)($_POST['id']??0); $stmt=$pdo->prepare('DELETE FROM categories WHERE id=?'); $stmt->execute([$id]); logActivity($pdo,'Deleted category','Category #' . $id); redirect('categories.php?deleted=1');
    }
}
$edit = null;
if (isset($_GET['edit'])) { $stmt=$pdo->prepare('SELECT * FROM categories WHERE id=?'); $stmt->execute([(int)$_GET['edit']]); $edit=$stmt->fetch(); }
$search=trim($_GET['q']??''); $limit=10; $page=pageValue(); $where=$search!==''?'WHERE name LIKE ? OR description LIKE ?':''; $params=$search!==''?["%$search%","%$search%"]:[];
$count=$pdo->prepare("SELECT COUNT(*) FROM categories $where");$count->execute($params);$total=(int)$count->fetchColumn();$pages=max(1,(int)ceil($total/$limit));$page=min($page,$pages);$offset=($page-1)*$limit;
$stmt=$pdo->prepare("SELECT c.*,COUNT(p.id) AS item_count FROM categories c LEFT JOIN products p ON p.category_id=c.id $where GROUP BY c.id ORDER BY c.name LIMIT $limit OFFSET $offset");$stmt->execute($params);$categories=$stmt->fetchAll();
require 'includes/header.php';
?>
<div class="page-heading"><div><p class="eyebrow">CATALOG</p><h1>Categories</h1><p class="text-muted">Organize marketplace products and services.</p></div></div><?php if ($message): ?><div class="alert alert-warning"><?= e($message) ?></div><?php endif; ?>
<section class="content-card"><div class="card-heading"><div><h2><?= $edit?'Edit category':'Add category' ?></h2><p>Name and short description</p></div></div><form method="post" class="form-grid"><?= csrfField() ?><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?= (int)($edit['id']??0) ?>"><div><label class="form-label" for="name">Name</label><input class="form-control" id="name" name="name" maxlength="100" required value="<?= e($edit['name']??'') ?>"></div><div><label class="form-label" for="description">Description</label><input class="form-control" id="description" name="description" maxlength="500" value="<?= e($edit['description']??'') ?>"></div><div class="full"><button class="btn btn-primary"><?= $edit?'Save changes':'Add category' ?></button><?php if ($edit): ?> <a class="btn btn-light" href="categories.php">Cancel</a><?php endif; ?></div></form></section>
<section class="content-card"><form class="toolbar" method="get"><input class="form-control search-input" name="q" placeholder="Search categories" value="<?= e($search) ?>"><button class="btn btn-primary">Search</button></form><div class="table-responsive"><table class="table align-middle"><thead><tr><th>Name</th><th>Description</th><th>Items</th><th>Actions</th></tr></thead><tbody><?php foreach ($categories as $category): ?><tr><td><strong><?= e($category['name']) ?></strong></td><td><?= e($category['description']) ?></td><td><?= (int)$category['item_count'] ?></td><td><div class="d-flex gap-2"><a class="btn btn-sm btn-outline-primary" href="?edit=<?= (int)$category['id'] ?>">Edit</a><form method="post" onsubmit="return confirm('Delete this category? Items will remain uncategorized.')"><?= csrfField() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$category['id'] ?>"><button class="btn btn-sm btn-outline-danger">Delete</button></form></div></td></tr><?php endforeach; ?><?php if (!$categories): ?><tr><td colspan="4" class="text-center text-muted">No categories found.</td></tr><?php endif; ?></tbody></table></div><?php renderPagination($page,$pages); ?></section>
<?php require 'includes/footer.php'; ?>
