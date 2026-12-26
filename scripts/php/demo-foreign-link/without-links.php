<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

$dns = new TableResolver();
$reached = 0;

foreach (LINKS as $link) {
    $host = (string) parse_url($link, PHP_URL_HOST);
    // the usual check: a well-formed link that is not localhost
    if (filter_var($link, FILTER_VALIDATE_URL) === false || in_array($host, ['localhost', '127.0.0.1'], true)) {
        echo "{$host}: refused\n";
        continue;
    }
    ++$reached;
    echo "{$host}: allowed, connects to {$dns->resolve($host)[0]}\n";
}

report('without', $reached);
