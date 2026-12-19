<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class SmsService
{
    private string $baseUrl;
    private string $sendPath;
    private string $sender;
    private ?string $staticToken;
    private ?string $authUrl;
    private ?string $authPayloadJson;
    private string $tokenJsonPath;
    private string $tokenCacheKey;
    private int $tokenTtlSeconds;
    private int $timeoutSeconds;
    private $sslVerify;

    public function __construct()
    {
        $config = config('services.adareach', []);

        $this->baseUrl = rtrim((string) ($config['base_url'] ?? 'https://api.mobireach.com.bd'), '/');
        $this->sendPath = (string) ($config['send_path'] ?? '/sms/send');
        $this->sender = (string) ($config['sender'] ?? 'adaReach');
        $this->staticToken = $config['token'] ?? null;
        $this->authUrl = $config['auth_url'] ?? null;
        $this->authPayloadJson = $config['auth_payload'] ?? null;
        $this->tokenJsonPath = (string) ($config['token_json_path'] ?? 'token');
        $this->tokenCacheKey = (string) ($config['token_cache_key'] ?? 'adareach_sms_token');
        $this->tokenTtlSeconds = (int) ($config['token_ttl_seconds'] ?? 3600);
        $this->timeoutSeconds = (int) ($config['timeout_seconds'] ?? 15);
        $this->sslVerify = $this->resolveSslVerifyOption($config);
    }

    /**
     * @return array{ok: bool, status: int|null, response: mixed}
     */
    public function sendSms(string $phone, string $message): array
    {
        $receiver = $this->normalizeBdPhone($phone);

        if (!$receiver) {
            Log::warning('SMS not sent: invalid phone number', ['phone' => $phone]);
            return ['ok' => false, 'status' => null, 'response' => null];
        }

        try {
            $token = $this->getToken();

            $url = $this->baseUrl . '/' . ltrim($this->sendPath, '/');

            $payload = [
                'sender' => $this->sender,
                'receiver' => [$receiver],
                'content' => $message,
                'msgType' => 'T',
                'requestType' => 'S',
                'contentType' => 1,
            ];

            $response = Http::timeout($this->timeoutSeconds)
                ->asJson()
                ->withOptions(['verify' => $this->sslVerify])
                ->withToken($token)
                ->post($url, $payload);

            $body = $response->json();

            Log::info('SMS API response', [
                'provider' => 'adareach',
                'status' => $response->status(),
                'ok' => $response->successful(),
                'receiver' => $receiver,
                'response' => $body,
            ]);

            return ['ok' => $response->successful(), 'status' => $response->status(), 'response' => $body];
        } catch (\Throwable $e) {
            Log::error('SMS sending failed', [
                'provider' => 'adareach',
                'phone' => $phone,
                'error' => $e->getMessage(),
            ]);

            return ['ok' => false, 'status' => null, 'response' => null];
        }
    }

    private function getToken(): string
    {
        if (!empty($this->staticToken)) {
            return (string) $this->staticToken;
        }

        return Cache::remember($this->tokenCacheKey, now()->addSeconds($this->tokenTtlSeconds), function () {
            if (empty($this->authUrl)) {
                throw new \RuntimeException('Missing adaReach auth config (ADAREACH_AUTH_URL or ADAREACH_TOKEN).');
            }

            $payload = $this->decodeAuthPayload($this->authPayloadJson);

            $response = Http::timeout($this->timeoutSeconds)
                ->asJson()
                ->withOptions(['verify' => $this->sslVerify])
                ->post($this->authUrl, $payload);

            if (!$response->successful()) {
                Log::error('SMS token request failed', [
                    'provider' => 'adareach',
                    'status' => $response->status(),
                    'response' => $response->json(),
                ]);
                throw new \RuntimeException('Failed to fetch adaReach token.');
            }

            $json = $response->json();
            $token = $this->extractJsonPathValue($json, $this->tokenJsonPath);

            if (!is_string($token) || $token === '') {
                Log::error('SMS token missing in response', [
                    'provider' => 'adareach',
                    'token_json_path' => $this->tokenJsonPath,
                    'response' => $json,
                ]);
                throw new \RuntimeException('Token not found in adaReach auth response.');
            }

            return $token;
        });
    }

    /**
     * @return array<string, mixed>
     */
    private function decodeAuthPayload(?string $payloadJson): array
    {
        if (empty($payloadJson)) {
            return [];
        }

        $decoded = json_decode($payloadJson, true);

        if (!is_array($decoded)) {
            throw new \RuntimeException('Invalid ADAREACH_AUTH_PAYLOAD JSON.');
        }

        return $decoded;
    }

    /**
     * Simple dot-notation path getter.
     *
     * @param mixed $json
     * @return mixed
     */
    private function extractJsonPathValue($json, string $path)
    {
        $segments = array_values(array_filter(explode('.', $path), fn($s) => $s !== ''));

        $current = $json;
        foreach ($segments as $segment) {
            if (is_array($current) && array_key_exists($segment, $current)) {
                $current = $current[$segment];
                continue;
            }
            return null;
        }

        return $current;
    }

    private function normalizeBdPhone(string $phone): ?string
    {
        $digits = preg_replace('/\\D+/', '', $phone) ?? '';

        if ($digits === '') {
            return null;
        }

        // +8801XXXXXXXXX / 8801XXXXXXXXX
        if (Str::startsWith($digits, '880') && strlen($digits) >= 13) {
            return $digits;
        }

        // 01XXXXXXXXX -> 8801XXXXXXXXX
        if (Str::startsWith($digits, '01') && strlen($digits) >= 11) {
            return '88' . $digits;
        }

        return null;
    }

    /**
     * @param array<string, mixed> $config
     * @return bool|string
     */
    private function resolveSslVerifyOption(array $config)
    {
        $caBundle = $config['ca_bundle'] ?? null;
        if (is_string($caBundle) && $caBundle !== '') {
            return $caBundle; // path to cacert.pem
        }

        $verify = $config['ssl_verify'] ?? true;
        if (is_string($verify)) {
            $v = strtolower(trim($verify));
            if (in_array($v, ['0', 'false', 'off', 'no'], true)) {
                return false;
            }
            if (in_array($v, ['1', 'true', 'on', 'yes'], true)) {
                return true;
            }
        }

        return (bool) $verify;
    }
}
