<?php
declare(strict_types=1);

require __DIR__ . '/src/bootstrap.php';
$secret = getenv('SUPPORT_DEMO_PASSWORD');
if (!$secret || strlen($secret) < 12) {
    fwrite(STDERR, "Set SUPPORT_DEMO_PASSWORD to at least 12 characters.\n");
    exit(1);
}
$db = database();
$desk = new SupportDesk($db);
$insert = $db->prepare('INSERT INTO users(email,password_hash,role) VALUES(?,?,?) ON CONFLICT(email) DO NOTHING');
foreach (['agent', 'reporter'] as $role) {
    $insert->execute([$role . '@example.test', password_hash($secret, PASSWORD_DEFAULT), $role]);
}
if ((int) $db->query('SELECT COUNT(*) FROM tickets')->fetchColumn() === 0) {
    $actor = (int) $desk->find('reporter@example.test')['id'];
    $desk->create('Inventory totals lag after a stock adjustment', 'Inventory', 'High', 'Synthetic case. Compare inventory totals before and after a stock adjustment.', $actor);
    $desk->create('Purchase approvals missing from the review queue', 'Procurement', 'Normal', 'Synthetic case. Check the approval API response for one of two test departments.', $actor);
    $desk->create('Invoice export groups by the wrong reporting month', 'Finance', 'Normal', 'Synthetic case. Reconcile a month-end CSV against invoice timestamps.', $actor);
}
echo "Demo ready. Sign in as agent@example.test or reporter@example.test.\n";
