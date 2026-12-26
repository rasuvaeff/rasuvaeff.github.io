---
title: idempotency
package: idempotency
section: 3
layout: man
description: "Idempotency-key PSR-15 middleware that stops duplicate POST, PUT and PATCH processing."
---

## NAME

idempotency — idempotency-key PSR-15 middleware that stops duplicate POST, PUT and PATCH processing

## SYNOPSIS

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

## DESCRIPTION

PSR-15 middleware for `Idempotency-Key` with no framework dependency. The same key and body run the handler once. In a Yii3 application, `yii3-idempotency` wires it from `params`.

Retried or double-submitted requests run the handler twice. Without caller scoping, one client could also replay or lock out another client's key.

- Same key and same payload replays the stored response with `Idempotency-Replay: true`.
- Same key and a different payload answers `422`; an in-flight duplicate answers `409`.
- A malformed key, or one the extractor requires and the request lacks, answers `400`.
- The fingerprint covers method, path, query and body.
- `scopeResolver` is required: keys are namespaced per caller.
- 2xx responses are cached by default; other statuses release the claim. `cacheableRedirectStatuses` adds `303` for Post/Redirect/Get forms.
- A thrown failure is cached only when a renderer is set and its class is declared as `Domain`. A lost connection stays retryable.
- `Set-Cookie`, `Date` and hop-by-hop headers are never captured.

## DEMO

[Press “Pay” twice](/demo/double-pay): the same two clicks with and without the package, on real PHP in your browser.

## EXAMPLES

Declares which failures are a final answer, so a declined payment is replayed and not charged again.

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

Stores and replays a 303 redirect, so a double-submitted form does not run the handler twice.

```php
$middleware = new IdempotencyMiddleware(
    // ... keyExtractor, storage, responseFactory, clock, scopeResolver ...
    cacheableRedirectStatuses: [303],
);
```

Scopes keys by caller and endpoint, so identical keys never collide.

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

## SEE ALSO

| Package | Role |
|---|---|
| [idempotency-pdo](/packages/idempotency-pdo)(3) | Storage over plain PDO: SQLite, MySQL, MariaDB, PostgreSQL |
| [idempotency-redis](/packages/idempotency-redis)(3) | Redis and Valkey storage on Lua scripts |
| [idempotency-testing](/packages/idempotency-testing)(3) | Contract checks for a storage of your own |
| [yii3-idempotency](/packages/yii3-idempotency)(3) | Yii3 wiring of the middleware |
| [yii3-idempotency-db](/packages/yii3-idempotency-db)(3) | Storage over `yiisoft/db`, with migrations |
| [yii3-idempotency-redis](/packages/yii3-idempotency-redis)(3) | Yii3 wiring of the Redis storage |

## BUGS

Anonymous callers share one namespace, so do not put caller-private data behind an anonymous idempotent endpoint. `SharedKeyspaceScopeResolver` is a documented opt-out, safe only for a single principal. A renderer without declared classes caches nothing.
