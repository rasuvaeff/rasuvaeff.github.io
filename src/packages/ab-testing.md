---
title: ab-testing
package: ab-testing
section: 3
layout: man
description: "A/B testing for any PHP application, from the first page view to the verdict."
---

## NAME

ab-testing — A/B testing for any PHP application, from the first page view to the verdict

## SYNOPSIS

<ManInstall />

```php
$assignment = $abTesting->assign('checkout', $userId);

if ($assignment->is('green')) {
    // render the green button
}

$exposure = $abTesting->expose($assignment); // the subject saw it

$abTesting->convert(
    source: $exposure ?? $assignment,
    goal: 'purchase',
    key: $orderId,
    value: new ConversionValue(minor: 129_900, currency: 'EUR'),
    occurredAt: $order->paidAt,
);
```

## DESCRIPTION

A test has three questions: who sees which variant, what they did, and whether the difference is real. The family answers all three. The core has no framework dependency; the packages next to it are taken one by one.

- The variant is a hash of the salt and the subject: the same on every server, with nothing stored.
- Targeting by country, device, page or anything the application knows. It decides who takes part, not which variant they get.
- A test can take a share of the traffic, and two tests on one page can be kept apart: no id gets into both.
- A store or a signed cookie keeps people in place when the weights change.
- An order has a key, so a webhook that comes twice counts once. Amounts are integers in minor units.
- A refund names the order and is taken off the revenue of the variant.
- The report in ClickHouse counts conversions and net revenue per participant. The verdict may be looked at every day: the error level covers all the looks together.
- For errors or unsubscribes a fall is the win: the plan says for which goals lower is better.
- "No decision" is an answer, and it comes with the reason.

It replaces the 2.x line of `yii3-ab-testing`, `yii3-ab-testing-web` and `yii3-ab-testing-clickhouse`: new code with a new contract.

## EXAMPLES

A part of the money goes back two weeks later, from a back office with no visitor.

```php
$abTesting->refund(
    conversionKey: $orderId,
    refundKey: $refundId,
    value: new ConversionValue(minor: 29_900, currency: 'EUR'),
    occurredAt: $refund->createdAt,
);
```

Only phones in Germany and Austria.

```php
'targeting' => ['type' => 'and', 'rules' => [
    ['type' => 'attribute', 'attribute' => 'device', 'value' => 'phone'],
    ['type' => 'in', 'attribute' => 'country', 'values' => ['DE', 'AT']],
]],
```

Two tests on one page, half of the traffic each.

```php
// checkout-button
'targeting' => ['type' => 'share', 'salt' => 'checkout-page', 'from' => 0, 'to' => 5000],

// checkout-form
'targeting' => ['type' => 'share', 'salt' => 'checkout-page', 'from' => 5000, 'to' => 10000],
```

The test is planned before it starts, and the verdict is asked as often as you like.

```php
$plan = TestPlan::forConversion(
    control: 'control',
    weights: ['control' => 1, 'green' => 1],
    decidingMetrics: ['purchase'],
    baselineRate: 0.03, // 3% buy now
    minimalLift: 0.10,  // 3.0% -> 3.3% is worth finding
);

$conversions->verdict($plan, 'purchase')->comparisons['green']->outcome;
// BetterThanControl, WorseThanControl, NoDecisionYet or SampleRatioMismatch
```

## SEE ALSO

[The guide](https://rasuvaeff.github.io/ab-testing/) covers the whole family.

| Package | Role |
|---|---|
| [ab-testing-web](/packages/ab-testing-web)(3) | PSR-15 middleware: visitor id, cookies, consent, sign-in, signed receipts |
| [ab-testing-outbox](/packages/ab-testing-outbox)(3) | Events saved in the transaction of the order |
| [ab-testing-clickhouse](/packages/ab-testing-clickhouse)(3) | Tables, conversions, net revenue and the verdict |
| [ab-testing-stats](/packages/ab-testing-stats)(3) | The verdict alone, from numbers of any database |
| [yii3-ab-testing](/packages/yii3-ab-testing)(3) | Wiring for Yii3 |
| [yii3-ab-testing-db](/packages/yii3-ab-testing-db)(3) | Experiments in the database, changed from the console, with a history of who did it |
| [yii3-ab-testing-outbox](/packages/yii3-ab-testing-outbox)(3) | The outbox tracker in Yii3 |

## BUGS

Version 0.2: a minor release may still break the API. `share` keeps ids apart, not people: a guest who signs in gets the slot of the user and may move to the other test. A change of weights or targeting starts the report from zero. A planned test is 1.9 times larger than one that is looked at only once. Variants are compared with the control, not with each other. Needs 64-bit PHP.
