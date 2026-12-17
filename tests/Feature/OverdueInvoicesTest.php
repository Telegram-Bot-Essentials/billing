<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use TelegramBotEssentials\Billing\Console\Commands\MarkOverdueInvoicesAsFailed;
use TelegramBotEssentials\Billing\Models\Abstract\PaymentAttempt;
use TelegramBotEssentials\Billing\Models\Invoice;

/*
 * An invoice left unpaid for a day is failed, unless the member already sent
 * a payment that nobody has reviewed yet: failing that one would leave money
 * that may be real with nothing to settle it.
 */

class OverdueTestAttempt extends PaymentAttempt
{
    protected $table = 'overdue_test_attempts';

    public function awaitsReview(): bool
    {
        return (bool) $this->getAttribute('awaiting');
    }

    protected function attemptSucceedHook(): void {}

    protected function attemptFailedHook(): void {}
}

beforeEach(function () {
    Http::fake(['*' => Http::response(['ok' => true, 'result' => true])]);
    Schema::create('overdue_test_attempts', function ($table) {
        $table->id();
        $table->boolean('awaiting')->default(false);
        $table->string('status')->nullable();
        $table->timestamps();
    });

    $this->bot = $this->makeBot();
    $this->member = $this->makeBotUser($this->bot, 7401);
});

function overdueInvoice(object $test, ?PaymentAttempt $attempt = null): Invoice
{
    $invoice = Invoice::create([
        'bot_id' => $test->bot->id,
        'bot_user_id' => $test->member->id,
        'payable_type' => get_class($test->member),
        'payable_id' => $test->member->id,
        'price' => 5000,
    ]);

    if ($attempt !== null) {
        $invoice->paymentAttempt()->associate($attempt)->save();
    }

    DB::table('invoices')->where('id', $invoice->id)->update(['created_at' => now()->subDays(2)]);

    return $invoice;
}

it('fails an invoice left unpaid for a day', function () {
    $invoice = overdueInvoice($this);

    $this->artisan(MarkOverdueInvoicesAsFailed::class)->assertSuccessful();

    expect($invoice->fresh()->status)->toBe('failed');
});

it('fails an overdue invoice whose payment was never sent for review', function () {
    $invoice = overdueInvoice($this, OverdueTestAttempt::create(['awaiting' => false]));

    $this->artisan(MarkOverdueInvoicesAsFailed::class)->assertSuccessful();

    expect($invoice->fresh()->status)->toBe('failed');
});

it('leaves an overdue invoice pending while its payment awaits review', function () {
    $invoice = overdueInvoice($this, OverdueTestAttempt::create(['awaiting' => true]));

    $this->artisan(MarkOverdueInvoicesAsFailed::class)->assertSuccessful();

    expect($invoice->fresh()->status)->toBe('pending');
});
