# Jurisens PHP SDK

Requires PHP 8.2 or newer, ext-curl, ext-mbstring and Composer 2. Installing the SDK from [Packagist](https://packagist.org/packages/jurisens/sdk-php) requires no credentials. Requests to the API require a key.

## Install and update

Set `VERSION` to a [published tag](https://github.com/Jurisens/sdk-php/tags) without its leading `v` and install that exact version.

```sh
composer require "jurisens/sdk-php:${VERSION}"
```

When ready to upgrade, allow compatible releases and update the lock file.

```sh
composer require "jurisens/sdk-php:^${VERSION}" --no-update
composer update jurisens/sdk-php
```

Commit the application's `composer.lock` to deploy the selected version. Each SDK tag matches the API release that generated it and includes its [OpenAPI contract](openapi.json). Use that release or a newer server supporting the same operations.

Before 1.0, a PHP interface break requires a new minor version. For example, `^0.2.35` excludes 0.3.0. From 1.0 onward, a break requires a new major version. Keep the existing version pinned until the application has migrated.

## First call

Set `API_URL` to the server root without `/v1` (for example `http://localhost:3000`) and `API_KEY` to the key without the Bearer prefix. Both timeouts use seconds. The total timeout includes connection time.

```php
<?php

use Jurisens\Client;
use Jurisens\Model\DecisionHit;
use Jurisens\Model\SearchRequest;
use Jurisens\Model\SearchRequestFilters;

require __DIR__ . '/vendor/autoload.php';

$client = new Client(
    baseUrl: getenv('API_URL') ?: throw new RuntimeException('Set API_URL'),
    apiKey: getenv('API_KEY') ?: throw new RuntimeException('Set API_KEY'),
    timeout: 10,
    connectTimeout: 3,
);

$solutions = $client->lookupFilter(field: 'solution', q: 'Rejet');
$solution = $solutions->getItems()[0] ?? throw new RuntimeException('No matching solution');
$query = (new SearchRequest())
    ->setQ('"bail rural" SAUF fermage')
    ->setFilters((new SearchRequestFilters())->setSolution([$solution->getValue()]))
    ->setLimit(10);

foreach ($client->search($query)->getItems() as $hit) {
    if ($hit instanceof DecisionHit) {
        echo $hit->getDecision()->getDecidedOn(), ' ', $hit->getLabel(), PHP_EOL;
    }
}
```

Use `instanceof` to select a result type. On an article, `isNullableSetToNull('previous')` returns true when `previous` is explicitly null.

Catch `Jurisens\ApiException` for HTTP failures. Read the status with `$error->getCode()`. When `$error->getResponseObject()` is a `Jurisens\Model\Problem`, its `getDetail()` method returns the API message. Timeouts throw `Jurisens\TimeoutException`. Other connection failures throw `Jurisens\NetworkException`.
