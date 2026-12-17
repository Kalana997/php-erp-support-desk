<?php
declare(strict_types=1);

require __DIR__ . '/../src/bootstrap.php';
session_start([
    'use_strict_mode' => true, 'cookie_httponly' => true, 'cookie_samesite' => 'Lax',
    'cookie_secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
]);
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
header("Content-Security-Policy: default-src 'self'; frame-ancestors 'none'; form-action 'self'; base-uri 'none'");

$desk = new SupportDesk(database());
$_SESSION['csrf'] ??= bin2hex(random_bytes(32));
$actor = isset($_SESSION['email']) ? $desk->find($_SESSION['email']) : null;
$error = null;
$notice = $_SESSION['notice'] ?? null;
unset($_SESSION['notice']);
$id = filter_input(INPUT_GET, 'ticket', FILTER_VALIDATE_INT) ?: 0;

function h(string|int $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function field(string $key): string
{
    return is_string($_POST[$key] ?? null) ? $_POST[$key] : '';
}

function redirect(string $target = '/'): never
{
    header('Location: ' . $target, true, 303);
    exit;
}

if (($_SERVER['PATH_INFO'] ?? '') === '/api/ticket') {
    header('Content-Type: application/json; charset=utf-8');
    $response = ['error' => 'Sign in to continue.'];
    $code = 401;
    if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
        header('Allow: GET');
        $response = ['error' => 'Method not allowed.'];
        $code = 405;
    } elseif ($actor) {
        try {
            $response = ['ticket' => $desk->ticket($id, $actor), 'timeline' => $desk->history($id, $actor)];
            $code = 200;
        } catch (OutOfBoundsException) {
            $response = ['error' => 'Ticket unavailable.'];
            $code = 404;
        }
    }
    http_response_code($code);
    echo json_encode($response, JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (!hash_equals($_SESSION['csrf'], field('csrf'))) {
            http_response_code(403);
            throw new DomainException('The form expired. Reload and try again.');
        }
        $action = field('action');
        if ($action === 'login') {
            $user = $desk->find(field('email'));
            if (!$user || !password_verify(field('password'), $user['password_hash'])) {
                http_response_code(401);
                throw new DomainException('Email or password is incorrect.');
            }
            session_regenerate_id(true);
            $_SESSION = ['email' => $user['email'], 'csrf' => bin2hex(random_bytes(32))];
            redirect();
        }
        if (!$actor) {
            http_response_code(401);
            throw new DomainException('Sign in to continue.');
        }
        if ($action === 'logout') {
            $_SESSION = [];
            session_destroy();
            redirect();
        }
        if ($action === 'report') {
            $ticket = $desk->create(field('title'), field('module'), field('priority'), field('evidence'), (int) $actor['id']);
            $_SESSION['notice'] = 'Incident reported.';
            redirect('/?ticket=' . $ticket);
        }
        if ($action === 'update') {
            $desk->update($id, $actor, field('status'), field('note'));
            $_SESSION['notice'] = 'Investigation timeline updated.';
            redirect('/?ticket=' . $id);
        }
        throw new DomainException('Unknown action.');
    } catch (OutOfBoundsException $exception) {
        http_response_code(404);
        $error = $exception->getMessage();
    } catch (DomainException $exception) {
        if (http_response_code() === 200) http_response_code(422);
        $error = $exception->getMessage();
    }
}

$status = is_string($_GET['status'] ?? null) ? $_GET['status'] : '';
$statuses = array_keys(SupportDesk::TRANSITIONS);
if (!in_array($status, $statuses, true)) $status = '';
$module = is_string($_GET['module'] ?? null) ? $_GET['module'] : '';
if (!in_array($module, SupportDesk::MODULES, true)) $module = '';
$tickets = $actor ? $desk->visible($actor, $status, $module) : [];
$ticket = null;
$events = [];
if ($actor && $id) {
    try {
        $ticket = $desk->ticket($id, $actor);
        $events = $desk->history($id, $actor);
    } catch (OutOfBoundsException $exception) {
        http_response_code(404);
        $error = $exception->getMessage();
    }
}
$csrf = h($_SESSION['csrf']);
require __DIR__ . '/../src/view.php';
