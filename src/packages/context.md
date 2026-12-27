---
title: context
package: context
section: 3
layout: man
description: "Deadlines, cancellation and request-scoped values for PHP."
---

## NAME

context — deadlines, cancellation and request-scoped values for PHP

## SYNOPSIS

<ManInstall />

```php
$root = Context::background();                               // never terminates by itself

[$request, $requestController] = $root->withTimeout(3.0);    // seconds
[$step, $stepController] = $request->withCancel();           // cancellable branch

$traced = $request->withValue(RequestId::class, new RequestId('r-42'));
$traced->value(RequestId::class)?->value;                    // 'r-42' (nearest ancestor wins)

[$work] = $request->withReserve(0.2);                        // the parent deadline minus 200 ms
```

## DESCRIPTION

Go's `context.Context` for PHP, with no dependencies. One budget follows a request through every layer.

Without a shared budget each layer has its own notion of time, so code can start a step after the request's budget is gone. Callers check one immutable deadline instead.

- `withTimeout`, `withDeadline`, `withCancel`, `withReserve` derive child contexts.
- A child deadline is never later than its parent's.
- `assertActive()` throws `ContextCancelledException` or `ContextExpiredException`.
- `budgetMs()` is the transport timeout for a lower layer: at least 1 ms, throws once the context is terminated. `remainingMs()` is the raw remainder.
- `onTerminate()` listeners; `requestCancel()` is safe in signal handlers.
- `iterate()` and `sleep()` respect the deadline.
- `WireCodec` carries the budget and allow-listed values across processes, with no `unserialize()`.
- `FakeTimeSource` and `SteppingTimeSource` for deterministic tests.

## EXAMPLES

A queue worker uses the job's TTR as a deadline and acknowledges only when every step finished in time.

```php
[$jobContext, $jobController] = Context::background()->withTimeout($ttrSeconds);
try {
    foreach ($steps as $step) {
        $jobContext->assertActive();
        $step($jobContext);
    }
    $queue->ack($message);
} catch (ContextExpiredException) {
    $queue->nack($message); // let the queue decide retry/dead-letter
} finally {
    $jobController->cancel();
}
```

WireCodec carries the remaining budget and typed values across a process boundary, treating input as untrusted.

```php
$codec = new WireCodec(['tenant' => TenantId::class]);

$message->attributes = $codec->encode($context);    // ['budget_ms' => 790, 'values' => ['tenant' => 'acme']]

[$context, $controller] = $codec->decode($message->attributes, Context::background(), maxBudgetMs: 30_000);
```

A fake clock makes deadline tests deterministic: advance time and the context expires.

```php
$clock = new FakeTimeSource();               // also the Sleeper: sleep() advances it
[$context] = Context::background($clock)->withTimeout(1.0);
$clock->advanceMs(2_000);
$context->isExpired();                        // true
```

## RUNNABLE EXAMPLES

<RunExamples pkg="context" />

## SEE ALSO

| Package | Layer |
|---|---|
| [context-http](https://github.com/rasuvaeff/context-http)(3) | PSR-15 / PSR-18 and Guzzle |
| [context-db](https://github.com/rasuvaeff/context-db)(3) | Statement timeouts on MySQL, MariaDB, PostgreSQL |
| [context-cli](https://github.com/rasuvaeff/context-cli)(3) | Graceful shutdown on OS signals |
| [context-process](https://github.com/rasuvaeff/context-process)(3) | Subprocesses stopped at the deadline |
| [clickhouse-toolkit](https://github.com/rasuvaeff/clickhouse-toolkit)(3) | `max_execution_time` |

[resilience](/packages/resilience) takes an optional context budget and composes `retry`, `circuit-breaker` and `bulkhead` in the order that does not amplify overload: bulkhead innermost, breaker around it, retry outside.

## BUGS

The context stops work, it does not interrupt it. Cancellation is cooperative and deadlines are lazy (no background timer), so check before every step. `context-db` gives a query the remaining budget as a server-side timeout; a query already running is not stopped by a later cancellation. A blocking Redis call cannot be interrupted at all.

Since 1.0 the whole family follows SemVer; the 1.0 releases changed no API.
