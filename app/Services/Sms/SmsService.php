<?php

namespace App\Services\Sms;

use App\Exceptions\SmsException;

/**
 * Sends login and order messages using the templates of the selected SMS driver.
 */
interface SmsService
{
    /**
     * Login code.
     *
     * @throws SmsException
     */
    public function sendOtp(string $mobile, string $code): void;

    /**
     * Order confirmation.
     *
     * @throws SmsException
     */
    public function sendOrderConfirmation(string $mobile, string $orderNumber): void;
}
