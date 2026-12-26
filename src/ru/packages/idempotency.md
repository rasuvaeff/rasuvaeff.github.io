---
title: idempotency
package: idempotency
section: 3
layout: man
description: "PSR-15 middleware с ключом идемпотентности против повторной обработки POST, PUT и PATCH."
---

## ИМЯ

idempotency — PSR-15 middleware с ключом идемпотентности против повторной обработки POST, PUT и PATCH

## ОБЗОР

<ManInstall />

```php
$middleware = new IdempotencyMiddleware(
    keyExtractor: new HeaderIdempotencyKeyExtractor(),
    storage: new InMemoryIdempotencyStorage($clock),
    responseFactory: $responseFactory,
    clock: $clock,
    // required: who a key belongs to
    scopeResolver: new RequestAttributeScopeResolver(attribute: 'user'),
    ttlSeconds: 3600,
);
```

## ОПИСАНИЕ

PSR-15 middleware для `Idempotency-Key` без зависимости от фреймворка. Один и тот же ключ с тем же телом запускает обработчик один раз. В приложении на Yii3 его подключает `yii3-idempotency` из `params`.

Повторённые или дважды отправленные запросы запускают обработчик дважды. Без привязки к вызывающему один клиент мог бы ещё и воспроизвести чужой ключ или заблокировать его.

- Тот же ключ и тот же payload воспроизводят сохранённый ответ с заголовком `Idempotency-Replay: true`.
- Тот же ключ с другим payload отвечает `422`; дубликат, который ещё выполняется, отвечает `409`.
- Некорректный ключ или ключ, который экстрактор требует, а запрос не содержит, отвечает `400`.
- Отпечаток покрывает метод, путь, query и тело.
- `scopeResolver` обязателен: ключи разделяются по вызывающим.
- По умолчанию кешируются 2xx-ответы; остальные статусы освобождают захват. `cacheableRedirectStatuses` добавляет `303` для форм Post/Redirect/Get.
- Брошенная ошибка кешируется, только если задан renderer и её класс объявлен как `Domain`. Обрыв соединения остаётся повторяемым.
- `Set-Cookie`, `Date` и hop-by-hop заголовки никогда не сохраняются.

## ДЕМОНСТРАЦИЯ

[Нажать «Оплатить» дважды](/ru/demo/double-pay): одни и те же два нажатия с пакетом и без него, на настоящем PHP в вашем браузере.

## ПРИМЕРЫ

Объявляет, какие ошибки — окончательный ответ: отклонённый платёж воспроизводится, а не проводится снова.

```php
$middleware = new IdempotencyMiddleware(
    keyExtractor: new HeaderIdempotencyKeyExtractor(),
    storage: $storage,
    responseFactory: $responseFactory,
    clock: $clock,
    scopeResolver: new RequestAttributeScopeResolver(attribute: 'user'),
    domainFailureRenderer: $renderer,                     // your DomainFailureRenderer
    failureClassifier: new DefaultFailureClassifier([     // what may be cached
        PaymentDeclined::class => FailureKind::Domain,
        InsufficientFunds::class => FailureKind::Domain,
    ]),
);
```

Сохраняет и повторяет редирект 303, чтобы двойная отправка формы не запускала обработчик дважды.

```php
$middleware = new IdempotencyMiddleware(
    // ... keyExtractor, storage, responseFactory, clock, scopeResolver ...
    cacheableRedirectStatuses: [303],
);
```

Ограничивает ключи вызывающим и эндпоинтом, чтобы одинаковые ключи не конфликтовали.

```php
// caller + "METHOD /path"
$scopeResolver = new CompositeScopeResolver(
    new RequestAttributeScopeResolver(attribute: 'user'),
    new RequestTargetScopeResolver(),
);

// caller + an explicit namespace shared by related endpoints
$scopeResolver = new CompositeScopeResolver(
    new RequestAttributeScopeResolver(attribute: 'user'),
    new IdempotencyScope('orders'),
);
```

## СМОТРИТЕ ТАКЖЕ

| Package | Role |
|---|---|
| [idempotency-pdo](/ru/packages/idempotency-pdo)(3) | Хранилище на обычном PDO: SQLite, MySQL, MariaDB, PostgreSQL |
| [idempotency-redis](/ru/packages/idempotency-redis)(3) | Хранилище в Redis и Valkey на Lua-скриптах |
| [idempotency-testing](/ru/packages/idempotency-testing)(3) | Проверки контракта для своего хранилища |
| [yii3-idempotency](/ru/packages/yii3-idempotency)(3) | Подключение middleware в Yii3 |
| [yii3-idempotency-db](/ru/packages/yii3-idempotency-db)(3) | Хранилище на `yiisoft/db` с миграциями |
| [yii3-idempotency-redis](/ru/packages/yii3-idempotency-redis)(3) | Подключение Redis-хранилища в Yii3 |

## ОШИБКИ

Анонимные вызывающие делят одно пространство имён, поэтому не прячьте приватные данные вызывающего за анонимным идемпотентным эндпоинтом. `SharedKeyspaceScopeResolver` — задокументированный отказ от изоляции, безопасный только для единственного субъекта. Renderer без объявленных классов не кеширует ничего.
