---
title: prompt-payload
package: prompt-payload
section: 3
layout: man
description: "Структурированные данные в LLM-промпте с меньшим числом токенов: TOON, CSV, Markdown-таблица или compact JSON под каждое значение и строгий декодер TOON v4.4."
---

## ИМЯ

prompt-payload — компактная сериализация структурированных данных для LLM-промптов

## ОБЗОР

<ManInstall />

```php
use Rasuvaeff\PromptPayload\AutoEncoder;

$payload = (new AutoEncoder())->encode($rows);

$payload->notation; // Notation::Toon, ::Csv, ::MarkdownTable или ::CompactJson
$prompt = ($payload->formatHint === '' ? '' : $payload->formatHint . "\n") . $payload->text;

$payload->bytes;                // байты блока, без пояснения
$payload->compactJsonBytes;     // байты того же значения в compact JSON
$payload->vsCompactJsonPercent; // отрицательный, если меньше compact JSON
```

## ОПИСАНИЕ

Строки запроса или ответ инструмента обычно попадают в промпт через `json_encode`, который повторяет каждый ключ в каждой строке и экранирует нелатинский текст. `AutoEncoder` записывает значение во всех нотациях, которые могут его вместить, и оставляет самую короткую. Пояснение формата измеряется вместе с блоком, так, как они попадают в промпт, поэтому TOON не выигрывает на маленьких данных за счёт неучтённого пояснения.

- Compact JSON и TOON принимают любое значение в форме JSON; CSV и Markdown-таблица — только таблицу строк. Валидное значение всегда получает результат и по выбранной метрике никогда не больше своего compact JSON.
- Каждое значение читается обратно так, как записано, или отклоняется: `InvalidPayload` называет его JSON-путём, например `$.rows[2].name`. Число не превращается в строку CSV, пока об этом не попросит `new CsvEncoder(scalarsAsText: true)`; `AutoEncoder` этого не делает никогда.
- `JsonObject` хранит ключи, которые PHP-массив теряет (`"0"`, `""`), и отличает `{}` от `[]`.
- Кодер и декодер TOON собственные, спека v4.4, runtime-зависимостей нет. В тестах идёт весь conformance-корпус v4.4.0: 160 кейсов кодирования побайтно, 404 кейса декодирования точно.
- Размер по умолчанию в байтах; токенизатор подключается через `SizeMetric`. Пакет измеряет размер, а не то, как модель читает каждую нотацию.

## ПРИМЕРЫ

Токены полного промпта (задача, пояснение формата, блок) против того же промпта с compact JSON, tiktoken `o200k_base`.

```text
датасет                               json_encode   TOON     CSV      Markdown  AutoEncoder
48 строк чисел                        +0.0%         -37.5%   n/a      n/a       TOON
объект с двумя таблицами              +0.0%         -29.3%   n/a      n/a       TOON
100 строк английского текста          +0.0%         -16.4%   -25.4%   -17.6%    CSV
200 строк кириллицы                   +465.7%       -10.8%   -14.3%   -11.0%    CSV
5 строк со строками                   +146.8%       +38.5%   -7.3%    +5.5%     CSV
20 элементов с вложенными объектами   +331.3%       +16.8%   n/a      n/a       compact JSON
```

Ответ модели в TOON читается строго. Объекты возвращаются как `JsonObject`, массивы — как списки.

```php
use Rasuvaeff\PromptPayload\InvalidToon;
use Rasuvaeff\PromptPayload\ToonDecoder;

$value = (new ToonDecoder())->decode("users[2]{id,name}:\n  1,Ann\n  2,Bob");

try {
    (new ToonDecoder())->decode("items[3]: a,b");
} catch (InvalidToon $e) {
    $e->toonLine; // 1
    $e->reason;   // 'header declares 3, found 2'
}
```

## ЗАПУСКАЕМЫЕ ПРИМЕРЫ

<RunExamples pkg="prompt-payload" />

## СМОТРИТЕ ТАКЖЕ

[mcp](/ru/packages/mcp), [yii3-mcp](/ru/packages/yii3-mcp)

## ОШИБКИ

Качество ответов на разных нотациях не измерялось, только размер. Декодированное значение большой таблицы занимает примерно 0,7 КБ на строку из двух ячеек. CSV рассчитан на модель: ячейки, начинающиеся с `=`, `+`, `-` или `@`, не обезвреживаются от формул табличных редакторов.
