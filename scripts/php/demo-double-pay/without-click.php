<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

$response = (new Till(database('without')))->handle(payRequest());

echo 'answer: ', $response->getStatusCode(), ' ', $response->getBody(), "\n";
