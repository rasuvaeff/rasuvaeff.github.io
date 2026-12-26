---
title: webhooks
package: webhooks
section: 3
layout: man
description: "Подписанные вебхуки для любого PHP-приложения: подпись, проверка, ротация секретов, защита от повтора."
---

## ИМЯ

webhooks — подписанные вебхуки для любого PHP-приложения: подпись, проверка, ротация секретов, защита от повтора

## ОБЗОР

<ManInstall />

```php
$signer = new HmacSha256Signer();
$endpoint = new WebhookEndpoint(
    url: 'https://partner.example.com/webhook',
    secret: 'whsec_...',
);
$event = WebhookEvent::create(
    type: 'order.created',
    payload: json_encode(['orderId' => 42]),
);

$headers = $signer->sign(event: $event, endpoint: $endpoint, at: $clock->now());
```

## ОПИСАНИЕ

Обе стороны вебхука без зависимости от фреймворка: отправитель подписывает, получатель проверяет. Заменяет `yii3-webhooks`, который заморожен.

Эндпоинт вебхука — публичный адрес, куда может написать кто угодно, а неудавшуюся доставку нужно повторить так, чтобы её не отправили два воркера сразу.

- `HmacSha256Signer` подписывает сообщение с префиксами длины, поэтому перехваченную доставку нельзя переразбить под ту же подпись.
- `StandardWebhooksSigner` и `StandardWebhooksVerifier` работают в формате [Standard Webhooks](https://www.standardwebhooks.com); совместимость проверена с его эталонной PHP-библиотекой в обе стороны.
- Эндпоинт держит несколько секретов сразу, поэтому секрет меняется без разрыва.
- `ReplayGuard` с `NonceStorage` принимает каждый id события один раз.
- Воркеры берут доставки через `claimReady()` в аренду. Каждая запись отвечает `bool`: прошла она или аренда потеряна.
- `WebhookEndpoint` отвергает учётные данные в URL и IP-адреса loopback, частных и link-local сетей.

## ПРИМЕРЫ

Получатель проверяет сырое тело и получает подписанные id и время события либо `null`.

```php
$verifier = new HmacSha256Verifier(clock: $clock, toleranceSeconds: 300);

$verified = $verifier->verify(
    payload: (string) $request->getBody(),   // the raw body, not re-encoded JSON
    headers: $request->getHeaders(),         // PSR-7, or a plain name => value map
    secrets: new WebhookSecrets('whsec_...'),
);

if ($verified === null) {
    // 401: a header is missing, repeated or malformed, the timestamp is outside
    // the tolerance, or no signature matches
}
```

Формат Standard Webhooks — другая пара signer и verifier; остальное не меняется.

```php
$endpoint = new WebhookEndpoint(
    url: 'https://partner.example.com/webhook',
    secret: StandardWebhooksSigner::generateSecret(), // 'whsec_<base64>'
);

$headers = (new StandardWebhooksSigner())->sign(event: $event, endpoint: $endpoint, at: $clock->now());
```

При ротации отправитель подписывает обоими секретами, а получатель принимает любой.

```php
// sender: sign with the new secret and the old one
$endpoint = new WebhookEndpoint(url: $url, secret: new WebhookSecrets('whsec_new', 'whsec_old'));

// receiver: accept either
$verified = $verifier->verify($body, $headers, new WebhookSecrets('whsec_new', 'whsec_old'));
```

Через outbox: `outbox-webhooks-bridge` публикует записанные сообщения на все эндпоинты их типа.

```php
$publisher = new OutboxWebhookPublisher(
    dispatcher: $dispatcher,        // your WebhookDispatcher impl
    endpointProvider: $endpointProvider,
    deliveryStorage: $deliveryStorage, // e.g. DbWebhookDeliveryStorage
);

$processor = new Processor(
    storage: $outboxStorage,
    publisher: $publisher,
    retryPolicy: new RetryPolicy(maxAttempts: 5, delaySeconds: 60),
    clock: $clock,
    types: $endpointProvider->configuredTypes(),   // only what has endpoints
);
```

[outbox-webhooks-examples](https://github.com/rasuvaeff/outbox-webhooks-examples) запускает всё это на чистом PHP, Symfony и Laravel вместе с принимающей стороной.

## СМОТРИТЕ ТАКЖЕ

| Package | Role |
|---|---|
| [webhooks-pdo](/ru/packages/webhooks-pdo)(3) | Хранилище доставок и nonce на обычном PDO |
| [yii3-webhooks-db](/ru/packages/yii3-webhooks-db)(3) | Хранилище доставок и nonce на `yiisoft/db` с миграциями |
| [webhooks-testing](/ru/packages/webhooks-testing)(3) | Проверки контракта для своего хранилища |
| [outbox-webhooks-bridge](/ru/packages/outbox-webhooks-bridge)(3) | Надёжная доставка через outbox |
| [pinned-http-client](/ru/packages/pinned-http-client)(3) | Защищённый от SSRF клиент для диспетчера |

## ОШИБКИ

HTTP-клиента внутри нет: `WebhookDispatcher` — интерфейс с примером реализации. Проверка эндпоинта не разрешает имена хостов, поэтому разрешить имя, закрепить соединение и отказаться от редиректов должен диспетчер. В URL эндпоинта может быть токен, поэтому писать его в журнал как есть нельзя.
