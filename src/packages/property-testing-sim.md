---
title: property-testing-sim
package: property-testing-sim
section: 3
layout: man
description: "Deterministic simulation in property tests: virtual time, one-shot faults, leases held in flight, a trace in every counterexample."
---

## NAME

property-testing-sim — deterministic simulation helpers for model-based property tests

## SYNOPSIS

<ManInstall />

```php
final class OutboxMachine
{
    // SimClock, Faults, Trace and a decorator around the storage, built in the constructor

    #[Rule]
    public function work(): void
    {
        try {
            $this->worker->process();
        } catch (\Throwable $e) {
            $this->trace->add('worker threw: ' . $e->getMessage());
        }
    }

    #[Rule]
    public function saveFails(): void
    {
        $this->faults->arm('save'); // the next save() fails once
    }

    #[Invariant]
    public function nothingIsLeftProcessing(): void
    {
        foreach ($this->storage->processing() as $message) {
            throw new SimulationViolation($message->id . ' stays Processing', $this->trace);
        }
    }
}
```

## DESCRIPTION

The idea of TigerBeetle's VOPR, scaled down to a PHP test suite. A `Gen::rules()` machine from `property-testing-core` drives the system; this package adds what an incident is made of — a write that fails once, a worker slow past its lease, a worker that dies holding work — and everything comes from the property's seed, so a failure replays and shrinks.

- `SimClock` — a PSR-20 clock that moves only when a rule moves it; `advanceBefore()` keeps a run inside an assumption such as "a lease outlives the slowest attempt".
- `Faults` — one-shot fault injection for a per-interface decorator: `FaultMode::Fail` throws before the call, `FailAfterWrite` runs it and throws after (the write committed, the reply was lost).
- `LeaseLedger` — what each worker believes it holds, oldest first; `grant()` returns the lease of another holder that was still valid, a preemption.
- `EffectLedger` counts what reached the outside world; `Trace` and `SimulationViolation` put the steps into the failure message; `Drain` checks liveness once faults stop.
- The machine, its rules and the decorators stay in the consumer's tests; the package needs only `psr/clock` and ships no reflection proxy.

## EXAMPLES

Two pilots found real defects before the package existed, and the ported tests find them again.

```text
package          finding                                                  shrunk to
yii3-outbox      a one-shot failure of the outcome write strands           4 steps
                 the message in Processing (issue #49)
yii3-webhooks    past a lease overrun, a stale release frees another       8-9 steps
                 worker's fresh lease; a stale copy rolls attempts back
                 (issue #38); clean on 20,000 runs while leases hold
```

A lease overrun is not a preemption; a claim inside a lease that is still valid is.

```php
$leases = new LeaseLedger();
$leases->grant('job-1', 'w0', now: 0, ttl: 300);
$leases->grant('job-1', 'w1', now: 300, ttl: 300);    // null: w0's lease had expired
$leases->grant('job-1', 'w2', now: 310, ttl: 300);    // Lease of w1, 290 s left
```

## RUNNABLE EXAMPLES

<RunExamples pkg="property-testing-sim" />

## SEE ALSO

[property-testing-core](/packages/property-testing-core), [yii3-outbox](/packages/yii3-outbox)
