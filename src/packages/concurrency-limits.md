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

- `AdaptiveBulkhead` implements the `Bulkhead` interface of `bulkhead`: `BulkheadFullException` when full, at once by default, and it plugs into `Pipeline::bulkhead()` of `resilience` unchanged.
- `withShare(percent:)` gives background calls a part of the limit, so they are rejected first under overload.
- `WaitPolicy` lets a call wait for a slot, never longer than the budget of a [context](/packages/context).
- Three algorithms: `AimdLimit` (default; additive increase, multiplicative decrease), `VegasLimit` (queue estimate against the lowest round trip), `Gradient2Limit` (short against long-term round trip).
- Samples close a window after 10 calls and 1 s; the caller whose sample closes it applies the algorithm and publishes the new limit with a version check, retrying up to three times if another caller won.
- A call accepted by `isDrop`, or one that outlived its lease, is a drop; any other exception records nothing; rejected calls record nothing.
- Three stores keep slots, the open window and the estimate together: `InMemoryAdaptiveStore` per process, `ApcuAdaptiveStore` per host, `RedisAdaptiveStore` per cluster with one Lua script per operation, two round trips per call plus one per closed window.
- Stores fail closed: a busy APCu lock rejects the call, a Redis error is thrown from `call()`.
- `LoadSheddingMiddleware` (PSR-15) answers 503 with `Retry-After` when the bulkhead is full; `LimitObserver` hears every change of the enforced limit.
- `onAccepted` and `onRejected` receive the name, the time waited and the share.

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

Two priorities on one limit: the same name and slots, but the batch may fill only 60% of them.

```php
$batch = $bulkhead->withShare(percent: 60);

$bulkhead->call($charge);  // admitted while live slots < limit
$batch->call($syncReport); // admitted while live slots < 60% of the limit
```

Up to 200 ms of waiting instead of an immediate rejection.

```php
$bulkhead = new AdaptiveBulkhead(
    name: 'payments-api',
    algorithm: new AimdLimit(timeout: Duration::millis(300)),
    store: new ApcuAdaptiveStore(),
    lease: Duration::seconds(30),
    wait: new WaitPolicy(maxWait: Duration::millis(200)),
);
```

Load shedding in front of the application.

```php
$middleware = new LoadSheddingMiddleware($bulkhead, $responseFactory, retryAfterSeconds: 2);
// full -> 503 Service Unavailable, Retry-After: 2
// a handler that returns a 5xx response is a successful call, not a drop
```

A closure picks the bulkhead per request.

```php
$middleware = new LoadSheddingMiddleware(
    static fn(ServerRequestInterface $request): Bulkhead => str_starts_with($request->getUri()->getPath(), '/export') ? $batch : $bulkhead,
    $responseFactory,
);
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

## SEE ALSO

`bulkhead` for a fixed limit, [resilience](/packages/resilience) for the pipeline, and [context](/packages/context) for the request budget.

## BUGS

A share is a ceiling, not a reservation: important calls may take every slot, and then background calls do not get in at all. Background load alone inflates the limit. With AIMD and a downstream of capacity C it settles near `2C / share`, about 3.3C at 60% in simulation, so set `maxLimit` to what the downstream survives.

Waiting has no queue and no order: a freed slot goes to whoever asks first. A waiting call occupies its PHP worker, so keep `maxWait` short under PHP-FPM.

The limit learns only from admitted calls. Keep `minLimit` above the number of slots that long calls hold.
