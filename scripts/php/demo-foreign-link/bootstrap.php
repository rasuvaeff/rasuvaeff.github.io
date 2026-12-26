<?php

declare(strict_types=1);

// Shared by both sites: the links a visitor sent as an avatar, and a table that stands in for DNS.

use Rasuvaeff\PinnedHttpClient\Resolver;

require __DIR__ . '/vendor/autoload.php';

const LINKS = ['http://my-avatar.example/me.png', 'http://cool-photo.example/cat.jpg'];

final readonly class TableResolver implements Resolver
{
    private const array DNS = [
        'my-avatar.example' => ['169.254.169.254'], // the address where a cloud server keeps its access keys
        'cool-photo.example' => ['10.0.0.5'], // a machine inside the company network
    ];

    #[Override]
    public function resolve(string $host): array
    {
        return self::DNS[$host] ?? [];
    }
}

function report(string $site, int $reached): void
{
    file_put_contents(sys_get_temp_dir() . "/demo-foreign-link-{$site}.json", json_encode(['links' => count(LINKS), 'reached' => $reached], JSON_THROW_ON_ERROR));
}
