<?php

namespace Sabuj073\Bkash;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class BkashGateway
{
    protected array $config;
    protected string $baseUrl;

    public function __construct(array $config)
    {
        $this->config = $config;
        $this->baseUrl = $config['sandbox']
            ? 'https://tokenized.sandbox.bka.sh/v1.2.0-beta'
            : 'https://tokenized.pay.bka.sh/v1.2.0-beta';
    }

    public function getToken(): string
    {
        $cacheKey = 'bkash_id_token';
        $ttl = (int) ($this->config['token_cache_ttl'] ?? 3540);

        return Cache::remember($cacheKey, $ttl, function () {
            $response = Http::withHeaders([
                'Content-Type' => 'application/json',
                'Accept' => 'application/json',
                'username' => $this->config['username'],
                'password' => $this->config['password'],
            ])->post("{$this->baseUrl}/token/grant", [
                'app_key' => $this->config['app_key'],
                'app_secret' => $this->config['app_secret'],
            ]);

            $data = $response->json();
            if (empty($data['id_token'])) {
                throw new \RuntimeException('bKash token grant failed: ' . ($data['statusMessage'] ?? $response->body()));
            }
            return $data['id_token'];
        });
    }

    public function createPayment(string $amount, string $invoiceId, string $intent = 'sale'): array
    {
        $token = $this->getToken();
        $response = Http::withHeaders([
            'Content-Type' => 'application/json',
            'Accept' => 'application/json',
            'Authorization' => $token,
            'X-APP-Key' => $this->config['app_key'],
        ])->post("{$this->baseUrl}/tokenized/checkout/create", [
            'mode' => '0011',
            'payerReference' => $invoiceId,
            'callbackURL' => $this->config['callback_url'],
            'amount' => $amount,
            'currency' => 'BDT',
            'intent' => $intent,
            'merchantInvoiceNumber' => $invoiceId,
        ]);

        $data = $response->json();
        if (empty($data['bkashURL']) || empty($data['paymentID'])) {
            throw new \RuntimeException('bKash create payment failed: ' . ($data['statusMessage'] ?? $response->body()));
        }
        return $data;
    }

    public function executePayment(string $paymentId): array
    {
        $token = $this->getToken();
        $response = Http::withHeaders([
            'Content-Type' => 'application/json',
            'Accept' => 'application/json',
            'Authorization' => $token,
            'X-APP-Key' => $this->config['app_key'],
        ])->post("{$this->baseUrl}/tokenized/checkout/execute", [
            'paymentID' => $paymentId,
        ]);

        return $response->json();
    }

    public function queryPayment(string $paymentId): array
    {
        $token = $this->getToken();
        $response = Http::withHeaders([
            'Content-Type' => 'application/json',
            'Accept' => 'application/json',
            'Authorization' => $token,
            'X-APP-Key' => $this->config['app_key'],
        ])->get("{$this->baseUrl}/tokenized/checkout/payment/status", [
            'paymentID' => $paymentId,
        ]);

        return $response->json();
    }

    public function getRedirectUrl(array $createResponse): string
    {
        return $createResponse['bkashURL'] ?? '';
    }
}
