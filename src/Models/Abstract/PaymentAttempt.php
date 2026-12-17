<?php

namespace TelegramBotEssentials\Billing\Models\Abstract;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use TelegramBotEssentials\Billing\Models\Invoice;

abstract class PaymentAttempt extends Model
{
    protected $guarded = [
        'id',
        'created_at',
        'updated_at',
        'deleted_at',
    ];

    public function invoice(): MorphOne
    {
        return $this->morphOne(Invoice::class, 'payment_attempt');
    }

    /**
     * The member says they paid and a reviewer has yet to look. An invoice
     * waiting on one is not overdue: failing it would leave a payment that
     * may be real with nothing to settle. Gateways that review payments by
     * hand say so; the rest never wait.
     */
    public function awaitsReview(): bool
    {
        return false;
    }

    public function attemptSucceed(): void
    {
        $this->attemptSucceedHook();
        $this->status = 'succeed';
        $this->save();
        $this->invoice->markAsPaid();
    }

    public function attemptFailed(): void
    {
        $this->attemptFailedHook();
        $this->status = 'failed';
        $this->save();
        $this->invoice->markAsFailed();
    }

    abstract protected function attemptSucceedHook(): void;

    abstract protected function attemptFailedHook(): void;
}
