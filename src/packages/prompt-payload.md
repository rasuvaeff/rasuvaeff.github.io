---
title: prompt-payload
package: prompt-payload
section: 3
layout: man
description: "Structured data in an LLM prompt with fewer tokens: TOON, CSV, a Markdown table or compact JSON chosen per payload, and a strict TOON v4.4 decoder."
---

## NAME

prompt-payload — token-efficient serialization of structured data for LLM prompts

## SYNOPSIS

<ManInstall />

```php
use Rasuvaeff\PromptPayload\AutoEncoder;

$payload = (new AutoEncoder())->encode($rows);

$payload->notation; // Notation::Toon, ::Csv, ::MarkdownTable or ::CompactJson
$prompt = ($payload->formatHint === '' ? '' : $payload->formatHint . "\n") . $payload->text;

$payload->bytes;                // bytes of the block, without the hint
$payload->compactJsonBytes;     // bytes of the same value as compact JSON
$payload->vsCompactJsonPercent; // negative when smaller than compact JSON
```

## DESCRIPTION

Rows from a query or the result of a tool usually reach a prompt through `json_encode`, which repeats every key in every row and escapes non-Latin text. `AutoEncoder` writes the value in every notation that can hold it and keeps the smallest, measuring the format hint together with the block, the way they go into the prompt, so TOON does not win on small data by leaving its explanation out of the count.

- Compact JSON and TOON take any JSON-shaped value; CSV and the Markdown table only a table of strings. A valid payload always gets a result and is never larger than its compact JSON by the chosen metric.
- Every value reads back as written, or it is refused: `InvalidPayload` names the value by its JSON path, such as `$.rows[2].name`. A number is not turned into a CSV string unless `new CsvEncoder(scalarsAsText: true)` asks for it, and `AutoEncoder` never does.
- `JsonObject` keeps the keys a PHP array loses (`"0"`, `""`) and tells `{}` from `[]`.
- The TOON encoder and decoder are the package's own, spec v4.4, with no runtime dependency. The whole v4.4.0 conformance corpus runs in the test suite: 160 encode cases byte for byte, 404 decode cases exactly.
- Sizes are bytes by default; a tokenizer plugs in through `SizeMetric`. The package measures size, not how well a model reads each notation.

## EXAMPLES

Tokens of the full prompt (task, format hint, fenced block) against the same prompt with compact JSON, tiktoken `o200k_base`.

```text
dataset                               json_encode   TOON     CSV      Markdown  AutoEncoder
48 rows of numbers                    +0.0%         -37.5%   n/a      n/a       TOON
object with two tables                +0.0%         -29.3%   n/a      n/a       TOON
100 rows of English text              +0.0%         -16.4%   -25.4%   -17.6%    CSV
200 rows of Cyrillic text             +465.7%       -10.8%   -14.3%   -11.0%    CSV
5 rows of strings                     +146.8%       +38.5%   -7.3%    +5.5%     CSV
20 items with nested objects          +331.3%       +16.8%   n/a      n/a       compact JSON
```

A model that answers in TOON is read back strictly. Objects come back as `JsonObject`, arrays as lists.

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

## RUNNABLE EXAMPLES

<RunExamples pkg="prompt-payload" />

## SEE ALSO

[mcp](/packages/mcp), [yii3-mcp](/packages/yii3-mcp)

## BUGS

Answer quality across notations was not measured, only size. The decoded value of a large table takes roughly 0.7 KB per row of two cells. CSV output is meant for a model: cells starting with `=`, `+`, `-` or `@` are not neutralised against spreadsheet formulas.
