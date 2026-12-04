---
title: concurrency-limits
package: concurrency-limits
section: 3
layout: man
description: "Bulkhead, лимит которого следует за задержкой и перегрузкой: AIMD, Vegas и Gradient2 из Netflix concurrency-limits."
---

## ИМЯ

concurrency-limits — адаптивный лимит конкурентности, который следует за задержкой и перегрузкой

## ОБЗОР

<ManInstall />

```php
$bulkhead = new AdaptiveBulkhead(
    name: 'payments-api',
    algorithm: new AimdLimit(timeout: Duration::millis(300)),
    store: new ApcuAdaptiveStore(), // один лимит на хост, общий для всех воркеров FPM
    lease: Duration::seconds(30),
    isDrop: static fn(\Throwable $e): bool => $e instanceof TimeoutException,
);

$result = $bulkhead->call(static fn() => $client->charge($order));
```

## ОПИСАНИЕ

Порт Netflix concurrency-limits. Фиксированный `maxConcurrent` либо слишком мал для здоровой зависимости, либо слишком велик для деградировавшей; здесь лимит выучивается по времени вызовов и отказам. На момент публикации аналога на Packagist не было.

- `AdaptiveBulkhead` реализует интерфейс `Bulkhead` из `bulkhead`: отказ сразу, без ожидания, `BulkheadFullException`, когда слотов нет, и без изменений встаёт в `Pipeline::bulkhead()` из `resilience`.
- Три алгоритма: `AimdLimit` (по умолчанию; аддитивный рост, мультипликативное снижение), `VegasLimit` (оценка очереди относительно минимального времени вызова), `Gradient2Limit` (короткое среднее против долгого).
- Окно сэмплов закрывается после 10 вызовов и 1 с; тот, чей сэмпл его закрыл, применяет алгоритм и публикует новый лимит с проверкой версии — до трёх попыток, если гонку выиграл другой.
- Вызов, принятый `isDrop`, или переживший свою аренду — это drop; любое другое исключение ничего не пишет; отклонённые вызовы ничего не пишут.
- Три хранилища держат слоты, открытое окно и оценку вместе: `InMemoryAdaptiveStore` на процесс, `ApcuAdaptiveStore` на хост, `RedisAdaptiveStore` на кластер — один Lua-скрипт на операцию, два обращения на вызов плюс одно на закрытое окно.
- Хранилища отказывают в сторону закрытия: занятый замок APCu отклоняет вызов, ошибка Redis бросается из `call()`.
- `LoadSheddingMiddleware` (PSR-15) отвечает 503 с `Retry-After`, когда слотов нет; `LimitObserver` узнаёт о каждом изменении применяемого лимита.

## ПРИМЕРЫ

Один лимит на все хосты за общим Redis, с записью в лог при каждом изменении.

```php
$bulkhead = new AdaptiveBulkhead(
    name: 'search',
    algorithm: new VegasLimit(),
    store: new RedisAdaptiveStore(new PhpRedisScriptRunner($redis)), // или PredisScriptRunner
    lease: Duration::seconds(10),
    observer: new class($logger) implements LimitObserver {
        public function __construct(private LoggerInterface $logger) {}

        public function limitChanged(string $name, int $previous, int $current): void
        {
            $this->logger->info("{$name}: limit {$previous} -> {$current}");
        }
    },
);
```

Сброс нагрузки на входе приложения.

```php
$middleware = new LoadSheddingMiddleware($bulkhead, $responseFactory, retryAfterSeconds: 2);
// слотов нет -> 503 Service Unavailable, Retry-After: 2
// обработчик, вернувший ответ 5xx, — успешный вызов, а не drop
```

Где останавливаются три алгоритма на симулированной зависимости: 40 воркеров, 10 мс на вызов, таймаут 50 мс (`examples/overload.php`).

```text
фаза, 100 окон          AIMD   Vegas   Gradient2
40 воркеров             120      44          71
сбой: 10 воркеров        51      16          27
снова 40 воркеров       151      45         101
```

## ЗАПУСКАЕМЫЕ ПРИМЕРЫ

<RunExamples pkg="concurrency-limits" />
