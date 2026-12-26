<?php

declare(strict_types=1);

use Rasuvaeff\Outbox\Outbox;
use Rasuvaeff\OutboxPdo\PdoOutboxStorage;

require __DIR__ . '/bootstrap.php';

$pdo = database('with', fresh: true);
$outbox = new Outbox(new PdoOutboxStorage(pdo: $pdo, requireTransaction: true), new SystemClock());

$pdo->beginTransaction();
$pdo->exec('INSERT INTO orders (id, total) VALUES (42, 990)');
$outbox->record(type: 'order.placed', payload: '42', aggregateId: 'order-42');
$pdo->commit();
echo "order 42 saved, letter recorded with it\n";

exit; // the server dies here
