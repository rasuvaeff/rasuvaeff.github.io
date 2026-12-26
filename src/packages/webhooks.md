---
title: webhooks
package: webhooks
section: 3
layout: man
description: "Signed webhooks for any PHP application: signing, verification, secret rotation, replay protection."
---

## NAME

webhooks — signed webhooks for any PHP application: signing, verification, secret rotation, replay protection

## SYNOPSIS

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

## DESCRIPTION

Both sides of a webhook with no framework dependency: the sender signs, the receiver verifies. It replaces `yii3-webhooks`, which is frozen.

A webhook endpoint is a public URL anyone can post to, and a delivery that fails once has to be repeated without two workers sending it at the same time.

- `HmacSha256Signer` signs a length-prefixed message, so an intercepted delivery cannot be re-framed around the same signature.
- `StandardWebhooksSigner` and `StandardWebhooksVerifier` speak the [Standard Webhooks](https://www.standardwebhooks.com) format, checked against its reference PHP library in both directions.
- An endpoint holds several secrets at once, so a secret rotates without a gap.
- `ReplayGuard` with a `NonceStorage` accepts each event id once.
- Workers take deliveries with `claimReady()` under a lease. Every write answers `bool`: whether it landed or the lease was lost.
- `WebhookEndpoint` refuses credentials in the URL and loopback, private and link-local IP literals.

## EXAMPLES

The receiver verifies the raw body and gets the signed event id and time, or `null`.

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

The Standard Webhooks format is a different signer and verifier; nothing else changes.

```php
$endpoint = new WebhookEndpoint(
    url: 'https://partner.example.com/webhook',
    secret: StandardWebhooksSigner::generateSecret(), // 'whsec_<base64>'
);

$headers = (new StandardWebhooksSigner())->sign(event: $event, endpoint: $endpoint, at: $clock->now());
```

During a rotation the sender signs with both secrets and the receiver accepts either.

```php
// sender: sign with the new secret and the old one
$endpoint = new WebhookEndpoint(url: $url, secret: new WebhookSecrets('whsec_new', 'whsec_old'));

// receiver: accept either
$verified = $verifier->verify($body, $headers, new WebhookSecrets('whsec_new', 'whsec_old'));
```

Through the outbox: `outbox-webhooks-bridge` publishes recorded messages to every endpoint of their type.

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

[outbox-webhooks-examples](https://github.com/rasuvaeff/outbox-webhooks-examples) runs this in plain PHP, Symfony and Laravel, with the receiving side included.

## SEE ALSO

| Package | Role |
|---|---|
| [webhooks-pdo](/packages/webhooks-pdo)(3) | Delivery and nonce storage over plain PDO |
| [yii3-webhooks-db](/packages/yii3-webhooks-db)(3) | Delivery and nonce storage over `yiisoft/db`, with migrations |
| [webhooks-testing](/packages/webhooks-testing)(3) | Contract checks for a storage of your own |
| [outbox-webhooks-bridge](/packages/outbox-webhooks-bridge)(3) | Durable delivery through the outbox |
| [pinned-http-client](/packages/pinned-http-client)(3) | SSRF-safe client for a dispatcher |

## BUGS

There is no HTTP client: `WebhookDispatcher` is an interface, with an example implementation. The endpoint check does not resolve host names, so resolving, pinning and refusing redirects is the dispatcher's job. An endpoint URL may carry a token in its query, so it is not safe to log as it is.
