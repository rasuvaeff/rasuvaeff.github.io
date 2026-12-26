<?php

declare(strict_types=1);

use GuzzleHttp\Psr7\Request;
use Rasuvaeff\PinnedHttpClient\PinnedClient;
use Rasuvaeff\PinnedHttpClient\RequestRefused;

require __DIR__ . '/bootstrap.php';

$client = new PinnedClient(resolver: new TableResolver());
$reached = 0;

foreach (LINKS as $link) {
    $host = (string) parse_url($link, PHP_URL_HOST);
    try {
        $client->sendRequest(new Request('GET', $link));
        ++$reached;
    } catch (RequestRefused $refused) {
        echo "{$host}: refused, {$refused->reason->name}\n";
    }
}

report('with', $reached);
