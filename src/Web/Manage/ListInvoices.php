<?php

namespace TelegramBotEssentials\Billing\Web\Manage;

use Filament\Resources\Pages\ListRecords;
use Illuminate\Support\Collection;
use TelegramBotEssentials\Billing\Services\InvoiceStats;
use TelegramBotEssentials\Essence\Web\Filament\Concerns\GuardsResourcePage;

class ListInvoices extends ListRecords
{
    use GuardsResourcePage;

    protected static string $resource = InvoiceResource::class;

    /** The list, with what was paid for in the last month above it, like the bot's stats. */
    protected string $view = 'tbe-billing::web.invoices';

    /** @return Collection<int, object> */
    public function stats(): Collection
    {
        return app(InvoiceStats::class)->paidByPayableType();
    }
}
