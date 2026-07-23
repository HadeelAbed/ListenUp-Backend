<?php

namespace App\Services\Payment;

interface PaymentGatewayInterface
{
    /**
     * Charge a payment amount.
     *
     * @param array $details
     * @return array [success => bool, payment_reference => string, message => string]
     */
    public function charge(array $details): array;
}
