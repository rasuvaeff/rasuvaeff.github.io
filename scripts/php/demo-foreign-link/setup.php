<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

foreach (['without', 'with'] as $site) {
    file_put_contents(sys_get_temp_dir() . "/demo-foreign-link-{$site}.json", '{}');
}
