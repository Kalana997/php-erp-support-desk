<?php
declare(strict_types=1);

require __DIR__ . '/../src/SupportDesk.php';

function check(bool $condition, string $message): void
{
    if (!$condition) throw new RuntimeException($message);
}

function expect(string $exception, callable $attempt): void
{
    try {
        $attempt();
    } catch (Throwable $error) {
        if ($error instanceof $exception) return;
        throw $error;
    }
    throw new RuntimeException('Expected ' . $exception);
}

$db = new PDO('sqlite::memory:');
$desk = new SupportDesk($db);
$insert = $db->prepare('INSERT INTO users(email,password_hash,role) VALUES(?,?,?)');
foreach (['agent' => 'agent', 'reporter' => 'reporter', 'other' => 'reporter'] as $name => $role) {
    $insert->execute([$name . '@example.test', 'unused-in-service-tests', $role]);
}
$agent = $desk->find('agent@example.test');
$reporter = $desk->find('reporter@example.test');
$other = $desk->find('other@example.test');

$id = $desk->create('Test stock discrepancy', 'Inventory', 'High', 'Reproduce in a synthetic warehouse.', (int) $reporter['id']);
$ticket = $desk->ticket($id, $reporter);
check($ticket['due_at'] - $ticket['created_at'] === 8 * 3600, 'High priority should get an eight-hour target.');
check(count($desk->visible($agent, 'Open')) === 1 && $desk->visible($other) === [], 'Ticket visibility and filtering failed.');
check(count($desk->visible($agent, 'Open', 'Inventory')) === 1, 'Combined filters should include a matching incident.');
check($desk->visible($agent, 'Open', 'Finance') === [], 'Module filters must exclude unrelated incidents.');
check($desk->visible($other, 'Open', 'Inventory') === [], 'Module filters must preserve ownership.');
expect(OutOfBoundsException::class, fn() => $desk->ticket($id, $other));
expect(OutOfBoundsException::class, fn() => $desk->history($id, $other));
expect(DomainException::class, fn() => $desk->update($id, $reporter, 'Investigating', 'Unauthorized change.'));
expect(DomainException::class, fn() => $desk->update($id, $agent, 'Resolved', 'Invalid direct transition.'));
check(count($desk->history($id, $agent)) === 1, 'Failed updates must not append audit records.');
$desk->update($id, $agent, 'Investigating', 'Compared the queue response with the SQL record.');
$desk->update($id, $reporter, '', 'Added the test reproduction date.');
$desk->update($id, $agent, 'Resolved', 'Rechecked the queue and confirmed the expected result.');
check($desk->ticket($id, $reporter)['status'] === 'Resolved', 'Resolution failed.');
check(count($desk->history($id, $agent)) === 4, 'Expected report, investigation, comment and resolution events.');
echo "PASS triage, response target, visibility, audit and workflow rules.\n";
