<?php

namespace TelegramBotEssentials\Billing\Web\Widgets;

use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use TelegramBotEssentials\Billing\Models\Invoice;
use TelegramBotEssentials\Billing\Web\Manage\InvoiceResource;
use TelegramBotEssentials\Essence\Web\Filament\Concerns\GuardsWidget;
use TelegramBotEssentials\Essence\Web\Filament\DailySeries;

/** The month's money at a glance. Paid time is updated_at, as in the bot's stats. */
class RevenueStats extends StatsOverviewWidget
{
    use GuardsWidget;

    protected static ?string $ability = 'billing.invoices.manage';

    protected static ?int $sort = 1;

    // Drawn with the page above the invoice list; the charts load after it.
    protected static bool $isLazy = false;

    /** @return array<Stat> */
    protected function getStats(): array
    {
        $paid = Invoice::query()->where('status', 'paid');
        $month = (clone $paid)->where('updated_at', '>=', now()->subDays(30));
        $previous = (clone $paid)->whereBetween('updated_at', [now()->subDays(60), now()->subDays(30)]);

        $revenue = DailySeries::of(clone $paid, 'updated_at', 30, 'price');
        $sales = DailySeries::of(clone $paid, 'updated_at', 30);
        $total = array_sum($revenue);
        $before = self::number($previous->sum('price'));
        $undelivered = Invoice::query()->where('status', 'paid')->whereNull('fulfilled_at')->count();

        return [
            Stat::make((string) __('tbe-billing::web.charts.revenue_30'), InvoiceResource::money($total))
                ->description(self::change($total, $before))
                ->descriptionIcon($total >= $before ? Heroicon::ArrowTrendingUp : Heroicon::ArrowTrendingDown)
                ->descriptionColor($total >= $before ? 'success' : 'danger')
                ->chart(array_values($revenue))
                ->color('success'),
            Stat::make((string) __('tbe-billing::web.charts.sales_30'), number_format(array_sum($sales)))
                ->description((string) __('tbe-billing::web.stats.buyers', ['count' => number_format((clone $month)->distinct()->count('bot_user_id'))]))
                ->chart(array_values($sales)),
            Stat::make((string) __('tbe-billing::web.charts.pending'), number_format(Invoice::query()->where('status', 'pending')->count()))
                ->color('warning'),
            Stat::make((string) __('tbe-billing::web.undelivered_only'), number_format($undelivered))
                ->color($undelivered > 0 ? 'danger' : 'gray')
                ->url($undelivered > 0 ? InvoiceResource::getUrl('index').'?'.http_build_query(['filters' => ['undelivered' => ['isActive' => true]]]) : null),
        ];
    }

    /** "+12% on the 30 days before", or nothing to compare with. */
    private static function change(float $now, float $before): string
    {
        if ($before <= 0) {
            return (string) __('tbe-billing::web.charts.no_previous');
        }

        $percent = (int) round(($now - $before) * 100 / $before);

        return (string) __('tbe-billing::web.charts.change', ['percent' => ($percent >= 0 ? '+' : '').$percent]);
    }

    private static function number(mixed $value): float
    {
        return is_numeric($value) ? (float) $value : 0.0;
    }
}
