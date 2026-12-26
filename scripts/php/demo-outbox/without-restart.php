<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

$pdo = database('without');

// The order is in the database. That a letter was due is written nowhere.
echo 'orders found: ', $pdo->query('SELECT COUNT(*) FROM orders')->fetchColumn(), "\n";
echo "letters to send: unknown\n";
