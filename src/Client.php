<?php

declare(strict_types=1);

namespace Jurisens;

use GuzzleHttp\Client as HttpClient;
use GuzzleHttp\TransferStats;
use Jurisens\Api\DefaultApi;

final class Client extends DefaultApi
{
    public function __construct(
        string $baseUrl,
        #[\SensitiveParameter] string $apiKey,
        float $timeout = 10,
        float $connectTimeout = 3,
    ) {
        parent::__construct(
            new HttpClient([
                'timeout' => $timeout,
                'connect_timeout' => $connectTimeout,
                'on_stats' => static function (TransferStats $stats): void {
                    // The generated API discards the cURL error code when wrapping Guzzle exceptions.
                    $errno = $stats->getHandlerErrorData();
                    if (is_int($errno) && $errno !== CURLE_OK) {
                        $message = curl_strerror($errno) ?? "cURL error $errno";
                        throw $errno === CURLE_OPERATION_TIMEDOUT
                            ? new TimeoutException($message, $errno)
                            : new NetworkException($message, $errno);
                    }
                },
            ]),
            (new Configuration())->setHost(rtrim($baseUrl, '/'))->setAccessToken($apiKey),
        );
    }
}
