---
title: ab-testing
package: ab-testing
section: 3
layout: man
description: "A/B-тесты для любого PHP-приложения, от первого показа до вердикта."
---

## ИМЯ

ab-testing — A/B-тесты для любого PHP-приложения, от первого показа до вердикта

## ОБЗОР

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

## ОПИСАНИЕ

У теста три вопроса: кто какой вариант видит, что эти люди сделали и настоящая ли разница. Семейство отвечает на все три. Ядро не зависит от фреймворка, остальные пакеты берутся по одному.

- Вариант — это хэш соли и субъекта: одинаковый на всех серверах, хранить ничего не нужно.
- Таргетинг по стране, устройству, странице или любому признаку, который знает приложение. Он решает, кто участвует, а не какой вариант достанется.
- Тест может занять долю трафика, а два теста на одной странице можно развести: ни один id не попадёт в оба.
- Хранилище или подписанная cookie оставляют людей на месте, когда меняются веса.
- У заказа есть ключ, поэтому вебхук, пришедший дважды, считается один раз. Суммы — целые числа в минимальных единицах валюты.
- Возврат называет заказ и вычитается из выручки варианта.
- Отчёт в ClickHouse считает конверсии и чистую выручку на участника. На вердикт можно смотреть каждый день: заявленная ошибка покрывает все просмотры вместе.
- Для ошибок или отписок победа — это снижение: в плане указано, для каких целей меньше — лучше.
- «Решения нет» — тоже ответ, и он приходит с причиной.

Заменяет линию 2.x пакетов `yii3-ab-testing`, `yii3-ab-testing-web` и `yii3-ab-testing-clickhouse`: это новый код с новым контрактом.

## ПРИМЕРЫ

Часть денег вернули через две недели, из админки, где никакого посетителя нет.

```php
$abTesting->refund(
    conversionKey: $orderId,
    refundKey: $refundId,
    value: new ConversionValue(minor: 29_900, currency: 'EUR'),
    occurredAt: $refund->createdAt,
);
```

Только телефоны в Германии и Австрии.

```php
'targeting' => ['type' => 'and', 'rules' => [
    ['type' => 'attribute', 'attribute' => 'device', 'value' => 'phone'],
    ['type' => 'in', 'attribute' => 'country', 'values' => ['DE', 'AT']],
]],
```

Два теста на одной странице, каждому половина трафика.

```php
// checkout-button
'targeting' => ['type' => 'share', 'salt' => 'checkout-page', 'from' => 0, 'to' => 5000],

// checkout-form
'targeting' => ['type' => 'share', 'salt' => 'checkout-page', 'from' => 5000, 'to' => 10000],
```

Тест планируют до старта, а вердикт спрашивают сколько угодно раз.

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

## СМОТРИТЕ ТАКЖЕ

[Руководство](https://rasuvaeff.github.io/ab-testing/) по всему семейству, на английском.

| Пакет | Роль |
|---|---|
| [ab-testing-web](/ru/packages/ab-testing-web)(3) | PSR-15 middleware: id посетителя, cookie, согласие, вход, подписанные квитанции |
| [ab-testing-outbox](/ru/packages/ab-testing-outbox)(3) | События сохраняются в транзакции заказа |
| [ab-testing-clickhouse](/ru/packages/ab-testing-clickhouse)(3) | Таблицы, конверсии, чистая выручка и вердикт |
| [ab-testing-stats](/ru/packages/ab-testing-stats)(3) | Только вердикт, по числам из любой базы |
| [yii3-ab-testing](/ru/packages/yii3-ab-testing)(3) | Подключение к Yii3 |
| [yii3-ab-testing-db](/ru/packages/yii3-ab-testing-db)(3) | Эксперименты в базе, меняются из консоли, с историей: кто и что изменил |
| [yii3-ab-testing-outbox](/ru/packages/yii3-ab-testing-outbox)(3) | Трекер outbox в Yii3 |

## ОШИБКИ

Версия 0.2: минорный выпуск ещё может сломать API. `share` разводит id, а не людей: гость после входа получает слот пользователя и может перейти в другой тест. Смена весов или таргетинга начинает отчёт с нуля. Плановый тест в 1,9 раза больше того, на который смотрят один раз. Варианты сравниваются с контрольным, а не между собой. Нужен 64-битный PHP.
