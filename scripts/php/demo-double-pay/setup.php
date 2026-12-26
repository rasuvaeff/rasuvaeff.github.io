<?php

declare(strict_types=1);

use Rasuvaeff\IdempotencyPdo\IdempotencySchema;

require __DIR__ . '/bootstrap.php';

foreach (['without', 'with'] as $shop) {
    if (is_file(databaseFile($shop))) {
        unlink(databaseFile($shop));
    }
    database($shop)->exec('CREATE TABLE charges (order_id INTEGER NOT NULL, total INTEGER NOT NULL)');
}
IdempotencySchema::create(database('with'));
