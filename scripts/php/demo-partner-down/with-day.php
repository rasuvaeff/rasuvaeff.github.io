<?php

declare(strict_types=1);

use Rasuvaeff\CircuitBreaker\BreakerConfig;
use Rasuvaeff\CircuitBreaker\CircuitBreaker;
use Rasuvaeff\CircuitBreaker\Clock\FakeClock;
use Rasuvaeff\CircuitBreaker\InMemoryStorage;
use Rasuvaeff\Duration\Duration;

require __DIR__ . '/bootstrap.php';

$partner = new DeliveryPartner();
$clock = new FakeClock(new DateTimeImmutable('2026-01-01 12:00:00'));
$breaker = new CircuitBreaker(
    config: BreakerConfig::forRemoteApi(
        name: 'delivery',
        failures: 3,
        window: 5,
        within: Duration::seconds(60),
        cooldown: Duration::seconds(60), // then one visitor checks whether the partner is back
        isFailure: static fn(Throwable $e): bool => true,
    ),
    storage: new InMemoryStorage(), // one process here; a real site shares the state through Redis or APCu
    clock: $clock,
);

for ($visitor = 1; $visitor <= VISITORS; ++$visitor) {
    try {
        $price = $breaker->call($partner->price(...), static fn(): int => 300);
    } catch (RuntimeException) {
        $price = 300; // the usual price, shown after the wait
    }
    $clock->advanceMs(SECONDS_BETWEEN_VISITORS * 1000);
}

report('with', $partner);
