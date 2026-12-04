<?php

namespace App\Services\Sms;

use App\Exceptions\SmsException;
use App\Support\Mobile;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class MelipayamakSmsDriver implements SmsService
{
    private const ENDPOINT = 'https://rest.payamak-panel.com/api/SendSMS/BaseServiceNumber';

    public function sendOtp(string $mobile, string $code): void
    {
        $this->sendPattern($mobile, 'otp', $code);
    }

    public function sendOrderConfirmation(string $mobile, string $orderNumber): void
    {
        $this->sendPattern($mobile, 'order', $orderNumber);
    }

    private function sendPattern(string $mobile, string $purpose, string $text): void
    {
        $username = config('services.melipayamak.username');
        $apiKey = config('services.melipayamak.api_key');

        if (blank($username) || blank($apiKey)) {
            throw new SmsException('MELIPAYAMAK_USERNAME and MELIPAYAMAK_API_KEY must be configured.');
        }

        $bodyId = filter_var(config("services.melipayamak.{$purpose}_body_id"), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($bodyId === false) {
            throw new SmsException("Melipayamak {$purpose} template ID is missing or invalid.");
        }

        $recipient = Mobile::normalize($mobile) ?? throw new SmsException('Invalid mobile number.');
        if (trim($text) === '') {
            throw new SmsException('Melipayamak template value is empty.');
        }

        try {
            $response = Http::asForm()
                ->acceptJson()
                ->withoutRedirecting()
                ->timeout(10)
                ->post(self::ENDPOINT, [
                    'username' => $username,
                    'password' => $apiKey,
                    'text' => $text,
                    'to' => $recipient,
                    'bodyId' => $bodyId,
                ]);
        } catch (ConnectionException) {
            Log::error('Melipayamak: connection failed', ['purpose' => $purpose]);

            throw new SmsException('Could not connect to Melipayamak.');
        }

        // A successful submission returns a long receipt ID. Short numbers in Value are error codes.
        $result = $response->json(flags: JSON_BIGINT_AS_STRING);
        $status = $result['RetStatus'] ?? null;
        $value = $result['Value'] ?? null;
        $numericValue = is_int($value) || is_string($value) ? (string) $value : '';

        if ($response->successful() && in_array($status, [1, '1'], true)
            && preg_match('/^[1-9][0-9]{15,}$/D', $numericValue)) {
            return;
        }

        Log::error('Melipayamak: send failed', [
            'purpose' => $purpose,
            'http_status' => $response->status(),
            'error_code' => preg_match('/^-?[0-9]{1,3}$/D', $numericValue) ? (int) $numericValue : null,
        ]);

        throw new SmsException('Melipayamak did not accept the message.');
    }
}
