<?php

declare(strict_types=1);

// Shared by both shops: a delivery partner that is down, and a clock the demo moves by hand.

require __DIR__ . '/vendor/autoload.php';

const VISITORS = 100;
const SECONDS_BETWEEN_VISITORS = 5;
const TIMEOUT = 3;

final class DeliveryPartner
{
    public int $waited = 0;

    /** Every call hangs until the timeout: the partner does not answer today. */
    public function price(): int
    {
        ++$this->waited;

        throw new RuntimeException('timed out after ' . TIMEOUT . ' s');
    }
}

function report(string $shop, DeliveryPartner $partner): void
{
    echo 'visitors: ', VISITORS, "\n";
    echo "waited for the partner: {$partner->waited}\n";
    file_put_contents(sys_get_temp_dir() . "/demo-partner-down-{$shop}.json", json_encode([
        'waited' => $partner->waited,
        'seconds' => $partner->waited * TIMEOUT,
    ], JSON_THROW_ON_ERROR));
}
