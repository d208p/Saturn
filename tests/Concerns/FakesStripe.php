<?php

namespace Tests\Concerns;

use ArrayObject;
use ReflectionProperty;
use Stripe\ApiRequestor;
use Stripe\HttpClient\ClientInterface;
use Throwable;

/**
 * WithdrawalController builds `new StripeClient(...)` inline, so it cannot be
 * mocked through the container. Instead we replace stripe-php's static HTTP
 * client with a fake that answers from a "METHOD /path" => response map.
 *
 * A response is either [statusCode, bodyArray] or a Throwable (which is thrown).
 */
trait FakesStripe
{
    protected ArrayObject $stripeCalls;

    protected function fakeStripe(array $responses): void
    {
        $this->stripeCalls = new ArrayObject();

        ApiRequestor::setHttpClient(new class($responses, $this->stripeCalls) implements ClientInterface {
            public function __construct(private array $responses, private ArrayObject $calls)
            {
            }

            public function request($method, $absUrl, $headers, $params, $hasFile, $apiMode = 'v1', $maxNetworkRetries = null)
            {
                $key = strtoupper($method) . ' ' . parse_url($absUrl, PHP_URL_PATH);

                $this->calls[] = ['key' => $key, 'params' => $params];

                $response = $this->responses[$key] ?? [404, ['error' => [
                    'message' => "No fake registered for {$key}",
                    'type' => 'invalid_request_error',
                ]]];

                if ($response instanceof Throwable) {
                    throw $response;
                }

                return [json_encode($response[1]), $response[0], []];
            }
        });
    }

    protected function stripeError(string $message, int $status = 400): array
    {
        return [$status, ['error' => ['message' => $message, 'type' => 'invalid_request_error']]];
    }

    /** @return array<int, array{key: string, params: mixed}> */
    protected function stripeCallsTo(string $key): array
    {
        return array_values(array_filter(
            $this->stripeCalls->getArrayCopy(),
            fn ($call) => $call['key'] === $key
        ));
    }

    protected function resetStripeHttpClient(): void
    {
        try {
            $property = new ReflectionProperty(ApiRequestor::class, '_httpClient');
            $property->setValue(null, null);
        } catch (Throwable) {
            // Property layout differs between stripe-php versions; nothing to reset.
        }
    }
}
