<?php

declare(strict_types=1);

// What each shop measured: the page draws its verdict from this.

require __DIR__ . '/bootstrap.php';

$measured = static fn(string $shop): array => json_decode((string) file_get_contents(sys_get_temp_dir() . "/demo-partner-down-{$shop}.json"), true, flags: JSON_THROW_ON_ERROR);

echo json_encode(['without' => $measured('without'), 'with' => $measured('with')], JSON_THROW_ON_ERROR);
