---
title: outbox
package: outbox
section: 3
layout: man
description: "Transactional outbox core for any PHP application, with retry policies and swappable storage."
---

## NAME

outbox — transactional outbox core for any PHP application, with retry policies and swappable storage

## SYNOPSIS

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

## DESCRIPTION

A stateless transactional outbox with no framework dependency. It replaces `yii3-outbox`, which is frozen.

Writing to the database and publishing a message are two steps, and a crash between them loses or duplicates the message. The outbox records the message in the same transaction as the data and publishes it afterwards.

- `Outbox::record()` takes an optional `aggregateId`, `id` and priority. `saveBatch()` on a storage records new messages only, all or nothing.
- Claim order is priority descending, then `createdAt` ascending.
- `Processor` claims, publishes and applies `RetryPolicy(maxAttempts, delaySeconds)`. `PublishException::terminal()` marks a message `Failed` at once.
- Every claimed message carries a claim token. A worker that lost its claim gets `false` from `release()` and `markFailed()`, and cannot reopen a message somebody else delivered.
- Two storage interfaces: `StorageInterface` is what a worker needs, `ManageableStorageInterface` adds stats, requeue, stale claims and purges.
- `types` scopes a processor to the messages it owns. An empty list claims nothing.

## DEMO

[Place an order and crash the server](/demo/outbox): the same crash with and without the outbox, on real PHP in your browser.

## EXAMPLES

The message is recorded in the same transaction as the business write, so both commit or neither does.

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

The same with plain PDO: the storage writes through the connection the application already uses.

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

Two consumers share one storage, each scoped to its own types.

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

[outbox-webhooks-examples](https://github.com/rasuvaeff/outbox-webhooks-examples) is one small application in plain PHP, Symfony and Laravel: an order, its outbox message and a signed webhook that survives an outage of the partner.

## SEE ALSO

| Package | Role |
|---|---|
| [outbox-pdo](/packages/outbox-pdo)(3) | Storage over plain PDO: SQLite, MySQL, MariaDB, PostgreSQL |
| [yii3-outbox-db](/packages/yii3-outbox-db)(3) | Storage over `yiisoft/db`, with migrations |
| [outbox-testing](/packages/outbox-testing)(3) | Contract checks for a storage of your own |
| [outbox-webhooks-bridge](/packages/outbox-webhooks-bridge)(3) | Webhook delivery through the outbox |
| [yii3-outbox-clickhouse](/packages/yii3-outbox-clickhouse)(3) | Batched ClickHouse exporter |
| [yii3-ab-testing-outbox](/packages/yii3-ab-testing-outbox)(3) | A/B exposure and conversion events |

## BUGS

The core opens no transaction, so calling `record()` inside one stays with the caller. Delivery is at-least-once: the consumer deduplicates on the message id. A processor without `types` claims every message in a shared storage.
