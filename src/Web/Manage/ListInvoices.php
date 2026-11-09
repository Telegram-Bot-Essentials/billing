<?php

namespace TelegramBotEssentials\Billing\Web\Manage;

use Filament\Resources\Pages\ListRecords;
use TelegramBotEssentials\Billing\Web\Widgets\RevenueStats;
use TelegramBotEssentials\Essence\Web\Filament\Concerns\GuardsResourcePage;

class ListInvoices extends ListRecords
{
    use GuardsResourcePage;

    protected static string $resource = InvoiceResource::class;

    protected function getHeaderWidgets(): array
    {
        return [RevenueStats::class];
    }
}
