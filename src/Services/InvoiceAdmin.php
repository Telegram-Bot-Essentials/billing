<?php

namespace TelegramBotEssentials\Billing\Services;

use TelegramBotEssentials\Billing\Models\Invoice;

/** What an admin does to an invoice by hand, from the bot or the web panel. */
class InvoiceAdmin
{
    public const STATUSES = ['paid', 'pending', 'failed'];

    /**
     * Moves the invoice to $status through its own hooks (a paid one is
     * delivered, a failed one released).
     *
     * @return bool false when it already had that status
     */
    public function setStatus(Invoice $invoice, string $status): bool
    {
        if ($invoice->status === $status) {
            return false;
        }

        match ($status) {
            'paid' => $invoice->markAsPaid(),
            'pending' => $invoice->markAsPending(),
            'failed' => $invoice->markAsFailed(),
            default => throw new \InvalidArgumentException("Unknown invoice status: $status"),
        };

        tbeLog('billing')->audit('Marked invoice #{invoice_id} as {status}', ['invoice_id' => $invoice->getKey(), 'status' => $status]);

        return true;
    }

    /**
     * Tries again to deliver what a paid invoice paid for, as its buyer.
     *
     * @return bool|null null when there was nothing waiting to be delivered
     */
    public function retryFulfillment(Invoice $invoice): ?bool
    {
        if (! $invoice->needsFulfillment()) {
            return null;
        }

        $buyer = $invoice->botUser;
        if ($buyer === null) {
            return false;
        }

        $done = (bool) wHook()->runForUser($buyer, fn () => $invoice->fulfill());

        tbeLog('billing')->audit('Retried fulfillment of invoice #{invoice_id}', ['invoice_id' => $invoice->getKey(), 'succeeded' => $done]);

        return $done;
    }
}
