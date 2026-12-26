<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

$pdo = database('without');
$mailer = new Mailer($pdo);

$pdo->exec('INSERT INTO orders (id, total) VALUES (42, 990)');
echo "order 42 saved\n";

// The server dies here.
exit;

$mailer->send(42);
