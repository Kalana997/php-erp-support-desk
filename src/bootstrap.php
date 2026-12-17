<?php
declare(strict_types=1);

require_once __DIR__ . '/SupportDesk.php';

function database(): PDO
{
    $directory = dirname(__DIR__) . '/var';
    if (!is_dir($directory) && !mkdir($directory, 0770, true) && !is_dir($directory)) {
        throw new RuntimeException('Could not create the data directory.');
    }
    return new PDO('sqlite:' . $directory . '/support.sqlite');
}
