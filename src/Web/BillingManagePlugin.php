<?php

namespace TelegramBotEssentials\Billing\Web;

use Filament\Contracts\Plugin;
use Filament\Panel;
use TelegramBotEssentials\Billing\Web\Manage\InvoiceResource;
use TelegramBotEssentials\Billing\Web\Manage\OfferResource;
use TelegramBotEssentials\Billing\Web\Widgets\RevenueByTypeChart;
use TelegramBotEssentials\Billing\Web\Widgets\RevenueChart;
use TelegramBotEssentials\Billing\Web\Widgets\RevenueStats;

class BillingManagePlugin implements Plugin
{
    public function getId(): string
    {
        return 'tbe-billing-manage';
    }

    public function register(Panel $panel): void
    {
        $panel->resources([InvoiceResource::class, OfferResource::class]);
        $panel->widgets([RevenueStats::class, RevenueChart::class, RevenueByTypeChart::class]);
    }

    public function boot(Panel $panel): void {}
}
