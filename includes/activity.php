<?php
function logActivity(PDO $pdo, string $action, string $details = ''): void
{
    $statement = $pdo->prepare('INSERT INTO activity_logs (admin_id, action, details) VALUES (?, ?, ?)');
    $statement->execute([$_SESSION['admin_id'] ?? null, $action, $details]);
}
