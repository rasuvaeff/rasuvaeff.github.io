<?php

declare(strict_types=1);

use Nyholm\Psr7\Factory\Psr17Factory;
use Rasuvaeff\Idempotency\HeaderIdempotencyKeyExtractor;
use Rasuvaeff\Idempotency\IdempotencyMiddleware;
use Rasuvaeff\Idempotency\SharedKeyspaceScopeResolver;
use Rasuvaeff\IdempotencyPdo\PdoIdempotencyStorage;

require __DIR__ . '/bootstrap.php';

$pdo = database('with');
$clock = new SystemClock();
$middleware = new IdempotencyMiddleware(
    keyExtractor: new HeaderIdempotencyKeyExtractor(),
    storage: new PdoIdempotencyStorage(pdo: $pdo, clock: $clock),
    responseFactory: new Psr17Factory(),
    clock: $clock,
    // One customer here; a real shop scopes keys by user.
    scopeResolver: new SharedKeyspaceScopeResolver(),
);

$response = $middleware->process(payRequest(), new Till($pdo));

echo 'answer: ', $response->getStatusCode(), ' ', $response->getBody(), "\n";
