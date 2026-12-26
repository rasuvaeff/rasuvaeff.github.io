<?php

declare(strict_types=1);

// Shared by both shops of the demo: a database file that outlives the process, and the letters that went out.

use Psr\Clock\ClockInterface;
use Rasuvaeff\Outbox\OutboxMessage;
use Rasuvaeff\Outbox\PublisherInterface;

require __DIR__ . '/vendor/autoload.php';

function databaseFile(string $shop): string
{
    return sys_get_temp_dir() . "/demo-outbox-{$shop}.sqlite";
}

function database(string $shop): PDO
{
    return new PDO('sqlite:' . databaseFile($shop));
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
