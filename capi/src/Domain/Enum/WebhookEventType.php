<?php

declare(strict_types=1);

namespace App\Domain\Enum;

enum WebhookEventType: string
{
    case PaymentSucceeded = 'payment.succeeded';
    case PaymentFailed = 'payment.failed';
    case RefundSucceeded = 'refund.succeeded';
}
