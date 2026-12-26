<?php

declare(strict_types=1);

// What the two databases hold after both clicks: the page draws its verdict from this.

require __DIR__ . '/bootstrap.php';

$charged = static fn(string $shop): array => [
    'charges' => (int) database($shop)->query('SELECT COUNT(*) FROM charges')->fetchColumn(),
    'total' => (int) database($shop)->query('SELECT SUM(total) FROM charges')->fetchColumn(),
];

echo json_encode(['without' => $charged('without'), 'with' => $charged('with')], JSON_THROW_ON_ERROR);
