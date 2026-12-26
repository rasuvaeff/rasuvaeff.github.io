---
title: "Three delivery cores at 1.0: what freezing an API turned up"
description: "Outbox, webhooks and idempotency dropped the Yii3 name, became framework-agnostic cores and reached 1.0.0 on 25 December 2026. An API review before the freeze, contract suites where every check is proven by a planted defect, and what MySQL and MariaDB had been doing to published storages."
date: 2026-12-26
outline: [2, 3]
figures:
  - ["3", "cores at 1.0"]
  - ["18", "releases in a day"]
  - ["128", "scenarios"]
  - ["245", "planted defects"]
---

On 25 December I tagged three libraries as 1.0.0: [outbox](/packages/outbox), [webhooks](/packages/webhooks) and [idempotency](/packages/idempotency). A 1.0 is a promise that signatures stop changing. So before the tags the three public APIs were read once more with one question for every method: would fixing this later cost a major? Fifteen dependent packages followed the same day, 18 releases in all.

Here is the wiring the README of the outbox-to-webhooks bridge recommends:

```php fragment
$processor = new Processor(
    storage: $outboxStorage,
    publisher: $publisher,
    retryPolicy: $policy,
    clock: $clock,
    types: $endpointProvider->configuredTypes(),
);
```

`configuredTypes()` lists the message types that have at least one webhook endpoint, so a processor on a shared outbox claims only its own messages. Until 1.0 an empty `types` meant "every type". The moment the list came out empty, the scope turned into its opposite: the processor claimed the whole outbox, the publisher had no endpoint for those messages, treated them as delivered, and they were gone. Nothing logged it. The README knew: it told you to skip the pass rather than hand the processor an empty list.

In 1.0 `null` means every type and an empty list means none. This post is about the review that produced this change, about the test suites that shipped next to the cores, and about what four real databases had to say.

## The name was wrong

Until 24 December these libraries were `yii3-outbox`, `yii3-webhooks` and `yii3-idempotency`. None of them depended on Yii. The outbox requires `psr/clock` and `psr/log`, webhooks only `psr/clock`, idempotency `psr/clock` and the PSR interfaces for HTTP messages, factories and middleware. The name told everyone outside Yii3 that the package was not for them, and that was false.

The code moved to new packages and the namespace lost its `Yii3` prefix. There are no class aliases, and the new outbox and webhooks declare a `conflict` with the old packages, so the two cannot be installed side by side. `yii3-outbox`, `yii3-webhooks` and `yii3-outbox-webhooks-bridge` are frozen and marked abandoned on Packagist with their replacements. `yii3-idempotency` stays: it is now the Yii3 configuration over the neutral middleware.

A neutral core is not much use while the only SQL storage sits on `yiisoft/db`. So each core got a storage over plain PDO and a suite of checks for anyone who writes their own:

| | outbox | webhooks | idempotency |
|---|---|---|---|
| Core, 1.0.0 | [outbox](/packages/outbox) | [webhooks](/packages/webhooks) | [idempotency](/packages/idempotency) |
| Storage over plain PDO | [outbox-pdo](/packages/outbox-pdo) | [webhooks-pdo](/packages/webhooks-pdo) | [idempotency-pdo](/packages/idempotency-pdo) |
| Other storages | [yii3-outbox-db](/packages/yii3-outbox-db) | [yii3-webhooks-db](/packages/yii3-webhooks-db) | [idempotency-redis](/packages/idempotency-redis), [yii3-idempotency-db](/packages/yii3-idempotency-db) |
| Contract suite | [outbox-testing](/packages/outbox-testing) | [webhooks-testing](/packages/webhooks-testing) | [idempotency-testing](/packages/idempotency-testing) |

The PDO storages run on SQLite, MySQL, MariaDB and PostgreSQL. [outbox-webhooks-bridge](/packages/outbox-webhooks-bridge) connects the first two columns: an outbox message goes out as a signed webhook. And `webhooks` learned the [Standard Webhooks](https://www.standardwebhooks.com) format, checked against the test vector of the specification and against the `standard-webhooks/standard-webhooks` library in both directions, so the receiving side can be written in any language.

## Reading the API before it freezes

One pass per core over public classes and interfaces, signatures, names, defaults and exceptions. The three passes were independent and done by agents; the main findings were re-checked against the code, and I decided every item. The result was 22 findings. Five were wording: a docblock about "pre-2.0 behaviour" in a package at 0.1, a README that named the Yii storage as the only one. Five were deliberately left alone. Twelve changed code, the kind of change that costs a major after 1.0. Four of them are worth telling.

### A signature with no room to grow

A storage decides which messages are ready for another attempt. It was given one threshold:

```php fragment
// before
$storage->claimReady($policy->readyThreshold($now), $policy->getMaxAttempts(), $types, $limit);

// after
$storage->claimReady($now, $policy->readyThresholds($now), $policy->getMaxAttempts(), $types, $limit);
```

One threshold can express one fixed delay. A delay that grows with the attempt count would have needed another signature: a major of the core and of every storage, mine and other people's. The storage now gets a map from attempt count to threshold. The shipped `RetryPolicy` still has a single delay and returns a map with one entry, so nothing changes for a `Processor` today. The room is there for the day it does.

The second argument that appeared, `$now`, closes a quieter gap. A storage used to stamp a claim with a clock of its own, while the thresholds came from the caller's. Now both are measured by one clock, and the in-memory storage takes no clock at all.

### Every exception was a business outcome

The idempotency middleware can cache a failure. If a payment is declined, a retry with the same key should get the same answer instead of running the handler again. For that you pass a renderer. With a renderer configured, the default classifier called every `\Exception` a domain failure. A lost database connection was rendered, stored and replayed until the record expired: the client retried with the same key, which is what the key is for, and got the outage back.

In 1.0 a failure is a domain failure only when its class is declared. The middleware gets the renderer and the list of classes that may be cached:

```php
use Rasuvaeff\Idempotency\DefaultFailureClassifier;
use Rasuvaeff\Idempotency\FailureKind;
use Rasuvaeff\Idempotency\IdempotencyMiddleware;

$middleware = new IdempotencyMiddleware(
    keyExtractor: new HeaderIdempotencyKeyExtractor(),
    storage: $storage,
    responseFactory: $responseFactory,
    clock: $clock,
    scopeResolver: new RequestAttributeScopeResolver(attribute: 'user'),
    domainFailureRenderer: $renderer,
    failureClassifier: new DefaultFailureClassifier([
        PaymentDeclined::class => FailureKind::Domain,
        InsufficientFunds::class => FailureKind::Domain,
    ]),
);
```

This is the one change that alters behaviour without an error. Until the classes are declared nothing is cached and a retry runs the handler again. The upgrade guide puts it first for that reason.

### A missing field was an exception

For queue handlers the key lives in the payload, and the extractor requires it by default. A request without the field was thrown out of the middleware as `MissingKeyException`, while the README promised the opposite. A client could produce an unhandled exception by leaving a field out. It is answered 400 now, with the same JSON body the other errors of the middleware have.

### An id that could never be verified

A webhook event id leaves in an HTTP header, is part of the signed message and is the receiver's replay nonce. It was not validated at all. A line break in it ended the header. A space at either end was signed by the sender and trimmed in transit, so the delivery never verified, and the sender saw no error. `WebhookEvent` now takes 1 to 255 printable ASCII characters with no space at either end. Hex ids, UUIDs, ULIDs and ids like `order.created:42` are unaffected.

### The rest, briefly

| Change | Why it could not wait |
|---|---|
| `save()`, `markDelivered()` and `markFailed()` of the delivery storage return `bool` | They always dropped a write whose lease had been taken over, and told nobody. A worker can now see that the webhook may be delivered twice |
| `saveBatch()` refuses a repeated id with `DuplicateMessageException` | The contract said a batch never replaces. The in-memory storage replaced silently, so a test that was green on it failed on a database |
| `RequestAttributeScopeResolver` has no default attribute | With a wrong name every caller became anonymous, and all of them shared one keyspace |

## Checks that must be able to fail

A contract suite is a list of named scenarios. Each takes a factory of an empty storage and throws when the storage answers differently from what the core relies on. No test framework is required; you feed the scenarios to a data provider:

```php
use Psr\Clock\ClockInterface;
use Rasuvaeff\OutboxTesting\ManageableStorageScenario;
use Rasuvaeff\OutboxTesting\StorageContract;
use Rasuvaeff\OutboxTesting\StorageScenario;
use Testo\Assert\ExpectNoAssertions;
use Testo\Data\DataProvider;
use Testo\Test;

#[Test]
final class MyStorageContractTest
{
    #[ExpectNoAssertions]
    #[DataProvider('scenarios')]
    public function meetsTheContract(StorageScenario|ManageableStorageScenario $scenario): void
    {
        $scenario->run(fn (ClockInterface $clock): MyStorage => new MyStorage($this->emptyDatabase(), $clock));
    }

    public static function scenarios(): iterable
    {
        foreach ([...StorageContract::scenarios(), ...StorageContract::manageableScenarios()] as $name => $scenario) {
            yield $name => [$scenario];
        }
    }
}
```

The weak point of such a suite is a check that cannot fail. It looks like coverage, passes on every storage, and protects nothing. So the three packages share one rule: **every check needs a defect that trips it first.**

Each package carries a second storage in its tests that follows the contract unless a defect is switched on: 92 defects in `outbox-testing`, 96 in `webhooks-testing`, 57 in `idempotency-testing`. In `outbox-testing` it is written independently of the core's `InMemoryStorage` on purpose, as a second opinion on what the contract means. A test runs every scenario against every defect and asserts two things: no defect goes unnoticed, and no scenario is left that nothing trips. The whole matrix is pinned in `tests/fixtures/defect-reports.json`: every defect, the scenarios it trips and the report of each. Four of the 92 entries of `outbox-testing`, one scenario from each:

| Defect | A scenario it trips | What the scenario reports |
|---|---|---|
| `SaveTruncatesPayload` | a payload larger than 64 KiB is kept whole | `getById() after save() of a large payload, payload: expected a string of 96000 bytes, got a string of 65535 bytes` |
| `ClaimStampedByOwnClock` | findStaleClaims lists claims older than the threshold | `findStaleClaims() after both claims: expected ["m-late","m-early"], got []` |
| `ClaimTypesIgnoreCase` | the type filter tells apart types that differ only in case | `claimReady() filtered by "order.paid" with an "Order.Paid" message pending: expected ["m-lower"], got ["m-upper","m-lower"]` |
| `ClaimTakesTheFirstThreshold` | claimReady takes the threshold of a message from its attempt count | `claimReady() when only the threshold for one attempt has passed: expected ["m-after-1"], got ["m-after-1","m-after-2","m-after-4"]` |

When a scenario or a defect changes, the file is regenerated and the diff is read. A scenario that stopped noticing a defect shows up there and nowhere else.

| Suite | Scenarios | Defects |
|---|---|---|
| [outbox-testing](/packages/outbox-testing) 0.3.0 | 43 | 92 |
| [webhooks-testing](/packages/webhooks-testing) 0.2.0 | 48 | 96 |
| [idempotency-testing](/packages/idempotency-testing) 0.3.0 | 37 | 57 |

Two details came straight from the review. The clock a scenario hands to the factory is wrong on purpose, weeks ahead: a storage that still stamps claims with its own clock fails the stale-claim scenarios. That is `ClaimStampedByOwnClock` above. And the scenarios feed `claimReady()` a map with several entries, out of key order. A storage that reads only one entry would pass everything a `Processor` does to it today and break the day a growing delay is added: `ClaimTakesTheFirstThreshold`.

What the suites do not check is two processes claiming at once. That stays with each storage's own integration tests.

## What the databases said

Every database storage runs its suite on four servers: SQLite, MySQL, MariaDB and PostgreSQL. Two defects had been sitting in published packages; two were caught on the way out.

**Ids that differ only in case were one id.** On MySQL and MariaDB a `VARCHAR` compares by the collation of the server, and the default one ignores case and accents. In the outbox, a second `save()` under `mail:7` silently overwrote the message `Mail:7`; a claim for the type `order.created` handed out `Order.Created` as well; `deleteByAggregate(['user:1'])` deleted the messages of `User:1`. In the idempotency storage a request under `order-1` was answered with the response stored under `Order-1`. Only values chosen by the application were exposed: the ids the outbox generates are lower-case hex. PostgreSQL and SQLite always compared bytes. The fix is a migration to `VARBINARY` in [yii3-outbox-db](/packages/yii3-outbox-db) 3.1.0, [yii3-webhooks-db](/packages/yii3-webhooks-db) 5.1.0 and [yii3-idempotency-db](/packages/yii3-idempotency-db) 4.1.0. A binary collation would not do: none has the same name on both servers. The suites got scenarios for exact comparison, and a storage on such a table now fails them.

**Values over 64 KB.** A `TEXT` column on MySQL and MariaDB holds 65,535 bytes. The issue about the outbox payload had been open since 24 September, and it assumed strict mode would turn the overflow into an error. On MySQL it does. On MariaDB the payload was cut silently, strict mode included: the storage kept the length modulo 65,536. In [yii3-settings-db](/packages/yii3-settings-db) a value of 70,000 bytes was stored as 4,464. In the idempotency storage a response over the limit was sent to the client but not stored, so a retry after the claim TTL ran the handler again. The columns are `LONGTEXT` since 23 December (yii3-outbox-db 2.7.0, yii3-idempotency-db 3.2.0, yii3-settings-db 2.3.0), and `SaveTruncatesPayload` above is the same failure, kept as a defect the suite has to catch.

**Changed rows are not matched rows.** With `bool` coming back from `save()`, a storage reports whether the write landed by counting rows. A worker saves a delivery it holds and nothing in the row differs: MySQL and MariaDB answer zero, because they count changed rows, not matched ones. That zero would have read as "your lease was taken over". The new scenario failed on MySQL and MariaDB and passed on PostgreSQL and SQLite; both storages now look the lease up when the count is zero. This one never shipped.

**One bad id would have stopped every batch.** The fourth is a consequence of the review itself. `webhooks` 1.0 validates the event id; the outbox takes any non-empty one; the bridge turns the second into the first. Without a change, one outbox message with an unusable id would have thrown inside the batch and aborted it on every pass until the message ran out of attempts. In [outbox-webhooks-bridge](/packages/outbox-webhooks-bridge) 0.3.0 such a message fails at once and the rest of the batch is delivered.

## What went wrong on the way

**A minor that was not one.** My plan for the wave gave the Yii storages minor versions: their own API does not change, only the constraint on the core. That is wrong for a storage. It implements the core's interface in public, so `claimReady()` changed with it. [yii3-outbox-db](/packages/yii3-outbox-db) was prepared as 3.2.0, the backward-compatibility check refused it, and it shipped as 4.0.0. [yii3-webhooks-db](/packages/yii3-webhooks-db) became 6.0.0 instead of 5.2.0 for the same reason. The check exists for exactly this.

**A README that promised what the code never did.** The documentation of `yii3-idempotency` said that binding a `DomainFailureRenderer` in the container was enough to cache domain failures. It never did anything. The 3.1.0 release says so and shows the binding that works.

**A minor that carries behaviour.** `yii3-idempotency` 3.1.0 changes none of its own API, but it brings the middleware of the 1.0 core, and three of its answers changed. I kept it a minor and put the changes at the top of its upgrade guide. It is a judgement call.

**A threshold that fails by chance.** A property test in the demo shop required one branch in at least 20% of 200 runs. The branch is one transition of four, about 25%, and it dips under 20% once in some twenty runs of the suite. On the day of the release it failed twice: locally at 19.5% and on `master` at 19.0%, where a rerun passed. The gate is there to prove the branch is reached, not to pin its share. It is 10% now.

## Where it runs

[outbox-webhooks-examples](https://github.com/rasuvaeff/outbox-webhooks-examples) is the same small application three times: in plain PHP with PDO, in Symfony with Doctrine DBAL, and in Laravel. It places an order, records an event in the same transaction, and a worker delivers it to a partner as a signed webhook while the partner answers 503 to its first two requests:

```text
3. The worker while the partner is down
    published: 0, failed: 2
  ok   both messages are still pending, both attempts are on record

4. The worker again, before the retry delay has passed
    published: 0, failed: 0

5. The worker after the delay, the partner is back
    published: 2, failed: 0
  ok   the outbox is drained
```

CI runs all three on PHP 8.3 and 8.5. The repository has no lock files and is built once a week as well, so a release of any package that breaks an example shows up there.

[ecosystem-sandbox](https://github.com/rasuvaeff/ecosystem-sandbox), the demo shop on Yii3, moved ten packages to the new versions by changing `composer.json` and `composer.lock` only. The application behind [CSKA.IN](/blog/cska-in) went to production on the 1.0 stack the same day.

## Try it

```bash
composer require rasuvaeff/outbox rasuvaeff/outbox-pdo
composer require rasuvaeff/webhooks rasuvaeff/webhooks-pdo
composer require rasuvaeff/idempotency rasuvaeff/idempotency-pdo
```

Coming from the `yii3-*` packages, each core has an `UPGRADE.md`: the namespace, the contract changes, and no data migration. Writing your own storage, start with the contract suite, not with the interface.

Only the cores are 1.0. The PDO storages and the suites are a few days old, and the bridge has just changed its interface; they stay on 0.x until their APIs settle.
