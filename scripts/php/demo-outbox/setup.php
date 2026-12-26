<?php

declare(strict_types=1);

use Rasuvaeff\OutboxPdo\OutboxSchema;

require __DIR__ . '/bootstrap.php';

foreach (['without', 'with'] as $shop) {
    if (is_file(databaseFile($shop))) {
        unlink(databaseFile($shop));
    }
    $pdo = database($shop);
    $pdo->exec('CREATE TABLE orders (id INTEGER PRIMARY KEY, total INTEGER NOT NULL)');
    $pdo->exec('CREATE TABLE letters (order_id INTEGER NOT NULL)');
}
OutboxSchema::create(database('with'));
