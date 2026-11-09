<?php

namespace TelegramBotEssentials\Billing\Web\Widgets;

use Filament\Widgets\ChartWidget;
use TelegramBotEssentials\Billing\Models\Invoice;
use TelegramBotEssentials\Billing\Services\InvoiceStats;
use TelegramBotEssentials\Essence\Web\Filament\Concerns\GuardsWidget;
use TelegramBotEssentials\Essence\Web\Filament\DailySeries;

/** Money paid each day, stacked by what it paid for. */
class RevenueChart extends ChartWidget
{
    use GuardsWidget;

    protected static ?string $ability = 'billing.invoices.manage';

    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 'full';

    protected ?string $maxHeight = '300px';

    public ?string $filter = '30d';

    /** Distinct colours for up to eight kinds of order; more repeat. */
    private const COLORS = ['#22c55e', '#3b82f6', '#f59e0b', '#a855f7', '#ef4444', '#14b8a6', '#ec4899', '#84cc16'];

    public function getHeading(): string
    {
        return (string) __('tbe-billing::web.charts.revenue');
    }

    /** @return array<string, string> */
    protected function getFilters(): array
    {
        return DailySeries::ranges();
    }

    /** @return array<string, mixed> */
    protected function getData(): array
    {
        $days = DailySeries::days($this->filter);
        $paid = Invoice::query()->where('status', 'paid');
        $types = (clone $paid)->where('updated_at', '>=', now()->subDays($days))->distinct()->pluck('payable_type')
            ->filter(fn (mixed $type): bool => is_string($type))->values();

        $datasets = [];
        $labels = [];
        foreach ($types as $i => $type) {
            $series = DailySeries::of((clone $paid)->where('payable_type', $type), 'updated_at', $days, 'price');
            $labels = DailySeries::labels($series);
            $datasets[] = [
                'label' => InvoiceStats::labelFor($type),
                'data' => array_values($series),
                'backgroundColor' => self::COLORS[$i % count(self::COLORS)],
                'stack' => 'revenue',
            ];
        }

        return ['datasets' => $datasets, 'labels' => $labels ?: DailySeries::labels(DailySeries::of($paid, 'updated_at', $days))];
    }

    protected function getType(): string
    {
        return 'bar';
    }

    /** @return array<string, mixed> */
    protected function getOptions(): array
    {
        return ['scales' => ['x' => ['stacked' => true], 'y' => ['stacked' => true]]];
    }
}
