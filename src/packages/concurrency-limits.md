---
title: concurrency-limits
package: concurrency-limits
section: 3
layout: man
description: "A bulkhead whose limit follows latency and overload: AIMD, Vegas and Gradient2 from Netflix concurrency-limits."
---

## NAME

concurrency-limits — an adaptive concurrency limit that follows latency and overload

## SYNOPSIS

<ManInstall />

```php
$bulkhead = new AdaptiveBulkhead(
    name: 'payments-api',
    algorithm: new AimdLimit(timeout: Duration::millis(300)),
    store: new ApcuAdaptiveStore(), // one limit per host, shared by every FPM worker
    lease: Duration::seconds(30),
    isDrop: static fn(\Throwable $e): bool => $e instanceof TimeoutException,
);

$result = $bulkhead->call(static fn() => $client->charge($order));
```

## DESCRIPTION

A port of Netflix concurrency-limits. A fixed `maxConcurrent` is either too low for a healthy downstream or too high for a degraded one; here the limit is learned from round trips and drops. Packagist had no equivalent when it was published.

- `AdaptiveBulkhead` implements the `Bulkhead` interface from `bulkhead`: fast-fail admission, `BulkheadFullException` when full, and it plugs into `resilience` `Pipeline::bulkhead()` unchanged.
- Three algorithms: `AimdLimit` (default; additive increase, multiplicative decrease), `VegasLimit` (queue estimate against the lowest round trip), `Gradient2Limit` (short against long-term round trip).
- Samples close a window after 10 calls and 1 s; the caller whose sample closes it applies the algorithm and publishes the new limit with a version check, retrying up to three times if another caller won.
- A call accepted by `isDrop`, or one that outlived its lease, is a drop; any other exception records nothing; rejected calls record nothing.
- Three stores keep slots, the open window and the estimate together: `InMemoryAdaptiveStore` per process, `ApcuAdaptiveStore` per host, `RedisAdaptiveStore` per cluster with one Lua script per operation, two round trips per call plus one per closed window.
- Stores fail closed: a busy APCu lock rejects the call, a Redis error is thrown from `call()`.
- `LoadSheddingMiddleware` (PSR-15) answers 503 with `Retry-After` when the bulkhead is full; `LimitObserver` hears every change of the enforced limit.

## EXAMPLES

One limit for every host behind a Redis, with a log line on each change.

```php
$bulkhead = new AdaptiveBulkhead(
    name: 'search',
    algorithm: new VegasLimit(),
    store: new RedisAdaptiveStore(new PhpRedisScriptRunner($redis)), // or PredisScriptRunner
    lease: Duration::seconds(10),
    observer: new class($logger) implements LimitObserver {
        public function __construct(private LoggerInterface $logger) {}

        public function limitChanged(string $name, int $previous, int $current): void
        {
            $this->logger->info("{$name}: limit {$previous} -> {$current}");
        }
    },
);
```

Load shedding in front of the application.

```php
$middleware = new LoadSheddingMiddleware($bulkhead, $responseFactory, retryAfterSeconds: 2);
// full -> 503 Service Unavailable, Retry-After: 2
// a handler that returns a 5xx response is a successful call, not a drop
```

How the three algorithms settle on a simulated downstream with 40 workers, 10 ms of service time and a 50 ms timeout (`examples/overload.php`).

```text
phase, 100 windows      AIMD   Vegas   Gradient2
40 workers              120      44          71
outage: 10 workers       51      16          27
back to 40 workers      151      45         101
```

## RUNNABLE EXAMPLES

<RunExamples pkg="concurrency-limits" />
