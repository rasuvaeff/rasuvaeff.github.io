<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

$partner = new DeliveryPartner();

for ($visitor = 1; $visitor <= VISITORS; ++$visitor) {
    try {
        $price = $partner->price();
    } catch (RuntimeException) {
        // The usual price, shown after the wait.
        $price = 300;
    }
}

report('without', $partner);
