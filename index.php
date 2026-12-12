<?php
require 'config.php';
requireAdmin();
$totalUsers = (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
$totalRevenue = (float) $pdo->query("SELECT COALESCE(SUM(amount),0) FROM requests WHERE status = 'Completed'")->fetchColumn();
$activeItems = (int) $pdo->query("SELECT COUNT(*) FROM products WHERE status = 'active'")->fetchColumn();
$pendingRequests = (int) $pdo->query("SELECT COUNT(*) FROM requests WHERE status = 'Pending'")->fetchColumn();
$recent = $pdo->query("SELECT r.id,r.customer_name,r.request_type,r.amount,r.status,r.created_at FROM requests r ORDER BY r.created_at DESC LIMIT 8")->fetchAll();
require 'includes/header.php';
?>
<div class="page-heading"><div><p class="eyebrow">OVERVIEW</p><h1>Dashboard</h1><p class="text-muted">A quick view of your marketplace activity.</p></div></div>
<section class="stats-grid"><article class="stat-card"><span>Total users</span><strong><?= $totalUsers ?></strong><small>Registered accounts</small></article><article class="stat-card"><span>Total revenue</span><strong>$<?= number_format($totalRevenue, 2) ?></strong><small>Completed requests</small></article><article class="stat-card"><span>Active items</span><strong><?= $activeItems ?></strong><small>Products and services</small></article><article class="stat-card"><span>Pending requests</span><strong><?= $pendingRequests ?></strong><small>Need review</small></article></section>
<section class="content-card"><div class="card-heading"><div><h2>Recent activity</h2><p>Latest requests and orders</p></div><a class="btn btn-sm btn-outline-primary" href="requests.php">View all</a></div><div class="table-responsive"><table class="table align-middle"><thead><tr><th>Customer</th><th>Request</th><th>Amount</th><th>Status</th><th>Date</th></tr></thead><tbody><?php foreach ($recent as $row): ?><tr><td><?= e($row['customer_name']) ?></td><td><?= e($row['request_type']) ?></td><td>$<?= number_format((float)$row['amount'],2) ?></td><td><span class="status-pill"><?= e($row['status']) ?></span></td><td><?= e(date('M j, Y', strtotime($row['created_at']))) ?></td></tr><?php endforeach; ?><?php if (!$recent): ?><tr><td colspan="5" class="text-center text-muted py-4">No requests have been added yet.</td></tr><?php endif; ?></tbody></table></div></section>
<?php require 'includes/footer.php'; ?>
