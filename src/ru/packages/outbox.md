---
title: outbox
package: outbox
section: 3
layout: man
description: "Ядро transactional outbox для любого PHP-приложения с политиками повторов и сменным хранилищем."
---

## ИМЯ

outbox — ядро transactional outbox для любого PHP-приложения с политиками повторов и сменным хранилищем

## ОБЗОР

<ManInstall />

```php
$storage = new InMemoryStorage(); // rasuvaeff/outbox-pdo or rasuvaeff/yii3-outbox-db for a real one
$outbox = new Outbox(storage: $storage, clock: $clock);

$message = $outbox->record(
    type: 'order.created',
    payload: json_encode(['orderId' => 42]),
    aggregateId: 'order-42',
);

$processor = new Processor(
    storage: $storage,
    publisher: $publisher,
    retryPolicy: new RetryPolicy(maxAttempts: 3, delaySeconds: 60),
    clock: $clock,
    batchSize: 100,
);
$result = $processor->process();
```

## ОПИСАНИЕ

Stateless-ядро transactional outbox без зависимости от фреймворка. Заменяет `yii3-outbox`, который заморожен.

Запись в базу и публикация сообщения — два шага, и сбой между ними теряет или дублирует сообщение. Outbox записывает сообщение в той же транзакции, что и данные, а публикует позже.

- `Outbox::record()` принимает необязательные `aggregateId`, `id` и приоритет. `saveBatch()` хранилища записывает только новые сообщения: все или ни одного.
- Порядок захвата: приоритет по убыванию, затем `createdAt` по возрастанию.
- `Processor` захватывает, публикует и применяет `RetryPolicy(maxAttempts, delaySeconds)`. `PublishException::terminal()` сразу помечает сообщение как `Failed`.
- Каждое захваченное сообщение несёт токен захвата. Воркер, потерявший захват, получает `false` от `release()` и `markFailed()` и не вернёт в очередь сообщение, которое уже доставил другой.
- Интерфейсов хранилища два: `StorageInterface` — то, что нужно воркеру, `ManageableStorageInterface` добавляет статистику, requeue, зависшие захваты и очистку.
- `types` ограничивает процессор его сообщениями. Пустой список не захватывает ничего.

## ДЕМОНСТРАЦИЯ

[Оформить заказ и уронить сервер](/ru/demo/outbox): один и тот же сбой с outbox и без него, на настоящем PHP в вашем браузере.

## ПРИМЕРЫ

Сообщение записывается в той же транзакции, что и бизнес-изменение: коммит либо у обоих, либо ни у одного.

```php
$db->transaction(static function () use ($orders, $outbox, $order, $json): void {
    $orders->insert($order);

    $outbox->record(
        type: 'order.created',
        payload: $json,
        aggregateId: $order->id,
    );
});
```

То же на обычном PDO: хранилище пишет через соединение, которым приложение уже пользуется.

```php
// the connection the application already uses
$pdo = new PDO('pgsql:host=db;dbname=shop', 'shop', $password);

// once: creates the table and its indexes
OutboxSchema::create($pdo);

$storage = new PdoOutboxStorage(pdo: $pdo);
$outbox = new Outbox($storage, $clock);

$pdo->beginTransaction();
$pdo->prepare('INSERT INTO orders (id, total) VALUES (?, ?)')->execute([$id, $total]);
$outbox->record(type: 'order.placed', payload: $json, aggregateId: 'order:' . $id);
$pdo->commit();
```

Два потребителя делят одно хранилище, каждый ограничен своими типами.

```php
$webhooks = new Processor(
    storage: $storage,
    publisher: $webhookPublisher,
    retryPolicy: $policy,
    clock: $clock,
    types: ['order.created', 'order.paid'],
);

$broker = new Processor(
    storage: $storage,
    publisher: $rabbitPublisher,
    retryPolicy: $policy,
    clock: $clock,
    types: ['inventory.reserved'],
);
```

[outbox-webhooks-examples](https://github.com/rasuvaeff/outbox-webhooks-examples) — одно небольшое приложение на чистом PHP, Symfony и Laravel: заказ, его сообщение в outbox и подписанный вебхук, который переживает сбой у партнёра.

## СМОТРИТЕ ТАКЖЕ

| Package | Role |
|---|---|
| [outbox-pdo](/ru/packages/outbox-pdo)(3) | Хранилище на обычном PDO: SQLite, MySQL, MariaDB, PostgreSQL |
| [yii3-outbox-db](/ru/packages/yii3-outbox-db)(3) | Хранилище на `yiisoft/db` с миграциями |
| [outbox-testing](/ru/packages/outbox-testing)(3) | Проверки контракта для своего хранилища |
| [outbox-webhooks-bridge](/ru/packages/outbox-webhooks-bridge)(3) | Доставка вебхуков через outbox |
| [yii3-outbox-clickhouse](/ru/packages/yii3-outbox-clickhouse)(3) | Пакетный экспортёр в ClickHouse |
| [yii3-ab-testing-outbox](/ru/packages/yii3-ab-testing-outbox)(3) | События показов и конверсий A/B |

## ОШИБКИ

Ядро не открывает транзакцию, поэтому вызвать `record()` внутри неё обязан вызывающий. Доставка at-least-once: потребитель отсеивает дубли по id сообщения. Процессор без `types` захватывает все сообщения общего хранилища.
