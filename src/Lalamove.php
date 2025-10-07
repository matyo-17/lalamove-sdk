<?php

declare(strict_types=1);

namespace Matyo17\Lalamove;

use Carbon\Carbon;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\ClientException;
use GuzzleHttp\Exception\ServerException;
use Ramsey\Uuid\Uuid;
use Matyo17\Lalamove\Enums\ChangeDriverReason;
use Matyo17\Lalamove\Enums\Services;
use Matyo17\Lalamove\Exceptions\ApiException;

class Lalamove {
    private array $domains = [
        'production' => 'https://rest.lalamove.com',
        'sandbox' => 'https://rest.sandbox.lalamove.com',
    ];
    private string $api_key;
    private string $api_secret;
    private string $market;
    private bool $sandbox;

    public function __construct(
        string $api_key,
        string $api_secret,
        ?bool $sandbox=false,
        ?string $market='MY'
    ) {
        $this->api_key = $api_key;
        $this->api_secret = $api_secret;
        $this->sandbox = $sandbox;
        $this->market = strtoupper($market);
    }

    /**
     * @param Services $service_type
     * @param array<DeliveryStops> $delivery_stops
     * @param Carbon|null $scheduled_at
     */
    public function makeQuotation(
        Services $service_type,
        array $delivery_stops,
        ?Carbon $scheduled_at=null
    ): array {
        $endpoint = $this->getApiUrl("/v3/quotations");

        $payload = [
            'data' => [
                'serviceType' => $service_type->value,
                'stops' => array_map(fn ($stop) => $stop->toArray(), $delivery_stops),
                'language' => $this->getLanguage(),
            ],
        ];

        if ($scheduled_at) {
            $payload['data']['scheduleAt'] = $scheduled_at->toIso8601ZuluString();
        }

        return $this->callApi('POST', $endpoint, $payload);
    }

    public function getQuotation(string $quotation_id): array {
        $endpoint = $this->getApiUrl("/v3/quotations/$quotation_id");
        return $this->callApi('GET', $endpoint);
    }

    /**
     * @param string $quotation_id
     * @param DeliveryDetails $sender
     * @param array<DeliveryDetails> $recipients
     * @param bool $proof_of_delivery
     * @param array<string, mixed>|null $metadata
    */
    public function placeOrder(
        string $quotation_id,
        DeliveryDetails $sender,
        array $recipients,
        bool $proof_of_delivery=false,
        ?array $metadata=null
    ): array {
        $endpoint = $this->getApiUrl("/v3/orders");

        $payload = [
            'data' => [
                'quotationId' => $quotation_id,
                'sender' => $sender->toArray(),
                'recipients' => array_map(fn ($recipient) => $recipient->toArray(), $recipients),
                'isPODEnabled' => $proof_of_delivery,
            ],
        ];

        if ($metadata) {
            $payload['data']['metadata'] = $metadata;
        }

        return $this->callApi('POST', $endpoint, $payload);
    }

    public function getOrder(string $order_id): array {
        $endpoint = $this->getApiUrl("/v3/orders/$order_id");
        return $this->callApi('GET', $endpoint);
    }

    public function getDriverDetails(string $order_id, string $driver_id): array {
        $endpoint = $this->getApiUrl("/v3/orders/$order_id/drivers/$driver_id");
        return $this->callApi('GET', $endpoint);
    }

    public function addPriorityFee(string $order_id, string $amount): array {
        $endpoint = $this->getApiUrl("/v3/orders/$order_id/priority-fee");

        $payload = [
            'data' => [
                'priorityFee' => $amount,
            ],
        ];

        return $this->callApi('POST', $endpoint, $payload);
    }

    /**
     * @param string $order_id
     * @param array<Stops> $stops
     */
    public function editOrder(string $order_id, array $stops): array {
        $endpoint = $this->getApiUrl("/v3/orders/$order_id");

        $payload = [
            'data' => [
                'stops' => array_map(fn ($stop) => $stop->toArray(), $stops),
            ],
        ];
        return $this->callApi('PATCH', $endpoint, $payload);
    }

    public function cancelOrder(string $order_id): array {
        $endpoint = $this->getApiUrl("/v3/orders/$order_id");
        return $this->callApi('DELETE', $endpoint);
    }

    public function changeDriver(string $order_id, string $driver_id, ChangeDriverReason $reason): array {
        $endpoint = $this->getApiUrl("/v3/orders/$order_id/drivers/$driver_id");

        $payload = [
            'data' => [
                'reason' => $reason->value,
            ],
        ];

        return $this->callApi('DELETE', $endpoint, $payload);
    }

    public function getCityInfo(): array {
        $endpoint = $this->getApiUrl("/v3/cities");
        return $this->callApi('GET', $endpoint);
    }

    public function setWebhook(string $url): array {
        $endpoint = $this->getApiUrl("/v3/webhook");

        $payload = [
            'data' => [
                'url' => $url,
            ],
        ];

        return $this->callApi('PATCH', $endpoint, $payload);
    }

    private function getDomain(): string {
        $env = $this->sandbox ? 'sandbox' : 'production';
        return $this->domains[$env];
    }

    private function getApiUrl(string $path): string {
        return $this->getDomain().$path;
    }

    public function getRequestId(): string {
        return (string) Uuid::uuid4();
    }

    private function getPath(string $url): string {
        return str_replace($this->getDomain(), '', $url);
    }

    private function generateToken(string $method, string $url, ?array $payload=null): string {
        $timestamp = (int) (microtime(true) * 1000);
        $method = strtoupper($method);
        $path = $this->getPath($url);
        $body = $payload ? json_encode($payload) : '';

        $sign_str = $timestamp."\r\n".$method."\r\n".$path."\r\n\r\n".$body;
        $signature = hash_hmac("sha256", $sign_str, $this->api_secret);

        return $this->api_key.":".$timestamp.":".$signature;
    }

    private function callApi(string $method, string $url, ?array $payload=null) {
        $client = new Client();

        $options = [
            'headers' => [
                'Content-Type' => 'application/json',
                'Authorization' => 'hmac '.$this->generateToken($method, $url, $payload),
                'Market' => $this->market,
                'Request-ID' => $this->getRequestId(),
            ],
            'timeout' => 3,
        ];

        if ($payload) {
            $options['json'] = $payload;
        }
        
        try {
            $response = $client->request($method, $url, $options);
        } catch (ServerException|ClientException $e) {
            var_dump($e->getResponse()->getBody()->getContents());
            throw new ApiException($e->getMessage(), $e->getCode());
        }

        return json_decode($response->getBody()->getContents(), true)['data'];
    }

    private function getLanguage(?bool $english=false): string {
        $languages = [
            'JP' => ['en_JP', 'ja_JP'],
            'BR' => ['en_BR', 'pt_BR'],
            'HK' => ['en_HK', 'zh_HK'],
            'ID' => ['en_ID', 'id_ID'],
            'MY' => ['en_MY', 'ms_MY'],
            'MX' => ['en_MX', 'es_MX'],
            'PH' => ['en_PH'],
            'SG' => ['en_SG'],
            'TW' => ['zh_TW'],
            'TH' => ['en_TH', 'th_TH'],
            'VN' => ['en_VN', 'vi_VN'],
        ];

        $language_keys = $languages[$this->market];

        if (count($language_keys) === 1) {
            return $language_keys[0];
        }

        return $language_keys[$english ? 0 : 1];
    }
}
