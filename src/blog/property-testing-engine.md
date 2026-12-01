---
title: "property-testing: a PHP engine whose counterexamples you can trust"
description: "How the engine behind the property-testing family generates, shrinks and remembers failing inputs — and the bugs in each of those steps that shaped how it works today."
date: 2026-12-01
outline: [2, 3]
figures:
  - ["5", "packages"]
  - ["56", "of my packages use it"]
  - ["98%", "engine MSI"]
  - ["2", "test frameworks"]
---

A property test does not check one input. It states a rule — "chunks joined back give the input", "decode undoes encode" — and lets the engine look for an input that breaks it. When one is found, the engine shrinks it to the smallest input that still fails, and that small input is what you read in the test output.

[property-testing](/packages/property-testing-core) is my engine for PHP. It is a family of five packages: `property-testing-core` with the engine itself, the adapters `property-testing-testo` and `property-testing-phpunit`, `property-testing-names` with generators of people's names, and `property-testing-openapi` that builds requests from an OpenAPI document. 56 of my other published packages use it in their test suites.

Here is a function with a bug and a property that finds it:

```php fragment
/**
 * @param list<int> $items
 * @return list<list<int>>
 */
public static function chunk(array $items, int $size): array
{
    $chunks = [];

    for ($i = 0; $i + $size <= count($items); $i += $size) {
        $chunks[] = array_slice($items, $i, $size);
    }

    return $chunks;
}
```

```php fragment
/**
 * @param list<int> $items
 * @param int<1, 10> $size
 */
#[Property(auto: true)]
public function chunksJoinBackIntoTheInput(array $items, int $size): void
{
    Assert::same(array_merge(...Chunker::chunk($items, $size)), $items);
}
```

There is no generator in the test: `auto: true` builds them from the docblock types. This is the real output of a run with `PROPERTY_SEED=30`:

```text
Property falsified after 2 successful run(s); seed=30
  Original: items=[-8766113064993564105, -9223372036854775808, 7425069888539223886, -1, 8528133983546679277, -8732239185098562357, -9223372036854775808, -2287512295662689416, … +2 more], size=8
  Shrunk:   items=[0], size=2 (9 shrink step(s), 22 trial(s))
  Failure:  Failed assertion that `array(0)` is the same as `array(1)`: expected `array(1)`, got `array(0)`.
```

The third input broke the rule: ten numbers and a chunk of eight, so the last two numbers were lost. Nobody wants to debug that list. Nine shrink steps and 22 trials later it is `items=[0], size=2`: one element and a chunk bigger than the list — the tail is lost. The bug is visible without opening a debugger.

`PHP_INT_MIN` twice and `-1` in the original are not luck either: the generator returns boundary values more often than a uniform draw would.

## Why property tests at all

In PHP property tests are still rare. Most test suites I read, my own old ones included, are lists of examples: this input, that output. An example checks exactly what its author thought of. A property states a rule, and the engine looks for the inputs the author did not think of: `PHP_INT_MIN`, an empty list, a string with a trailing newline.

What they found in my own packages:

- [openapi-contract](/packages/openapi-contract) validates HTTP requests and responses against an OpenAPI document. Its sibling [property-testing-openapi](/packages/property-testing-openapi) builds requests from the same document and knows by construction which of them must pass. When the validator moved `multipleOf` to decimal arithmetic, the generator still used the old float rule, and a differential between the two found that they disagreed on 4670 of the integers in ±100000 for `multipleOf: 0.7` (openapi-contract #154). The rule is now exported as `SchemaCheck::isMultipleOf()`, so there is one copy of it.
- A generated case with `multipleOf: 0.1` was green locally and red in CI. The JSON Schema library under the validator decided `multipleOf` one way when the `bcmath` extension was loaded and another way when it was not; the CI runner has it, the local `composer:2` image does not (#151). The validator now decides it with its own decimal arithmetic.
- The same generated traffic found the one disagreement between openapi-contract and `league/openapi-psr7-validator`: whether a header value is percent-decoded.

None of these inputs would have been in a list of examples: nobody writes a test for the 4670th integer.

Where a property fits:

| Rule | Example |
|---|---|
| Round-trip | `decode(encode($x)) === $x` |
| Invariant | a retry delay never exceeds its cap, whatever the attempt number |
| Model | a payment ledger behaves like a simple model of the money a provider allows |
| Differential | two implementations of one decision agree |

Why are they rare, then? My guess: a random test without shrinking and without a reproducible seed is worse than no test. It fails once on a list of 19-digit numbers, passes on the next run, and nobody can say what happened. The work of an engine is to make the failure small, the same and repeatable.

---

This post is not a guide to writing such tests ([the documentation](https://rasuvaeff.github.io/property-testing-core/) is). It is about what happens inside the engine between "the property failed" and the lines above, and about the bugs in each step that decided how it works now. Every section is one of those steps.

---

## One engine, no environment

The engine started as a single package, `rasuvaeff/property-testing` 2.x, which only worked under [Testo](https://php-testo.github.io). In August 2026 it was split: the engine went to `-core`, which knows nothing about test frameworks, and the Testo attribute and the PHPUnit trait became thin adapters over it.

The rule of the split is that the engine reads no environment, prints nothing and never exits. `PROPERTY_RUNS`, `PROPERTY_SEED` and `PROPERTY_DB` are read by the adapter; the engine gets a ready configuration and returns a result object. The rule came from a real bug: an early `FilesystemCorpus::fromEnv()` took whatever was in the variable and created a directory with that name, so a Redis DSN became a directory called `redis:/host:port`. Now the core has parsers that take a string but no code that calls `getenv()`.

The adapters print the same lines from one implementation in the core, and a change to the engine has to pass both adapters' test suites. The core CI has an `Adapter contract suite (testo|phpunit)` job that installs the current checkout of the core into each adapter and runs its tests. The exact order of events and the format of messages are fixed there, so a change that reorders an event is green in the core and red in that job.

## A run in four phases

`PropertyRunner::run()` goes through four phases, and every one of them can end the run with a failure:

| Phase | What it runs |
|---|---|
| Examples | Fixed inputs from the `<method>Examples()` method, before anything random |
| Corpus | Inputs that failed in earlier runs, from the regression corpus |
| Random | Generated inputs; or the whole domain, when it is finite and small enough (`exhaustive: true`) |
| Search | Optional targeted search that steers generation towards a score the property reports |

The order is deliberate. Known cases go first, so a regression that is already written down fails in a deterministic way and does not depend on the random phase finding it again. The corpus goes before the random phase for the same reason.

## Shrinking built into the generator

Every generator returns not a bare value but a `Shrinkable` — the value plus a lazy tree of smaller variants:

```php fragment
final readonly class Shrinkable
{
    /**
     * @param TValue $value
     * @param Closure(): iterable<self<TValue>> $shrinks
     */
    private function __construct(
        public mixed $value,
        private Closure $shrinks,
    ) {}
}
```

When the property fails, the runner walks the tree: it tries a child, and if the child still fails, continues from it. The children are built lazily, so a passing run pays nothing for the tree.

The tree is built at generation time, so `Gen::map()` needs no inverse function. If an e-mail is built from a string with `map`, the engine shrinks the string and applies the same `map` again. The same holds for `flatMap`: it captures one extra seed when it generates a value, so the dependent value can be generated again for every shrink candidate.

Two invariants keep shrinking finite: every branch of the tree is finite, and no candidate equals its parent. The runner also skips a candidate whose value equals the current one.

### Dependent draws

`Gen::composite()` makes several dependent draws in one generator: first `min`, then `max` above `min`. The first version replayed the later draws by position, and when shrinking made `min` smaller, `max` stayed a value from the old range. The minimum it reported was `[0, 53]` where `[0, 5]` was possible.

Now each position has its own random stream derived from one seed (`crc32($seed . '/' . $position)`). A shrink candidate replays the draws before the changed one and draws the rest again. A draw whose generator did not change gets the same value, and a draw whose range changed is drawn again inside the new range.

## Shrinking that stays on the same bug

Up to version 1.0 a shrink candidate was accepted if it failed. That sounds correct until the code has two bugs. Here is a sort with two:

```php fragment
/**
 * @param list<int> $items
 * @return list<int>
 */
public static function sort(array $items): array
{
    if (count($items) < 2) {
        return [];
    }

    usort($items, static fn(int $a, int $b): int => abs($a) <=> abs($b));

    return $items;
}
```

A short list is lost instead of returned, and the comparison uses `abs()`. The property checks both the count and the order:

```php fragment
/**
 * @param list<int<-100, 100>> $items
 */
#[Property(auto: true)]
public function sortKeepsElementsInOrder(array $items): void
{
    $sorted = Sorter::sort($items);

    Assert::same(count($sorted), count($items));
    for ($i = 1; $i < count($sorted); $i++) {
        Assert::true($sorted[$i - 1] <= $sorted[$i]);
    }
}
```

The same property with the same seed on core 1.0.0:

```text
Property falsified after 1 successful run(s); seed=1
  Original: items=[-14, 51, -53]
  Shrunk:   items=[0] (3 shrink step(s), 7 trial(s))
  Failure:  Failed assertion that `0` is the same as `1`: expected `1`, got `0`.
```

And on 1.6.1:

```text
Property falsified after 1 successful run(s); seed=1
  Original: items=[-14, 51, -53]
  Shrunk:   items=[0, -1] (8 shrink step(s), 40 trial(s))
  Failure:  Failed assertion that `false` is exactly `true`: expected `true`, got `false`.
```

The original input `[-14, 51, -53]` broke the order. Version 1.0.0 shrank the list, reached one element, met the other bug and reported it: `items=[0]`, a count failure. The minimal counterexample belonged to a bug the run had not found, and the output did not say so. Version 1.6.1 stays on the order bug and reports `[0, -1]`.

Since 1.1.0 a candidate has to fail in the same way as the original run. The identity of a failure is the exception class plus the line in the property's own file:

```php fragment
public function matches(?\Throwable $candidate): bool
{
    if ($this->class === null || !$candidate instanceof \Throwable) {
        return true;
    }

    if ($candidate::class !== $this->class) {
        return false;
    }

    if ($this->site === null) {
        return true;
    }

    $site = self::site($candidate, $this->file, $this->boundary);

    return $site === null || $site === $this->site;
}
```

The line is taken from the property's file, not from the exception. PHPUnit throws every assertion failure from `Constraint::fail()`, Testo from `Assert`, so the exception's own line is the same for every assertion of a body. The frame in the property's file is the assertion the body wrote.

Two other options were rejected. Comparing the whole stack fails on recursion: the same failure arrives on a stack of a different height for every input, the engine rejects every smaller candidate and reports the input it started from. The first frame outside the engine does not work under Testo, where the body is called through the framework's interceptors. When the line cannot be read at all (the body is in a trait or an included file), the class alone is the identity — the old behaviour, not a stall.

## Same seed, same values

A counterexample is only useful if it can be reproduced. The engine uses its own `\Random\Randomizer` object with MT19937, not the global `mt_rand()`, so another library calling `mt_rand()` between two draws does not change the sequence.

In version 1.6.0 the core started supporting PHP 8.2 (the same lower bound as Testo). `Randomizer::getFloat()` appeared only in 8.3, and replacing it with any other formula would change every generated float and break every recorded seed. `Random::float()` now computes the same value from the same engine state using `getInt()`:

```php fragment
public function float(): float
{
    $steps = 1 + $this->randomizer->getInt(0, self::UNIT_STEPS - 1);

    return 1.0 - (float) $steps * self::STEP;
}
```

A test compares it with the native `getFloat()` on PHP 8.3 and later, bit for bit.

The connection between a seed and the values it gives is checked by `SeedDeterminismVectorsTest`. If it changes, the change is either reverted, or `FilesystemCorpus::SEQUENCE_EPOCH` goes up in the same commit. The epoch is now 4: it went to 3 when string generators started producing edge cases, and to 4 when the docblock reader learned to read `int|string[]` as a union.

## A corpus that never replays a different input

With `PROPERTY_DB` set, every failed property writes its counterexample to a directory or to Redis, and the next run checks it before the random phase. The main rule of the corpus: it must never replay an input different from the one it recorded. Three guards enforce that:

1. A counterexample found through in-body draws (`Gen::draw()`) is stored as a seed, not as values: the draws have no parameter names to bind to.
2. A values entry whose argument names are not exactly the property's current parameters is dropped on read.
3. A seed entry recorded under an older `SEQUENCE_EPOCH` is dropped: the same seed now gives other values.

This is what the chunk property from the beginning leaves in `PROPERTY_DB` after a failing run:

```json
{
    "format": 1,
    "property": "Demo\\Tests\\ChunkerTest::chunksJoinBackIntoTheInput",
    "entries": [
        {
            "kind": "values",
            "seed": 3957365541805983529,
            "epoch": 4,
            "args": {
                "items": {"#": "a", "p": [["0", true, 0]]},
                "size": 2
            }
        }
    ]
}
```

The next run starts from it, before generating anything:

```text
Recorded regression failed (originally found with seed 3957365541805983529): items=[0], size=2
  Failure:  Failed assertion that `array(0)` is the same as `array(1)`: expected `array(1)`, got `array(0)`.
```

### Floats

`json_encode(1.0)` gives `1` unless a flag says otherwise, and `1` comes back from `json_decode()` as an int: a property that failed on `1.0` would be replayed with `1`. So every float goes into the corpus as tagged text. And if the host's `serialize_precision` is too low to write the float exactly, the engine refuses to store the values and falls back to a seed:

```php fragment
// A host with serialize_precision below the shortest round-trip digit
// count makes var_export() emit a rounded string; storing it would
// replay a different float. Refuse instead — the caller falls back to
// the seed entry.
if (is_finite($value) && (float) $text !== $value) {
    return null;
}
```

### Writes

The first `FilesystemCorpus` sometimes skipped a write in silence: a lock file replaced by a symlink, an occupied temp file or a failed `rename()` ended in a quiet `return`, and the run reported the counterexample as stored (#136). Now a write goes through a temp file and `rename()`, under one `flock` for the directory, and a write that cannot complete throws. The runner reports it as a `CorpusFailed` event; `CorpusStored` means the document is on disk.

### The corpus in CI

A GitHub runner is a new machine every time, so the corpus has to survive between runs in the Actions cache. The first recipe used the combined `actions/cache` action, which saves only when the job succeeds. But the corpus is written by exactly the failing job: the property failed, the job is red, the counterexample is not saved. The scenario the corpus exists for did not work. CodeRabbit found this in a review in August.

The fix is separate `actions/cache/restore` and `actions/cache/save` steps with <code v-pre>if: ${{ !cancelled() }}</code>, and the key contains `run_attempt`: a re-run keeps the same `run_id`, and without the attempt number the save would fail with `Cache already exists`.

## Edge cases first

A uniform random `int` almost never gives `0`, `-1` or `PHP_INT_MAX`, and those are where bugs live. The numeric generators therefore return boundary values on some draws. Since 1.3.0 the string generators do the same: about one draw in ten is `''`, `' '`, `'0'`, and for Unicode strings also `"\n"`, `"a\n"` or a decomposed `é`. `"a\n"` is there because it passes `/^[a-z]+$/`: `$` matches before a trailing newline.

Here is how it looks on a slug validator:

```php fragment
public static function isValid(string $slug): bool
{
    return preg_match('/^[a-z]+$/', $slug) === 1;
}
```

```php fragment
#[Property(auto: true)]
public function validSlugHasOnlyLowercaseLetters(string $slug): void
{
    if (Slug::isValid($slug)) {
        Assert::same(strspn($slug, 'abcdefghijklmnopqrstuvwxyz'), strlen($slug));
    }
}
```

```text
Property falsified after 99 successful run(s); seed=1
  Original: slug="a\n"
  Shrunk:   slug="a\n" (0 shrink step(s), 4 trial(s))
  Failure:  Failed assertion that `1` is the same as `2`: expected `2`, got `1`.
```

Seeds 2 and 3 found the same string, on the 46th and the 35th input. The fix is the `\z` anchor or the `D` modifier. This is not a made-up case. In yii3-ab-testing-web an `ab_id` cookie of 32 hex characters plus a newline passed exactly such a check and became a subject id in logs and analytics. Since then my package rules require `\z` for untrusted input.

A boundary value has to stay inside the generator's own domain. That is why `Gen::stringFrom()` with your own alphabet and `Gen::bytes()` have no boundary values, and the ASCII alphabet gets only `''`, `' '` and `'0'`.

For text-handling code there is `Gen::naughtyString()`: a list of strings known to break such code, after the same idea in BlackBox, another PHP library. Empty and whitespace-only strings, NUL and control bytes, SQL, shell and header injections, path traversal, invalid UTF-8. The generator can list all its values, so with `exhaustive: true` the property checks each one once.

## Loud where it used to be silent

Some failures of a property-testing engine are worse than a red test: the test is green and checks nothing.

`Gen::oneOf(Gen::int(), Gen::string())` is how fast-check, jqwik and Hypothesis say "pick one of these generators". In this engine `oneOf` picks between values, and it picked the generator objects themselves: the body received an `IntArbitrary` instead of an int, and a property with a `mixed` parameter stayed green. In August it was found in understudy: of five such properties only one failed, and only because its parameter was typed `string`. Since 0.9.0 the constructor refuses that:

```php fragment
foreach ($values as $value) {
    if ($value instanceof ArbitraryInterface) {
        throw new \InvalidArgumentException(sprintf(
            'OneOf takes values, not generators, and was given %s. '
            . 'Use Gen::frequency() to pick between generators, or pass the values themselves',
            $value::class,
        ));
    }
}
```

When the adapters were moved to 1.0 in September, this check found one more such property in yii3-utm.

The same release line made other quiet cases loud. A generator that throws while drawing an input (a bug in a `map` closure, a constructor rejecting a value) used to leave the run as a bare exception without a seed; since 1.4.0 it is a `GenerationErrorException` with the seed and the attempt number. A provider key that is not a property parameter is an error, not something ignored. `#[ExpectException]` next to `#[Property]` is rejected in favour of `#[Property(throws: X::class)]`.

## Final words

The point of all these mechanisms is the same: the lines in the test output have to be true. The counterexample is the one that was found, it is small, it is the same bug, and the next run will check it again — on a developer's laptop and in CI. The engine itself is held to that: mutation testing runs over the whole `src/`, and on the last full run MSI was 98% with the gate at 97%.

```bash
composer require --dev rasuvaeff/property-testing-testo
# or, for PHPUnit
composer require --dev rasuvaeff/property-testing-phpunit
```

The core and the Testo adapter support PHP 8.2 to 8.6, the other packages 8.3 to 8.6. The [documentation](https://rasuvaeff.github.io/property-testing-core/) has guides on shrinking, the regression corpus, targeted search and state-machine tests. Bugs and ideas go to [the core's issues](https://github.com/rasuvaeff/property-testing-core/issues).
