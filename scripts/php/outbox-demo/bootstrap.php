<?php

declare(strict_types=1);

// Shared by both shops of the demo: a database file that outlives the process, and the letters that went out.

use Psr\Clock\ClockInterface;
use Rasuvaeff\Outbox\OutboxMessage;
use Rasuvaeff\Outbox\PublisherInterface;
use Rasuvaeff\OutboxPdo\OutboxSchema;

require __DIR__ . '/vendor/autoload.php';

function database(string $shop, bool $fresh = false): PDO
{
    $file = sys_get_temp_dir() . "/outbox-demo-{$shop}.sqlite";
    if ($fresh && is_file($file)) {
        unlink($file);
    }

    $pdo = new PDO("sqlite:{$file}");
    if ($fresh) {
        $pdo->exec('CREATE TABLE orders (id INTEGER PRIMARY KEY, total INTEGER NOT NULL)');
        $pdo->exec('CREATE TABLE letters (order_id INTEGER NOT NULL)');
        if ($shop === 'with') {
            OutboxSchema::create($pdo);
        }
    }

    return $pdo;
}

final readonly class Mailer implements PublisherInterface
{
    public function __construct(private PDO $pdo) {}

    public function send(int $orderId): void
    {
        $this->pdo->prepare('INSERT INTO letters (order_id) VALUES (?)')->execute([$orderId]);
        echo "letter about order {$orderId} sent\n";
    }

    #[Override]
    public function publish(OutboxMessage $message): void
    {
        $this->send((int) $message->getPayload());
    }
}

final readonly class SystemClock implements ClockInterface
{
    #[Override]
    public function now(): DateTimeImmutable
    {
        return new DateTimeImmutable('now', new DateTimeZone('UTC'));
    }
}
