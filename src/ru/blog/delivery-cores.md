---
title: "Три ядра доставки на 1.0: что нашлось перед заморозкой API"
description: "Outbox, webhooks и idempotency сняли с себя имя Yii3, стали ядрами без привязки к фреймворку и 25 декабря 2026 года вышли как 1.0.0. Просмотр API перед заморозкой, наборы проверок контракта, где каждая проверка доказана намеренным дефектом, и то, что MySQL и MariaDB делали с уже опубликованными хранилищами."
date: 2026-12-26
outline: [2, 3]
figures:
  - ["3", "ядра на 1.0"]
  - ["18", "релизов за день"]
  - ["128", "сценариев"]
  - ["245", "намеренных дефектов"]
---

25 декабря я поставил тег 1.0.0 на три библиотеки: [outbox](/ru/packages/outbox), [webhooks](/ru/packages/webhooks) и [idempotency](/ru/packages/idempotency). 1.0 — это обещание, что сигнатуры больше не меняются. Поэтому перед тегами три публичных API были прочитаны ещё раз, с одним вопросом к каждому методу: будет ли исправление потом стоить мажора? В тот же день за ядрами вышли пятнадцать зависимых пакетов, всего 18 релизов.

Вот связка, которую рекомендует README моста между outbox и вебхуками:

```php fragment
$processor = new Processor(
    storage: $outboxStorage,
    publisher: $publisher,
    retryPolicy: $policy,
    clock: $clock,
    types: $endpointProvider->configuredTypes(),
);
```

`configuredTypes()` перечисляет типы сообщений, у которых есть хотя бы один адрес для вебхука, чтобы процессор на общем outbox забирал только свои сообщения. До 1.0 пустой `types` означал «все типы». Как только список оказывался пустым, ограничение превращалось в свою противоположность: процессор забирал весь outbox, издатель не находил для этих сообщений ни одного адреса, считал их доставленными, и они исчезали. В журнале об этом не было ни строчки. README об этом знал: он советовал пропускать проход, а не передавать процессору пустой список.

В 1.0 `null` означает все типы, а пустой список — ни одного. Этот пост о просмотре, из которого выросла эта правка, о наборах проверок, вышедших рядом с ядрами, и о том, что сказали четыре настоящие базы данных.

## Имя было неверным

До 24 декабря эти библиотеки назывались `yii3-outbox`, `yii3-webhooks` и `yii3-idempotency`. Ни одна из них не зависела от Yii. Outbox требует `psr/clock` и `psr/log`, webhooks — только `psr/clock`, idempotency — `psr/clock` и интерфейсы PSR для HTTP-сообщений, фабрик и middleware. Имя говорило всем, кто не на Yii3, что пакет не для них, и это была неправда.

Код переехал в новые пакеты, пространство имён потеряло приставку `Yii3`. Псевдонимов классов нет, а новые outbox и webhooks объявляют `conflict` со старыми пакетами, так что поставить оба рядом нельзя. `yii3-outbox`, `yii3-webhooks` и `yii3-outbox-webhooks-bridge` заморожены и помечены на Packagist как abandoned с указанием замены. `yii3-idempotency` остаётся: теперь это конфигурация Yii3 поверх нейтрального middleware.

От нейтрального ядра мало толку, пока единственное SQL-хранилище написано на `yiisoft/db`. Поэтому каждое ядро получило хранилище на чистом PDO и набор проверок для тех, кто пишет своё:

| | outbox | webhooks | idempotency |
|---|---|---|---|
| Ядро, 1.0.0 | [outbox](/ru/packages/outbox) | [webhooks](/ru/packages/webhooks) | [idempotency](/ru/packages/idempotency) |
| Хранилище на чистом PDO | [outbox-pdo](/ru/packages/outbox-pdo) | [webhooks-pdo](/ru/packages/webhooks-pdo) | [idempotency-pdo](/ru/packages/idempotency-pdo) |
| Другие хранилища | [yii3-outbox-db](/ru/packages/yii3-outbox-db) | [yii3-webhooks-db](/ru/packages/yii3-webhooks-db) | [idempotency-redis](/ru/packages/idempotency-redis), [yii3-idempotency-db](/ru/packages/yii3-idempotency-db) |
| Проверки контракта | [outbox-testing](/ru/packages/outbox-testing) | [webhooks-testing](/ru/packages/webhooks-testing) | [idempotency-testing](/ru/packages/idempotency-testing) |

Хранилища на PDO работают на SQLite, MySQL, MariaDB и PostgreSQL. [outbox-webhooks-bridge](/ru/packages/outbox-webhooks-bridge) соединяет первые две колонки: сообщение из outbox уходит подписанным вебхуком. А `webhooks` научился формату [Standard Webhooks](https://www.standardwebhooks.com): он сверен с тестовым вектором спецификации и с библиотекой `standard-webhooks/standard-webhooks` в обе стороны, так что принимающая сторона может быть написана на любом языке.

## Прочитать API, пока он не замёрз

По одному проходу на ядро: публичные классы и интерфейсы, сигнатуры, имена, значения по умолчанию, исключения. Три прохода были независимыми, их делали агенты; главные находки перепроверены по коду, а решение по каждому пункту принимал я. Получилось 22 находки. Пять — тексты: docblock про «поведение до 2.0» в пакете версии 0.1, README, который называл хранилище для Yii единственным. Пять намеренно оставлены как есть. Двенадцать меняют код, а после 1.0 такие правки стоят мажора. О четырёх из них стоит рассказать.

### Сигнатура, которой некуда расти

Хранилище решает, какие сообщения готовы к следующей попытке. Ему передавали один порог:

```php fragment
// before
$storage->claimReady($policy->readyThreshold($now), $policy->getMaxAttempts(), $types, $limit);

// after
$storage->claimReady($now, $policy->readyThresholds($now), $policy->getMaxAttempts(), $types, $limit);
```

Один порог выражает одну фиксированную задержку. Задержка, растущая с числом попыток, потребовала бы другой сигнатуры: мажор ядра и каждого хранилища, моего и чужого. Теперь хранилище получает карту «число попыток → порог». У встроенной `RetryPolicy` задержка по-прежнему одна, и карта состоит из одной записи, так что для `Processor` сегодня ничего не меняется. Место оставлено на тот день, когда изменится.

Второй появившийся аргумент, `$now`, закрывает менее заметную щель. Раньше хранилище ставило время захвата по собственным часам, а пороги приходили по часам вызывающего. Теперь то и другое измеряется одними часами, а хранилище в памяти часов не принимает вовсе.

### Любое исключение считалось бизнес-результатом

Middleware идемпотентности умеет кешировать сбой. Если платёж отклонён, повтор с тем же ключом должен получить тот же ответ, а не запустить обработчик ещё раз. Для этого ему передают рендерер. При настроенном рендерере классификатор по умолчанию считал доменным сбоем любое `\Exception`. Потерянное соединение с базой рендерилось, сохранялось и отдавалось до истечения записи: клиент повторял запрос с тем же ключом, для чего ключ и нужен, и получал обратно аварию.

В 1.0 сбой считается доменным, только когда его класс объявлен. Middleware получает рендерер и список классов, которые можно кешировать:

```php
use Rasuvaeff\Idempotency\DefaultFailureClassifier;
use Rasuvaeff\Idempotency\FailureKind;
use Rasuvaeff\Idempotency\IdempotencyMiddleware;

$middleware = new IdempotencyMiddleware(
    keyExtractor: new HeaderIdempotencyKeyExtractor(),
    storage: $storage,
    responseFactory: $responseFactory,
    clock: $clock,
    scopeResolver: new RequestAttributeScopeResolver(attribute: 'user'),
    domainFailureRenderer: $renderer,
    failureClassifier: new DefaultFailureClassifier([
        PaymentDeclined::class => FailureKind::Domain,
        InsufficientFunds::class => FailureKind::Domain,
    ]),
);
```

Это единственная правка, которая меняет поведение без ошибки. Пока классы не объявлены, ничего не кешируется, и повтор запускает обработчик снова. Поэтому в руководстве по обновлению она стоит первой.

### Отсутствующее поле было исключением

У обработчиков очередей ключ лежит в теле сообщения, и по умолчанию он обязателен. Запрос без этого поля вылетал из middleware исключением `MissingKeyException`, хотя README обещал обратное. Клиент мог получить необработанное исключение, просто не прислав поле. Теперь на такой запрос приходит 400 с тем же JSON в теле, что и у остальных ошибок middleware.

### Id, который нельзя было проверить

Id события вебхука уходит в HTTP-заголовке, входит в подписанное сообщение и служит получателю защитой от повторов. Он не проверялся вообще. Перевод строки в нём обрывал заголовок. Пробел по краю отправитель подписывал, а по дороге его обрезали, так что такая доставка не проходила проверку никогда, а отправитель не видел ни одной ошибки. Теперь `WebhookEvent` принимает от 1 до 255 печатных символов ASCII без пробелов по краям. Hex-идентификаторов, UUID, ULID и id вида `order.created:42` это не касается.

### Остальное коротко

| Правка | Почему нельзя было отложить |
|---|---|
| `save()`, `markDelivered()` и `markFailed()` хранилища доставок возвращают `bool` | Запись под перехваченным lease они отбрасывали всегда, но никому об этом не говорили. Теперь воркер видит, что вебхук может быть доставлен дважды |
| `saveBatch()` отвергает повторный id исключением `DuplicateMessageException` | Контракт говорил, что пакетная запись ничего не заменяет. Хранилище в памяти молча заменяло, и тест, зелёный на нём, падал на базе данных |
| У `RequestAttributeScopeResolver` нет атрибута по умолчанию | При неверном имени все клиенты становились анонимными и делили одно пространство ключей |

## Проверка обязана уметь падать

Набор проверок контракта — это список именованных сценариев. Каждый получает фабрику пустого хранилища и бросает исключение, если хранилище отвечает не так, как рассчитывает ядро. Тестовый фреймворк не нужен, сценарии отдаются в data provider:

```php
use Psr\Clock\ClockInterface;
use Rasuvaeff\OutboxTesting\ManageableStorageScenario;
use Rasuvaeff\OutboxTesting\StorageContract;
use Rasuvaeff\OutboxTesting\StorageScenario;
use Testo\Assert\ExpectNoAssertions;
use Testo\Data\DataProvider;
use Testo\Test;

#[Test]
final class MyStorageContractTest
{
    #[ExpectNoAssertions]
    #[DataProvider('scenarios')]
    public function meetsTheContract(StorageScenario|ManageableStorageScenario $scenario): void
    {
        $scenario->run(fn (ClockInterface $clock): MyStorage => new MyStorage($this->emptyDatabase(), $clock));
    }

    public static function scenarios(): iterable
    {
        foreach ([...StorageContract::scenarios(), ...StorageContract::manageableScenarios()] as $name => $scenario) {
            yield $name => [$scenario];
        }
    }
}
```

Слабое место такого набора — проверка, которая не может упасть. Она выглядит как покрытие, проходит на любом хранилище и ни от чего не защищает. Поэтому у трёх пакетов одно общее правило: **каждой проверке нужен дефект, на котором она срабатывает.**

В тестах каждого пакета лежит второе хранилище, которое соблюдает контракт, пока в нём не включён дефект: 92 дефекта в `outbox-testing`, 96 в `webhooks-testing`, 57 в `idempotency-testing`. В `outbox-testing` оно намеренно написано независимо от `InMemoryStorage` ядра — как второе мнение о том, что значит контракт. Тест прогоняет каждый сценарий на каждом дефекте и утверждает две вещи: ни один дефект не остался незамеченным и не осталось сценария, который не срабатывает ни на чём. Вся матрица закреплена в `tests/fixtures/defect-reports.json`: каждый дефект, сценарии, которые на нём падают, и сообщение каждого. Четыре записи из 92 в `outbox-testing`, по одному сценарию из каждой:

| Дефект | Сценарий, который на нём падает | Что сообщает сценарий |
|---|---|---|
| `SaveTruncatesPayload` | a payload larger than 64 KiB is kept whole | `getById() after save() of a large payload, payload: expected a string of 96000 bytes, got a string of 65535 bytes` |
| `ClaimStampedByOwnClock` | findStaleClaims lists claims older than the threshold | `findStaleClaims() after both claims: expected ["m-late","m-early"], got []` |
| `ClaimTypesIgnoreCase` | the type filter tells apart types that differ only in case | `claimReady() filtered by "order.paid" with an "Order.Paid" message pending: expected ["m-lower"], got ["m-upper","m-lower"]` |
| `ClaimTakesTheFirstThreshold` | claimReady takes the threshold of a message from its attempt count | `claimReady() when only the threshold for one attempt has passed: expected ["m-after-1"], got ["m-after-1","m-after-2","m-after-4"]` |

Когда меняется сценарий или дефект, файл пересоздаётся, а разницу читают. Сценарий, который перестал замечать дефект, виден там и больше нигде.

| Набор | Сценариев | Дефектов |
|---|---|---|
| [outbox-testing](/ru/packages/outbox-testing) 0.3.0 | 43 | 92 |
| [webhooks-testing](/ru/packages/webhooks-testing) 0.2.0 | 48 | 96 |
| [idempotency-testing](/ru/packages/idempotency-testing) 0.3.0 | 37 | 57 |

Две детали пришли прямо из просмотра API. Часы, которые сценарий передаёт фабрике, намеренно неверны и спешат на недели: хранилище, которое по-прежнему ставит время захвата по своим часам, не проходит сценарии про устаревшие захваты — это `ClaimStampedByOwnClock` выше. И сценарии передают в `claimReady()` карту из нескольких записей, причём не по порядку ключей. Хранилище, которое читает только одну запись, прошло бы всё, что с ним сегодня делает `Processor`, и сломалось бы в день, когда появится растущая задержка: это `ClaimTakesTheFirstThreshold`.

Чего наборы не проверяют — два процесса, захватывающие одновременно. Это остаётся интеграционным тестам самого хранилища.

## Что сказали базы данных

Каждое хранилище в базе данных прогоняет свой набор на четырёх серверах: SQLite, MySQL, MariaDB и PostgreSQL. Два дефекта жили в уже опубликованных пакетах, ещё два пойманы на выходе.

**Id, отличающиеся только регистром, были одним id.** В MySQL и MariaDB `VARCHAR` сравнивается по collation сервера, а collation по умолчанию не различает регистр и диакритику. В outbox второй `save()` с id `mail:7` молча перезаписывал сообщение `Mail:7`; захват по типу `order.created` выдавал и `Order.Created`; `deleteByAggregate(['user:1'])` удалял сообщения `User:1`. В хранилище идемпотентности на запрос с ключом `order-1` приходил ответ, сохранённый под `Order-1`. Под ударом были только значения, которые выбирает приложение: id, которые outbox создаёт сам, — hex в нижнем регистре. PostgreSQL и SQLite всегда сравнивали байты. Исправление — миграция на `VARBINARY` в [yii3-outbox-db](/ru/packages/yii3-outbox-db) 3.1.0, [yii3-webhooks-db](/ru/packages/yii3-webhooks-db) 5.1.0 и [yii3-idempotency-db](/ru/packages/yii3-idempotency-db) 4.1.0. Бинарный collation не подошёл бы: ни один не называется на обоих серверах одинаково. В наборах появились сценарии на точное сравнение, и хранилище на такой таблице их теперь не проходит.

**Значения больше 64 КБ.** Колонка `TEXT` в MySQL и MariaDB вмещает 65 535 байт. Issue про payload в outbox был открыт с 24 сентября и исходил из того, что строгий режим превратит переполнение в ошибку. В MySQL так и есть. В MariaDB payload молча обрезался, строгий режим не помогал: в базе оставалась длина по модулю 65 536. В [yii3-settings-db](/ru/packages/yii3-settings-db) значение в 70 000 байт сохранялось как 4 464. В хранилище идемпотентности ответ больше предела уходил клиенту, но не сохранялся, и повтор после истечения захвата запускал обработчик ещё раз. С 23 декабря эти колонки — `LONGTEXT` (yii3-outbox-db 2.7.0, yii3-idempotency-db 3.2.0, yii3-settings-db 2.3.0), а `SaveTruncatesPayload` выше — тот же сбой, оставленный как дефект, который набор обязан ловить.

**Изменённые строки — не найденные строки.** Когда `save()` начал возвращать `bool`, хранилище стало отвечать, прошла ли запись, по числу строк. Воркер сохраняет доставку, которую держит, и в строке ничего не меняется: MySQL и MariaDB отвечают нулём, потому что считают изменённые строки, а не найденные. Этот ноль читался бы как «ваш lease перехвачен». Новый сценарий упал на MySQL и MariaDB и прошёл на PostgreSQL и SQLite; теперь при нулевом счётчике оба хранилища проверяют lease отдельным запросом. Это в релиз не попало.

**Один плохой id остановил бы каждый батч.** Четвёртый дефект — следствие самого просмотра. `webhooks` 1.0 проверяет id события; outbox принимает любой непустой; мост превращает второе в первое. Без правки одно сообщение outbox с неподходящим id бросало бы исключение посреди батча и обрывало его на каждом проходе, пока у сообщения не кончились бы попытки. В [outbox-webhooks-bridge](/ru/packages/outbox-webhooks-bridge) 0.3.0 такое сообщение сразу становится `Failed`, а остальной батч доставляется.

## Что пошло не так

**Минор, который не был минором.** Мой план волны отводил хранилищам для Yii минорные версии: их собственный API не меняется, меняется только ограничение на ядро. Для хранилища это неверно. Оно реализует интерфейс ядра публично, поэтому `claimReady()` поменялся вместе с ним. [yii3-outbox-db](/ru/packages/yii3-outbox-db) был подготовлен как 3.2.0, проверка обратной совместимости его не пропустила, и он вышел как 4.0.0. [yii3-webhooks-db](/ru/packages/yii3-webhooks-db) по той же причине стал 6.0.0 вместо 5.2.0. Для этого проверка и существует.

**README обещал то, чего код не делал.** Документация `yii3-idempotency` говорила, что для кеширования доменных сбоев достаточно привязать `DomainFailureRenderer` в контейнере. Это никогда ничего не делало. Релиз 3.1.0 так и пишет и показывает привязку, которая работает.

**Минор, который несёт поведение.** `yii3-idempotency` 3.1.0 не меняет ничего в собственном API, но приносит middleware из ядра 1.0, и три его ответа изменились. Я оставил это минором, а изменения вынес в начало руководства по обновлению. Правила на этот случай нет — это моё решение.

**Порог, который падает случайно.** Property-тест в демо-магазине требовал одну ветку минимум в 20% из 200 прогонов. Ветка — один переход из четырёх, около 25%, и примерно раз в двадцать запусков набора её доля опускается ниже 20%. В день релиза тест упал дважды: локально на 19,5% и в `master` на 19,0%, где перезапуск прошёл. Порог нужен, чтобы доказать, что ветка достигается, а не чтобы закрепить её долю. Теперь он 10%.

## Где это работает

[outbox-webhooks-examples](https://github.com/rasuvaeff/outbox-webhooks-examples) — одно и то же маленькое приложение три раза: на чистом PHP с PDO, на Symfony с Doctrine DBAL и на Laravel. Оно оформляет заказ, записывает событие в той же транзакции, а воркер доставляет его партнёру подписанным вебхуком, пока партнёр отвечает 503 на первые два запроса:

```text
3. The worker while the partner is down
    published: 0, failed: 2
  ok   both messages are still pending, both attempts are on record

4. The worker again, before the retry delay has passed
    published: 0, failed: 0

5. The worker after the delay, the partner is back
    published: 2, failed: 0
  ok   the outbox is drained
```

CI запускает все три на PHP 8.3 и 8.5. В репозитории нет lock-файлов, и сборка идёт ещё и раз в неделю, поэтому релиз любого пакета, ломающий пример, будет виден там.

[ecosystem-sandbox](https://github.com/rasuvaeff/ecosystem-sandbox), демо-магазин на Yii3, перевёл десять пакетов на новые версии правкой одних `composer.json` и `composer.lock`. Приложение за [ЦСКА.IN](/ru/blog/cska-in) в тот же день вышло в прод на стеке 1.0.

## Попробовать

```bash
composer require rasuvaeff/outbox rasuvaeff/outbox-pdo
composer require rasuvaeff/webhooks rasuvaeff/webhooks-pdo
composer require rasuvaeff/idempotency rasuvaeff/idempotency-pdo
```

Тем, кто переходит с пакетов `yii3-*`: у каждого ядра есть `UPGRADE.md` — пространство имён, изменения контракта, миграция данных не нужна. Тем, кто пишет своё хранилище: начинать стоит с набора проверок, а не с интерфейса.

1.0 — только ядра. Хранилищам на PDO и наборам проверок несколько дней, а мост только что поменял интерфейс; они остаются на 0.x, пока их API не устоится.
