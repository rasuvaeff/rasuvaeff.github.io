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
        // Then one visitor checks whether the partner is back.
        cooldown: Duration::seconds(60),
        isFailure: static fn(Throwable $e): bool => true,
    ),
    // One process here; a real site shares the state through Redis or APCu.
    storage: new InMemoryStorage(),
    clock: $clock,
);

for ($visitor = 1; $visitor <= VISITORS; ++$visitor) {
    try {
        $price = $breaker->call($partner->price(...), static fn(): int => 300);
    } catch (RuntimeException) {
        // The usual price, shown after the wait.
        $price = 300;
    }
    $clock->advanceMs(SECONDS_BETWEEN_VISITORS * 1000);
}

report('with', $partner);
