<?php

namespace TelegramBotEssentials\Billing\Web;

use Filament\Contracts\Plugin;
use Filament\Panel;
use TelegramBotEssentials\Billing\Web\Manage\InvoiceResource;
use TelegramBotEssentials\Billing\Web\Manage\OfferResource;

class BillingManagePlugin implements Plugin
{
    public function getId(): string
    {
        return 'tbe-billing-manage';
    }

    public function register(Panel $panel): void
    {
        $panel->resources([InvoiceResource::class, OfferResource::class]);
    }

    public function boot(Panel $panel): void {}
}
