<?php

declare(strict_types=1);

// Shared by both shops: a database file that outlives the request, and a till that charges the card.

use Nyholm\Psr7\Response;
use Nyholm\Psr7\ServerRequest;
use Psr\Clock\ClockInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

require __DIR__ . '/vendor/autoload.php';

function databaseFile(string $shop): string
{
    return sys_get_temp_dir() . "/demo-double-pay-{$shop}.sqlite";
}

function database(string $shop): PDO
{
    return new PDO('sqlite:' . databaseFile($shop));
}

// The key is created once, when the payment form opens. Both clicks send the same one.
function payRequest(): ServerRequestInterface
{
    return new ServerRequest('POST', '/pay', ['Idempotency-Key' => 'form-7f3a'], '{"order":42,"total":990}');
}

final readonly class Till implements RequestHandlerInterface
{
    public function __construct(private PDO $pdo) {}

    #[Override]
    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        $this->pdo->exec('INSERT INTO charges (order_id, total) VALUES (42, 990)');
        echo "card charged: 990\n";

        return new Response(201, ['Content-Type' => 'application/json'], '{"paid":true}');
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
