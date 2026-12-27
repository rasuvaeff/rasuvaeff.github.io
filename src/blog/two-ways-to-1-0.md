---
title: "Two ways to 1.0: one family broke its API the day before, the other changed nothing"
description: "yii3-filestorage and context both reached 1.0.0 on 27 December 2026. One spent the previous day on data-loss fixes and a last breaking release, the other on tests against a real pgbouncer, a real Redis and a killed process. What 1.0 promises, and what is still unproven."
date: 2026-12-27
outline: [2, 3]
figures:
  - ["12", "packages at 1.0"]
  - ["6", "data-loss fixes the day before"]
  - ["31", "items in the last breaking wave"]
  - ["0", "API changes in 1.0.0"]
---

In November I wrote about the [yii3-filestorage family](/blog/filestorage-family) that all 119 findings of its review were closed. On 26 December, a day before 1.0, every one of them was checked against the code again. The original reproductions were indeed fixed. Next to one of them was this:

```text
[OK] Collected 1 blob.
f-jpg blobs/58/10/5810….jpg exists=false row=false ledger=NULL
f-bin blobs/58/10/5810….bin exists=false row=true  ledger='active'
```

One file was released, and the garbage collector removed two. The second still had its row and its ledger record. It no longer had its bytes, and there was nothing in the quarantine to restore.

The next day two families became 1.0.0: six `yii3-filestorage` packages, and [context](/packages/context) with four adapters and [resilience](/packages/resilience). Neither 1.0.0 changed any API. They got there differently: files needed a last breaking release first, context needed proof. A [post about the delivery cores](/blog/delivery-cores) covers reading an API before a freeze; this one is about what else has to be true before the tag.

## Files: closed is not the same as safe

### The neighbour of a fixed bug

The November finding was about one layout of files on disk: collecting one object took a whole directory with it. That was fixed and pinned by tests. The check in December asked a different question: is the rule behind the fix true in the other layout as well?

In the flat layout the name of a file is the hash of its content, and thumbnails lie beside it:

```text
blobs/58/10/5810….jpg
blobs/58/10/5810…-thumb-v1.webp
```

Deleting a file took everything that starts with the same hash. But the same bytes can be stored under two extensions, for example after the table of extensions changes. Those are two files with one hash, and deleting the first took the second.

There was a guard that refuses a layout unable to delete files one by one. It tried two different hashes with one extension and approved. It never tried one hash with two extensions. Now it does.

Of 131 rows in the review reports, 105 were fixed and held by tests, and eight were still open at least in part. The core got six fixes marked "data loss" that day. Two more of them:

- Two stores could share one quarantine directory. Each swept the entries of the other by its own rows, so a file that was needed again was purged instead of restored. The first fix refused such a pair but did not recognise a public store, which wraps a local one. That took a second fix a few hours later.
- A thumbnail preset named `original` in the format of the source got the path of the source, and the thumbnail was written over it.

I had been treating a list of closed findings as the state of the code. It is the state of the reproductions. What I check before a 1.0 now is the rule a fix claims to restore, on the inputs next to the reported one.

### The last breaking release

After the fixes came the freeze: four read-only passes over 151 public types, then a list of 31 items for one last breaking wave, 0.11. Agents did the reading, and I decided every item. Not all of them were method signatures.

**An argument that was missing.** A store publishes shared content with `putIfAbsent()`. It was not told the media type:

```php fragment
// before
$store->putIfAbsent($upload, $object, $maxBytes);

// after
$store->putIfAbsent($upload, $object, $mediaType, $maxBytes);
```

On S3 a deduplicated object therefore got whatever type the adapter guessed from its key, while an ordinary one got the detected type. Adding the parameter after 1.0 would break every store written by someone else.

**A key format.** With deduplication and tenants, the tenant id is part of the storage key as a hash. It was 16 characters of xxh128, a fast hash nobody designed to withstand an attacker. Two tenants with the same value would share a pool of files. Now it is 32 characters of SHA-256. A key format outlives any method: files already lie under it.

**The output of commands.** `check`, `stat`, `verify` and `gc` print JSON for cron jobs and dashboards, and each had a shape of its own: `lastId` here, `nextCursor` there, some keys missing in some modes. The JSON is an API too. All four now share one envelope with every key present.

**What a version of a thumbnail means.** Presets are versioned, and changing a preset means raising its version. What may a release of the package itself change? The README answers now: within a major version, the pixels of an existing preset version change only to fix a security problem or a wrong rendering. Another resampling filter waits for the next major.

### A day in production

The plan was to put the final API into a real application, and to tag 1.0.0 only if that required no changes. The application was [CSKA.IN](/blog/cska-in). Its own storage already held 6,390 originals, and all of them were handed over to the package without moving any bytes.

The last condition was the first scheduled cleanup. A dry run only reports; this one moves files. At 01:45 UTC it put 18 orphaned thumbnails into the quarantine and left the other 10,836 files, thumbnails included, alone. `filestorage:verify` found nothing missing. About twenty minutes later the core was released as 1.0.0.

The public API needed no changes. The adoption did produce three notes for the README, all about things that work as designed and still surprise.

## Context: nothing to break, something to prove

The [context](/packages/context) family is about one time budget for a request: every layer sees how much is left. It had its breaking releases in [November](/blog/package-families). By December the API had been stable for a month, so the question was which promises had only ever been tested on stand-ins.

| Promise | What stood behind it | What stands behind it now |
|---|---|---|
| The budget reaches the next service | a stub in place of Guzzle | two processes and a real Guzzle |
| A database limit does not leak to another client | three real databases, no pooler | a real pgbouncer in transaction mode |
| A killed process does not hold its slot forever | lease tests without a dead process | `SIGKILL` and a real Redis |

### A limit that leaks, on record

[context-db](/packages/context-db) turns the remaining budget into a timeout that the database enforces. Behind pgbouncer several clients share one server session, and a setting left on it reaches a stranger. The new tests open two connections over one session and ask the second what limit it sees.

Inside a transaction it sees none, also after a timeout has fired. Outside a transaction it does see the limit of the first. That was documented already, and now a test holds it:

```php fragment
/** Pins the documented limitation: outside a transaction the limit is on the shared session. */
$seen = StatementTimeout::for($first)->within($context, fn(): int => $this->limitMs($second));

Assert::true($seen > 0);
Assert::same($this->limitMs($second), 0);
```

A limitation needs a test as much as a feature does. If it goes away one day, the README has to change with it.

### A process killed halfway

[resilience](/packages/resilience) limits how many calls run at once. A process that dies inside a call cannot give its slot back. The slot has a lease, so it should return by itself. In a trial with `kill -9`, a slot with a lease of 1,000 ms came back after 998 ms. The same goes for the single trial call a circuit breaker lets through while it recovers: 594 ms with a timeout of 600. Both trials became tests that run in CI.

### Two answers that were "no"

[context-process](/packages/context-process) stops an external program when the budget ends: first a polite signal, then `SIGKILL` after a grace period. With a budget of 300 ms and a program that ignores the polite signal, the call took 1,300 ms, because the grace period of one second comes on top.

Limiting the grace period to the remaining budget looks like the fix. It is not: at the deadline the remainder is zero, so every program would be killed at once. The behaviour stayed, and the README got a recipe that starts the stop earlier:

```php
[$command] = $context->withReserve(2.0);

ContextProcess::run($process, $command, gracePeriod: 2.0);
```

The second answer is about children. The README warned that a command run through a shell leaves its children running. A reader could conclude that passing arguments as an array prevents this. It does not, and the README now says so. Stopping the whole group can be added in 1.x without breaking anyone.

### All of it at once

The parts were proven one by one, so the [demo shop](https://github.com/rasuvaeff/ecosystem-sandbox) got a scenario for the whole chain. The shop has 2,000 ms and keeps 500 for its own answer. It asks a second service, the first attempt is refused, and the second runs into a query that would take ten seconds. From CI:

```text
==> the query would take 10 s
    ok: PostgreSQL itself stopped the query (57014)
    ok: it stopped at the budget the stock was given
    ok: no query of the stock is left running
    ok: the shop still answers, without the quantity
    ok: and inside its own budget
BUDGET PASS: query stopped after 1286 ms, shop answered in 1503 of 2000 ms
```

`make budget-smoke` runs it locally.

## Who stayed behind

[concurrency-limits](/packages/concurrency-limits) works with the same packages and could have joined the wave. It had one open question, priorities, and the answer could change the interface that custom stores implement. So it released 0.2 instead, and that interface did change. Tagged 1.0 in the morning, it would have needed 2.0 by the evening.

## What 1.0 does not say

- **The files have been in production for a day.** That is one application on one server with files on a local disk. The S3 store has tests against a real S3 gateway and no production behind it. Nor does the deduplication ledger under load from several servers.
- **Of the context family, CSKA.IN runs `context` and `context-http`.** The adapters for databases, signals and processes have real servers and processes in their tests, not a production history.
- **`resilience` has no observer of its own.** Metrics are collected from the hooks of each layer, and there is an example. A common observer can come in 1.x.

1.0 is a promise about compatibility: from here a breaking change costs a major. It is not a claim that no bugs are left. The day before the tag showed that well enough.

## What I am keeping

1. Check closed findings against the code once more, and look at the neighbours of each fix.
2. Freeze formats along with signatures: storage keys, JSON output, the meaning of versions.
3. Replace stand-ins with the real thing where a promise depends on it, then keep the trial as a test.
4. Put the final API into an application before the tag, and let 1.0.0 change nothing.
5. Leave a package on 0.x while an open question can still change its interface.

Upgrading the files from 0.10 takes a few manual steps, listed in the `UPGRADE.md` of the core, `-db`, `-images` and `-attachments`. For context, change the constraint to `^1.0`.
