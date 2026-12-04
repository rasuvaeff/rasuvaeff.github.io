---
title: property-testing-sim
package: property-testing-sim
section: 3
layout: man
description: "Детерминированная симуляция в property-тестах: виртуальное время, разовые сбои, lease с работой «в полёте», trace в каждом контрпримере."
---

## ИМЯ

property-testing-sim — помощники для детерминированной симуляции в model-based property-тестах

## ОБЗОР

<ManInstall />

```php
final class OutboxMachine
{
    // SimClock, Faults, Trace и декоратор вокруг хранилища — в конструкторе

    #[Rule]
    public function work(): void
    {
        try {
            $this->worker->process();
        } catch (\Throwable $e) {
            $this->trace->add('worker threw: ' . $e->getMessage());
        }
    }

    #[Rule]
    public function saveFails(): void
    {
        $this->faults->arm('save'); // следующий save() упадёт один раз
    }

    #[Invariant]
    public function nothingIsLeftProcessing(): void
    {
        foreach ($this->storage->processing() as $message) {
            throw new SimulationViolation($message->id . ' stays Processing', $this->trace);
        }
    }
}
```

## ОПИСАНИЕ

Идея VOPR из TigerBeetle, уменьшенная до PHP-тестов. Систему ведёт `Gen::rules()`-машина из `property-testing-core`; пакет добавляет то, из чего состоит инцидент, — запись, упавшую один раз; воркер, не уложившийся в lease; воркер, умерший с работой на руках, — и всё берётся из seed'а свойства, так что падение воспроизводится и сжимается.

- `SimClock` — часы PSR-20, которые двигает только правило; `advanceBefore()` держит прогон внутри допущения вроде «lease переживает самую медленную попытку».
- `Faults` — разовые сбои для декоратора по интерфейсу: `FaultMode::Fail` бросает до вызова, `FailAfterWrite` выполняет его и бросает после (запись прошла, ответ потерян).
- `LeaseLedger` — что каждый воркер считает своим, от старого к новому; `grant()` возвращает ещё действующий lease другого держателя — перехват.
- `EffectLedger` считает, что дошло до внешнего мира; `Trace` и `SimulationViolation` кладут шаги в сообщение об ошибке; `Drain` проверяет живучесть после прекращения сбоев.
- Машина, её правила и декораторы остаются в тестах потребителя; пакету нужен только `psr/clock`, reflection-прокси нет намеренно.

## ПРИМЕРЫ

Два пилота нашли реальные дефекты ещё до пакета, и перенесённые на него тесты находят их снова.

```text
пакет            находка                                                  сжато до
yii3-outbox      разовый сбой записи итога оставляет сообщение             4 шагов
                 в Processing (issue #49)
yii3-webhooks    после overrun lease поздний release снимает свежий        8-9 шагов
                 lease другого воркера; устаревшая копия откатывает
                 attempts (issue #38); чисто на 20 000 прогонов,
                 пока lease соблюдаются
```

Overrun lease — не перехват; claim внутри ещё действующего lease — перехват.

```php
$leases = new LeaseLedger();
$leases->grant('job-1', 'w0', now: 0, ttl: 300);
$leases->grant('job-1', 'w1', now: 300, ttl: 300);    // null: lease w0 истёк
$leases->grant('job-1', 'w2', now: 310, ttl: 300);    // Lease воркера w1, осталось 290 с
```

## ЗАПУСКАЕМЫЕ ПРИМЕРЫ

<RunExamples pkg="property-testing-sim" />

## СМОТРИТЕ ТАКЖЕ

[property-testing-core](/ru/packages/property-testing-core), [yii3-outbox](/ru/packages/yii3-outbox)
