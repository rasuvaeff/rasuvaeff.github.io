<?php

declare(strict_types=1);

// What the two databases hold after the restart: the page draws its verdict from this, not from a script.

require __DIR__ . '/bootstrap.php';

$count = static fn(string $shop, string $table): int => (int) database($shop)->query("SELECT COUNT(*) FROM {$table}")->fetchColumn();

echo json_encode([
    'without' => ['orders' => $count('without', 'orders'), 'letters' => $count('without', 'letters')],
    'with' => ['orders' => $count('with', 'orders'), 'letters' => $count('with', 'letters')],
], JSON_THROW_ON_ERROR);
