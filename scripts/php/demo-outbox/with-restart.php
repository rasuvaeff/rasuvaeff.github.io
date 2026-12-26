<?php

declare(strict_types=1);

use Rasuvaeff\Outbox\Processor;
use Rasuvaeff\Outbox\RetryPolicy;
use Rasuvaeff\OutboxPdo\PdoOutboxStorage;

require __DIR__ . '/bootstrap.php';

$pdo = database('with');
$storage = new PdoOutboxStorage($pdo);
echo 'letters to send: ', $storage->stats()->pending, "\n";

(new Processor($storage, new Mailer($pdo), new RetryPolicy(), new SystemClock()))->process();
