<?php

namespace TelegramBotEssentials\Billing\Web\Manage;

use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Support\Icons\Heroicon;
use TelegramBotEssentials\Billing\Models\Invoice;
use TelegramBotEssentials\Billing\Services\InvoiceAdmin;
use TelegramBotEssentials\Billing\Services\InvoiceStats;
use TelegramBotEssentials\Essence\Web\Filament\Concerns\GuardsResourcePage;
use Throwable;

/** One invoice: what it was for, its payment, a discount if any, and the bot's status buttons. */
class ViewInvoice extends Page
{
    use GuardsResourcePage;
    use InteractsWithRecord;

    protected static string $resource = InvoiceResource::class;

    protected string $view = 'tbe-billing::web.invoice';

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);
    }

    public function invoice(): Invoice
    {
        return Invoice::query()->with(['botUser.telegramUser', 'offer', 'paymentAttempt'])->whereKey($this->getRecord()->getKey())->firstOrFail();
    }

    public function getTitle(): string
    {
        return (string) __('tbe-billing::web.invoice_title', ['id' => $this->invoice()->id]);
    }

    public function kind(): string
    {
        return InvoiceStats::labelFor($this->invoice()->payable_type);
    }

    /** What the order says about itself; an order whose package is gone has nothing to say. */
    public function description(): string
    {
        try {
            $description = $this->invoice()->payable?->getAttribute('description');

            return is_string($description) && $description !== '' ? $description : '—';
        } catch (Throwable) {
            return '—';
        }
    }

    /** @return array<Action> */
    protected function getHeaderActions(): array
    {
        $actions = [
            Action::make('retry')
                ->label((string) __('tbe-billing::web.retry'))
                ->icon(Heroicon::OutlinedArrowPath)
                ->color('danger')
                ->visible(fn (): bool => $this->invoice()->needsFulfillment())
                ->requiresConfirmation()
                ->action(function (InvoiceAdmin $admin): void {
                    $done = inBotLocale(fn () => $admin->retryFulfillment($this->invoice()));
                    $done === true
                        ? Notification::make()->title((string) __('tbe-billing::manage_invoices.alerts.fulfilled'))->success()->send()
                        : Notification::make()->title((string) __('tbe-billing::manage_invoices.alerts.still_not_fulfilled'))->danger()->send();
                }),
        ];

        foreach (InvoiceAdmin::STATUSES as $status) {
            $actions[] = Action::make('mark_'.$status)
                ->label((string) __('tbe-billing::web.mark.'.$status))
                ->color(InvoiceResource::statusColor($status))
                ->outlined()
                ->visible(fn (): bool => $this->invoice()->status !== $status)
                ->requiresConfirmation()
                ->modalDescription((string) __('tbe-billing::web.mark_confirm.'.$status))
                // The buyer hears about it in the bot's language, not the panel's.
                ->action(function (InvoiceAdmin $admin) use ($status): void {
                    inBotLocale(fn () => $admin->setStatus($this->invoice(), $status));
                    Notification::make()->title((string) __('tbe-billing::web.marked', ['status' => InvoiceResource::statusLabel($status)]))->success()->send();
                });
        }

        return $actions;
    }
}
