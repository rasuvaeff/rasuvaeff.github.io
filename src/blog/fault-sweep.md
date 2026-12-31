---
title: "Fail every call: five defects in packages with a green build"
description: "FaultSweep from property-testing-sim runs a scenario once per call to a dependency and fails that call before or after its effect. Five defects in five packages that had tests, Psalm and mutation testing."
date: 2026-12-31
outline: [2, 3]
figures:
  - ["536", "old review findings"]
  - ["14", "missed by the checks"]
  - ["5", "new defects"]
  - ["1", "scenario per package"]
---

The README of [yii3-settings](/packages/yii3-settings) says that a cache failure is treated as a miss. There was a test for it: the cache throws, the setting is read from the store. The test is green, Psalm is silent, the mutation testing threshold is 99%.

Now the same class, version 1.2.3, with every cache call failing in turn:

```text
14 of 14 fault cases broke the scenario
- the injected cache.get failure was not caught [6, first: cache.get #0 (fail)]
- the injected cache.set failure was not caught [4, first: cache.set #1 (fail)]
- the injected cache.delete failure was not caught [4, first: cache.delete #3 (fail)]
```

An unavailable cache broke every read. Writes were worse: `set()` saved the value to the store and then threw, so the caller believed that nothing had been saved.

The cause is one line, and the test repeated it:

```php fragment
try {
    $this->cache->set(key: $cacheKey, value: $value, ttl: $this->ttl);
} catch (InvalidArgumentException) {
    // Cache write failure is non-critical.
}
```

In PSR-16 `InvalidArgumentException` means a bad key. A dropped Redis connection is a different exception. The test threw exactly what the code catches, so all it proved was that `catch` works.

## Where the idea came from

I wanted to know which check my packages were missing, so I sorted 536 findings from past reviews by one question: what should automation have caught?

| What could have caught it | Findings |
|---|---|
| A check that already existed | 14 |
| A new check, written once | 230 |
| Only a person who understands the intent | 269 |
| Only a live environment or a race | 23 |

The classes were assigned from the text of the reports, so 230 is a potential, not a promise. But one group came up in every set: a dependency failed somewhere the author did not expect. That was the one to try out.

## How it works

The dependency is wrapped in a decorator that routes its calls through `Faults`:

```php fragment
public function delete(string $key): bool
{
    return $this->faults->around('cache.delete', fn(): bool => $this->inner->delete($key));
}
```

Then you need a scenario that checks what the package promises. This is a shortened version of the test now proposed for `yii3-settings`:

```php fragment
$report = (new FaultSweep(depth: 2))->run(static function (Faults $faults): void {
    $inner = new FakeWritableSettingsProvider(values: ['mail.from' => 'old@example.com']);
    $provider = new CachedSettingsProvider(
        inner: $inner,
        cache: new FaultyCache(new MemorySimpleCache(), $faults),
        definitions: ['mail.from' => new SettingDefinition(key: 'mail.from', type: SettingType::String)],
    );

    self::check($provider->get('mail.from') === 'old@example.com', 'the first read is wrong');

    $provider->set('mail.from', 'new@example.com');
    self::check($inner->values() === ['mail.from' => 'new@example.com'], 'the write is lost');
});
```

`FaultSweep` runs the scenario once without faults and records the calls. Then it runs it again for each call, in two variants: the call failed right away, or it worked and the reply was lost. With `depth: 2` it also tries pairs: a call failed, and then so did whatever was meant to handle that.

Nothing here is random: there is no seed, and the list of runs is the same every time. That is the difference from the [simulation](/blog/property-testing-sim) in the same package. There the engine searches for an order of events; here the order is fixed and the place of the failure moves.

## What it found

| Package | What broke | Fixed in |
|---|---|---|
| [yii3-settings](https://github.com/rasuvaeff/yii3-settings/issues/41) | An unavailable cache broke reads, and a write reported an error after it had been saved | 1.2.4 |
| [yii3-feature-flags-db](https://github.com/rasuvaeff/yii3-feature-flags-db/issues/41) | The same in the flag cache | 2.1.1 |
| [idempotency](https://github.com/rasuvaeff/idempotency/issues/5) | The handler answered 422 and the claim on the key could not be released: the client got a storage error instead of the answer | 1.0.1 |
| [link-preview](https://github.com/rasuvaeff/link-preview/issues/23) | The connection was lost while the body was being read: an exception escaped from a method that promises a `Result` | 1.2.1 |
| [circuit-breaker](https://github.com/rasuvaeff/circuit-breaker/issues/49) | The observer failed, then the handler of its errors did: that exception replaced the outcome of the call | [PR #50](https://github.com/rasuvaeff/circuit-breaker/pull/50) |

At first these were one-off scripts, and `FaultSweep` grew out of them. I then ran the finished class against the versions before and after the fixes.

The sweep did not find the second one: after the first I looked for other places with the same `catch`. The last one shows only with `depth: 2`; failing one call at a time does not reveal it.

All five have one thing in common: the code for the failure was there, but the failure arrived as another exception or one line further down.

## Where it does not help

**It fails only what you hand it.** The `link-preview` defect turned up because reading the response body went through `Faults`, not just `sendRequest()`. With `sendRequest()` alone the sweep would have been green and the defect still there.

**The scenario can be wrong.** In [mcp](/packages/mcp) a sweep of 1,760 runs reported violations, and the culprit was my invariant, which was too strict, not the package. I did not trust the zeros at once either: I broke the cache and the call budget on purpose and made sure the sweep went red.

**Take the promises from the documentation.** Read the implementation first, and the scenario easily repeats its assumptions, like that test with `InvalidArgumentException`. For four packages I wrote the checks from the README and the signatures and opened the code after the run.

**It does not see races.** Those need a simulation or a real database.

## Try it

```bash
composer require --dev rasuvaeff/property-testing-sim
```

`FaultSweep` arrived in version 1.1.0. It does not depend on a test framework: it is an ordinary class that throws when something is violated. The easiest place to start is a decorator around your cache: nearly every project promises "if the cache is down, we work without it", and usually checks that with a single exception.

The description is in the [package README](https://github.com/rasuvaeff/property-testing-sim#faultsweep), and an example without dependencies is [`examples/fault_sweep.php`](https://github.com/rasuvaeff/property-testing-sim/blob/v1.1.0/examples/fault_sweep.php).
