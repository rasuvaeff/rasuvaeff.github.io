<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

$pdo = database('without', fresh: true);
$mailer = new Mailer($pdo);

$pdo->exec('INSERT INTO orders (id, total) VALUES (42, 990)');
echo "order 42 saved\n";

exit; // the server dies here

$mailer->send(42);
