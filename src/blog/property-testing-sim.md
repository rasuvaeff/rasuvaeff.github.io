---
title: "Simulation testing in PHP: four bugs a day, none of them in a unit test"
description: "property-testing-sim brings the idea of TigerBeetle's VOPR to a PHP test suite: virtual time, one-shot faults and workers that overrun their leases, all driven by one seed. Four pilots, four real defects, each shrunk to a handful of steps."
date: 2026-12-05
outline: [2, 3]
figures:
  - ["4", "pilots"]
  - ["4", "real bugs"]
  - ["3–9", "steps after shrink"]
  - ["10", "types in the package"]
---

My outbox had good tests: unit tests for the processor and a stateful property test that drove it through random sequences of `save`, `claim` and `publish`. Then I added one thing to that property test: a storage write that fails once, the way a deadlock or a dropped connection fails once and then goes away. The run on seed 4 printed this:

```text
Property falsified after 33 successful run(s); seed=4
  Original: sequence=[releaseStale(), saveFails(), markFailedReplyLost(), saveFails()… (307 chars)
  Shrunk:   sequence=[saveFails(), record(), markPublishedFails(), work(worker: 0)] (7 shrink step(s), 50 trial(s))
  Failure:  m0 stays Processing after a one-shot fault (attempts 0); faults fired: markPublished, save; trace: w0 threw: Injected markPublished failure (fail)
```

Four steps. Record a message, let the worker publish it, fail the write that marks it published — once. The message stays `Processing` forever: no worker will claim it again, and nobody is told. That is [yii3-outbox#49](https://github.com/rasuvaeff/yii3-outbox/issues/49), fixed in 1.8.3. The output above is a real run of the 1.8.3 simulation against the 1.8.2 processor; on 1.8.3 the same seed is green.

The helpers that made this a few hundred lines of test code instead of a framework are now a package: [property-testing-sim](/packages/property-testing-sim).

## The idea: VOPR, scaled down

[TigerBeetle](https://tigerbeetle.com) tests its database with VOPR, a simulator that runs the whole cluster in one process: virtual time, a fake disk that corrupts sectors, a fake network that drops and reorders packets. Everything comes from one seed, so a failure that needed a year of real traffic replays in seconds.

A PHP test suite cannot run a cluster. But most of my packages do not need one. They are things like an outbox, a webhook queue, an idempotency store — code whose correctness depends on what happens *between* calls: a write that went through but whose reply was lost, a worker that was slow past its lease, a worker that died holding work. That is what a simulation adds to a model-based property test:

| Production incident | In the simulation |
|---|---|
| A deadlock, a dropped connection | `Faults::arm('save')` — the next `save()` throws, later ones succeed |
| The write succeeded, the reply was lost | `FaultMode::FailAfterWrite` — the call runs, then throws |
| A worker slower than its lease | `SimClock::advance()` between its claim and its outcome |
| A worker that crashed | the machine forgets its in-flight work |
| Did the customer get charged twice? | `EffectLedger` counts effects per id, independent of what storage says |

Every one of these is a `#[Rule]` in a rule machine from [property-testing-core](/packages/property-testing-core). The engine picks the order from the seed, checks every `#[Invariant]` after every step and, when one breaks, shrinks the sequence like any other input.

## What a simulation looks like

The machine owns the system under test, wrapped in decorators that route calls through `Faults`:

```php fragment
final class FaultyStorage implements StorageInterface
{
    public function __construct(
        private StorageInterface $inner,
        private Faults $faults,
    ) {}

    public function markPublished(string $id): void
    {
        $this->faults->around('markPublished', fn() => $this->inner->markPublished($id));
    }
}
```

Each kind of fault is its own one-line rule, and the guarantee is an invariant:

```php fragment
#[Rule]
public function markPublishedFails(): void
{
    $this->faults->arm('markPublished');
}

#[Invariant]
public function nothingIsLeftProcessing(): void
{
    foreach ($this->storage->processing() as $message) {
        throw new SimulationViolation($message->id . ' stays Processing', $this->trace);
    }
}
```

Here `work()` is one atomic step, so nothing is `Processing` between steps. When claim and outcome are separate rules, as in the webhooks pilot below, the invariant has to skip what a live worker holds — `LeaseLedger` is that list.

The test is one line plus a generator:

```php fragment
#[Property(runs: 300)]
public function theOutboxSurvivesOneShotFaults(RuleSequence $sequence): void
{
    $sequence->run(factory: static fn(): OutboxMachine => new OutboxMachine());
}
```

One-line rules are not a style choice. A rule with a parameter shrinks to "a fault happened", a rule per fault kind shrinks to *which* fault happened — `markPublishedFails()` reads as a sentence in the counterexample.

## Four pilots, four bugs

I ran the simulation against four of my packages on one day, 2026-12-03. Each had a stateful property test already; each pilot found something that test could not reach.

| Package | What broke | Shrunk to |
|---|---|---|
| [yii3-outbox](/packages/yii3-outbox) | A one-shot failure of the write that records a message's outcome leaves it `Processing` for good | 4 steps |
| [yii3-webhooks](https://github.com/rasuvaeff/yii3-webhooks) | One defect, missing lease fencing, with two effects: under a lease overrun a stale worker frees another worker's fresh lease, and a stale copy rolls the attempt count back | 8–9 steps |
| [payments](https://github.com/rasuvaeff/payments) | A provider retry that arrives while the first delivery is still in flight is acknowledged with 204, and the event is lost | 4–5 steps |
| [yii3-idempotency](/packages/yii3-idempotency) | `store()` fails after a successful handler, the claim is released, the client's retry runs the handler again: a double charge | 3 steps |

All four are closed. The simulations stayed in each package as regression tests in strict mode.

### What it took to find them

- **Splitting "a worker does its job" into claim and outcome.** The old webhooks property modelled a delivery as one step. Both webhooks bugs need another worker to act *between* the claim and the outcome — the interleaving is the bug.
- **Long sequences.** The attempt-count rollback took 5068 runs at length 40 and 169 at length 80.
- **Running inside the assumption first.** The webhooks README says a lease must outlive the slowest attempt. Under that assumption 20,000 sequences of up to 80 steps were clean. Only after a rule let a worker overrun did the simulation find both bugs — and they matter, because "the slowest attempt" is a promise the operator makes, not the code.
- **A model of the other side.** The payments bug is invisible from the storage. It needed a model of the provider, which retries until it gets a 2xx and stops forever after one.

The package came out of the overlap. After the first two pilots, the parts both needed — virtual time, an effect counter, a trace in the violation message, a drain at the end — moved to `property-testing-sim`; the outbox pilot shrank from 584 to 515 lines, and both pilots still reproduced their findings.

## Liveness: the drain

An invariant checked after every step catches "something is wrong now". It cannot catch "this never finishes": after an arbitrary prefix a message may be legitimately waiting for its backoff. So a simulation ends with a drain — faults off, time moving past every backoff, the worker running until the system settles:

```php fragment
$faults->disarm();
(new Drain(maxRounds: 12))->run(
    settled: fn(): bool => $storage->pending() === [],
    step: function (int $round) use ($clock, $worker): void {
        $clock->advance(61);
        $worker->process();
    },
    trace: $trace,
);
```

If it never settles, `Drain` throws a `SimulationViolation` with the whole trace. The idempotency double charge was found exactly there: three steps, then the client's retry in the drain.

## What it cannot do

PHP runs one thing at a time. Steps interleave only at the boundaries your rules split, so database races — snapshot isolation errors, lock waits — stay the job of integration tests against a real database. Code that reads `microtime()` directly cannot be simulated until the clock is injected. And the package ships no reflection proxy: decorators are written per interface, so Psalm keeps checking them.

The rules for a sound simulation are short: every choice comes from the seed, decide what counts as a finding *before* the first run (at-least-once duplicates are not a bug if the contract promises at-least-once), and run inside the assumption before running around it.

## Try it

```bash
composer require --dev rasuvaeff/property-testing-sim
```

Two examples run without a server; this is the real output of `examples/lease_preemption.php`:

```text
w1 takes job-1 at 300s: w0's lease had expired, no preemption
w2 takes job-1 at 310s: preempted w1 with 290s of its lease left
advanceBefore(1000) moved 289s: every held lease is still valid at 599s
```

The [package page](/packages/property-testing-sim) has the API. Two days after its release, the same approach went into the private application behind [cska.in](/blog/cska-in) and found one more: a background job without a key in its payload was treated as retryable and retried for a day.
