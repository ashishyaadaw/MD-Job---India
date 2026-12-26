<?php

namespace Tests\Feature;

use App\Services\OtpService;
use App\Services\Sms\Fast2SmsSender;
use App\Services\Sms\SmsDeliveryException;
use App\Services\Sms\SmsSender;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class Fast2SmsSenderTest extends TestCase
{
    use RefreshDatabase;

    private function sender(?string $key = 'test-key'): Fast2SmsSender
    {
        return new Fast2SmsSender('https://www.fast2sms.com/dev/bulkV2', $key, 'ONEADS', '223720', 'MD Job India');
    }

    public function test_otp_is_sent_through_the_dlt_template(): void
    {
        Http::fake(['www.fast2sms.com/*' => Http::response(['return' => true, 'request_id' => 'abc', 'message' => ['SMS sent successfully.']])]);
        $this->app->instance(SmsSender::class, $this->sender());

        $result = app(OtpService::class)->send('+919839012345', '127.0.0.1');
        $this->assertTrue($result['ok']);

        Http::assertSent(function (Request $request) {
            $code = explode('|', $request['variables_values'])[0];

            return $request->hasHeader('authorization', 'test-key')
                && ! str_contains($request->url(), 'test-key')
                && $request['route'] === 'dlt'
                && $request['sender_id'] === 'ONEADS'
                && $request['message'] === '223720'
                && $request['numbers'] === '9839012345'
                && preg_match('/^\d{6}$/', $code) === 1
                && str_ends_with($request['variables_values'], '|MD Job India');
        });
    }

    public function test_provider_rejection_is_reported_as_delivery_failure(): void
    {
        Http::fake(['*' => Http::response(['return' => false, 'message' => 'Invalid Message ID'], 200)]);
        $this->app->instance(SmsSender::class, $this->sender());

        $this->assertSame('delivery_failed', app(OtpService::class)->send('+919839012345', null)['error']);
        $this->assertDatabaseCount('otp_challenges', 0);
    }

    public function test_unconfigured_or_foreign_numbers_fail_closed(): void
    {
        Http::fake();
        $this->assertFalse($this->sender(null)->available());

        $this->expectException(SmsDeliveryException::class);
        $this->sender()->sendOtp('+971501234567', '123456');
    }
}
