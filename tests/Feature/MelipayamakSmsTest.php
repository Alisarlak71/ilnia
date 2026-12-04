<?php

namespace Tests\Feature;

use App\Exceptions\SmsException;
use App\Services\Sms\MelipayamakSmsDriver;
use App\Services\Sms\SmsService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class MelipayamakSmsTest extends TestCase
{
    private const ENDPOINT = 'https://rest.payamak-panel.com/api/SendSMS/BaseServiceNumber';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.sms.driver' => 'melipayamak',
            'services.melipayamak.username' => 'test-user',
            'services.melipayamak.api_key' => 'test-api-key',
            'services.melipayamak.otp_body_id' => '101',
            'services.melipayamak.order_body_id' => '102',
        ]);
    }

    public function test_both_messages_use_the_configured_patterns(): void
    {
        Http::fake([self::ENDPOINT => Http::response(['RetStatus' => 1, 'Value' => '5084123456789012345'])]);

        $sms = app(SmsService::class);
        $this->assertInstanceOf(MelipayamakSmsDriver::class, $sms);
        $sms->sendOtp('۰۹۱۲۱۲۳۴۵۶۷', '08213');
        $sms->sendOrderConfirmation('+98 912 123 4567', 'IL-1405-0012');

        Http::assertSentCount(2);
        foreach (['101' => '08213', '102' => 'IL-1405-0012'] as $bodyId => $value) {
            Http::assertSent(function (Request $request) use ($bodyId, $value) {
                parse_str($request->body(), $form);

                return $request->method() === 'POST'
                    && $request->url() === self::ENDPOINT
                    && $request->hasHeader('Content-Type', 'application/x-www-form-urlencoded')
                    && $form === [
                        'username' => 'test-user',
                        'password' => 'test-api-key',
                        'text' => $value,
                        'to' => '09121234567',
                        'bodyId' => (string) $bodyId,
                    ];
            });
        }
    }

    #[DataProvider('failedResponses')]
    public function test_missing_receipt_or_provider_failure_is_reported(mixed $body, int $httpStatus): void
    {
        Http::fake([self::ENDPOINT => Http::response($body, $httpStatus)]);

        $this->expectException(SmsException::class);
        $this->expectExceptionMessage('Melipayamak did not accept the message.');
        app(SmsService::class)->sendOtp('09121234567', '08213');
    }

    public static function failedResponses(): array
    {
        return [
            'invalid pattern' => [['RetStatus' => 0, 'Value' => '-4'], 200],
            'short numeric error' => [['RetStatus' => 1, 'Value' => '2'], 200],
            'missing receipt' => [['RetStatus' => 1], 200],
            'unexpected content' => ['Maintenance', 200],
            'server failure' => [['RetStatus' => 1, 'Value' => '5084123456789012345'], 503],
        ];
    }

    public function test_invalid_config_and_recipient_do_not_send_requests(): void
    {
        Http::fake();
        $sms = app(SmsService::class);

        foreach ([
            ['services.melipayamak.otp_body_id', '123-invalid', '09121234567'],
            ['services.melipayamak.otp_body_id', 101, '02112345678'],
            ['services.melipayamak.api_key', '', '09121234567'],
        ] as [$key, $value, $recipient]) {
            config([$key => $value]);

            try {
                $sms->sendOtp($recipient, '08213');
                $this->fail('Expected SmsException');
            } catch (SmsException) {
                Http::assertNothingSent();
            }
        }
    }

    public function test_connection_failure_does_not_log_credentials_or_message(): void
    {
        Http::fake(fn () => throw new ConnectionException('test-api-key 08213 09121234567'));
        Log::spy();

        try {
            app(SmsService::class)->sendOtp('09121234567', '08213');
            $this->fail('Expected SmsException');
        } catch (SmsException $e) {
            $this->assertSame('Could not connect to Melipayamak.', $e->getMessage());
            $this->assertNull($e->getPrevious());
        }

        Log::shouldHaveReceived('error')->once()->with('Melipayamak: connection failed', ['purpose' => 'otp']);
    }
}
