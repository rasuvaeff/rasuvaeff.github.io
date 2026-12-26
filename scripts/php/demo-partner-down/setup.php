<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

foreach (['without', 'with'] as $shop) {
    file_put_contents(sys_get_temp_dir() . "/demo-partner-down-{$shop}.json", '{}');
}
