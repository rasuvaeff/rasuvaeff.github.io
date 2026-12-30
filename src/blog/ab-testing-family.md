---
title: "An A/B test you may look at every day"
description: "Eight packages for A/B testing in PHP, from the first page view to the verdict. Why an ordinary test looked at daily finds a winner where there is none, what refunds have to do with it, and what two reviews found before the release."
date: 2026-12-30
outline: [2, 3]
figures:
  - ["8", "packages"]
  - ["27.3%", "false winners with a look a day"]
  - ["1.3%", "with ab-testing-stats"]
  - ["0", "frameworks in the core"]
---

Take two identical variants of a page. Not similar ones, the very same: 5% of the visitors buy in both, and each gets 400 people a day. Run an A/B test for 28 days and look every morning whether somebody has won. Repeat it 4000 times:

```text
identical variants, 4000 tests, 28 daily looks
ordinary test, one look at the end:  5.3%
ordinary test, a look every day:    27.3%
ab-testing-stats, a look every day:  1.3%
```

With one look at the end an ordinary significance test is wrong in 5% of cases, as promised. But nobody looks once. Look every day, stop at the first "significant", and more than a quarter of the tests with nothing to win will have a winner.

On December 30 I released a family of packages that counts differently. The third line is theirs. The documentation is at [rasuvaeff.github.io/ab-testing](https://rasuvaeff.github.io/ab-testing/); this post is about what is inside and what two reviews taught me before the release.

## Three questions

An A/B test has three questions: who sees which variant, what they did, and whether the difference is real. PHP libraries usually take one of them: some hand out variants, others compute significance. Before I started I [compared nine](https://github.com/rasuvaeff/ab-testing-stats/blob/master/docs/prior-art.md): none is made for a result that is looked at every day.

```php fragment
$assignment = $abTesting->assign('checkout', $userId);

if ($assignment->is('green')) {
    // render the green button
}

$exposure = $abTesting->expose($assignment);
```

The variant is a hash of the salt of the experiment and the id of the person. It is the same on every server, and nothing has to be stored. `assign()` records nothing, an exposure is a separate step: a variant resolved for a prefetch or a hidden block was seen by nobody.

| Question | Package |
|---|---|
| Who sees what | [ab-testing](/packages/ab-testing), on a site [ab-testing-web](/packages/ab-testing-web) |
| What they did | [ab-testing-outbox](/packages/ab-testing-outbox) or the log |
| Is the difference real | [ab-testing-clickhouse](/packages/ab-testing-clickhouse), [ab-testing-stats](/packages/ab-testing-stats) |

These used to be the `yii3-ab-testing*` packages. The core did not depend on Yii even then, but the name said otherwise. Now the name is honest, the code is written anew, and Yii3 has three thin wrappers: [the wiring](/packages/yii3-ab-testing), [experiments in the database](/packages/yii3-ab-testing-db) and [the queue](/packages/yii3-ab-testing-outbox).

## The variant that sells more

The green button brought in 27% more money. Does it win? Here is the report from an example of the package:

```text
Day 30, net revenue per participant, cents
  green: no_decision_yet, interval_covers_zero
  difference +6.0429, between -15.2426 and +27.3283, lift +4.1%
  control: gross 10938000, refunded 4.9%, net 10397000, average order 4836
  green: gross 13900000, refunded 22.2%, net 10820000, average order 4941
```

It sold more, but 22% was returned instead of 5%. After the refunds the difference is 4%, with a spread so wide that it may as well be negative. The honest answer: no decision.

So a refund is an event here, just like an order:

```php fragment
$abTesting->convert(
    source: $receipt,
    goal: 'purchase',
    key: $order->number,
    value: new ConversionValue(minor: 4_990, currency: 'EUR'),
    occurredAt: $order->paidAt,
);

// two weeks later, from the back office
$abTesting->refund(
    conversionKey: $order->number,
    refundKey: $refund->id,
    value: new ConversionValue(minor: 4_990, currency: 'EUR'),
    occurredAt: $refund->createdAt,
);
```

A refund names only the order. It is made two weeks later from a back office with no visitor and no cookie, and the application does not have to know whether the order took part in any test: the report finds out. A webhook that comes twice counts once, because the order has a key.

## A plan before the start

```php
use Rasuvaeff\AbTesting\Stats\TestPlan;

$plan = TestPlan::forConversion(
    control: 'control',
    weights: ['control' => 1, 'green' => 1],
    decidingMetrics: ['purchase'],
    baselineRate: 0.03, // 3% buy now
    minimalLift: 0.10,  // 3.0% -> 3.3% is worth finding
);

$plan->plannedParticipants; // 203 766
```

To see a rise from 3.0% to 3.3% reliably you need two hundred thousand people. That is sobering, and better learned before the start than on day thirty.

The right to look every day has a price: a planned test is 1.9 times larger than one that is looked at once. In return, when the effect is there, half of the tests end at about 60% of the plan.

There are four answers: better, worse, no decision yet, and "visitors are not split as planned". The last one matters more than it seems. If a redirect loses half of the people of one variant, the variants have different people in them, and the numbers cannot be trusted however good they look.

## What the reviews found

Two independent reviews read the code before the release. The first one found 19 defects with consequences, the second a few more, one of them a leftover of something already "fixed". The four most instructive ones.

**The split check missed the obvious.** With a plan of 1:1 and 200 participants against 100 it passed, and the package named a winner. The method was right but tuned for large tests. It is now a mixture of four tunings, from narrow to wide, and a variant that lost half of its people is seen from about 150 participants instead of 337.

**A preliminary sum named the worse variant the winner.** The report can be asked for without waiting for refunds, to watch a test. The documentation said "not for the decision", and the code gave a decision. On the same data: "better" without refunds, "worse" with them. Such a sum has no verdict at all now.

**The key from the repository signed cookies in production.** The param was a list of keys, and `yiisoft/config` appends the lists of two layers. The development key came first, and the first one signs. No error, everything works. The key is a string now, and a later layer replaces an earlier one.

**One line in the log cost every event.** Events can travel through the log and Vector. One plain line of text next to them, and ClickHouse refused the whole batch: of seven events none arrived. It took a real Vector and a real ClickHouse to find it.

They have one thing in common: the tests were green. Every defect showed up where the code met something real: a second layer of the config, a neighbouring line of the log, a small test.

## Stop it without a deploy

In Yii3 an experiment can live in the database:

```bash
./yii ab-testing:create checkout '{"control":50,"green":50}' control
./yii ab-testing:target checkout '{"type":"attribute","attribute":"device","value":"phone"}'
./yii ab-testing:enable checkout
./yii ab-testing:disable checkout
```

Phones, a country, the cart page: an operator changes the conditions. `disable` asks for nothing and is never refused. When a variant breaks the checkout, one short command is what you want.

## What it does not do

- It is version 0.1: a minor release may still break the API.
- Variants are compared with the control, not with each other. Which of two winners is better the package does not say.
- New weights start the report from zero: people who came under different shares cannot be compared.
- The error level is measured by simulation, not proven for every kind of data. How exactly is in [the description of the method](https://github.com/rasuvaeff/ab-testing-stats/blob/master/docs/method.md).

```bash
composer require rasuvaeff/ab-testing
```

The easiest start is [the guide](https://rasuvaeff.github.io/ab-testing/guide/getting-started). If you collect the data already, take [ab-testing-stats](/packages/ab-testing-stats) alone: it only needs the numbers.
