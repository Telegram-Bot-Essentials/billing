<?php

namespace TelegramBotEssentials\Billing\Web\Widgets;

use Filament\Widgets\ChartWidget;
use TelegramBotEssentials\Billing\Services\InvoiceStats;
use TelegramBotEssentials\Essence\Web\Filament\Concerns\GuardsWidget;

/** This month's money split by what it paid for. */
class RevenueByTypeChart extends ChartWidget
{
    use GuardsWidget;

    protected static ?string $ability = 'billing.invoices.manage';

    protected static ?int $sort = 3;

    protected ?string $maxHeight = '260px';

    private const COLORS = ['#22c55e', '#3b82f6', '#f59e0b', '#a855f7', '#ef4444', '#14b8a6', '#ec4899', '#84cc16'];

    public function getHeading(): string
    {
        return (string) __('tbe-billing::web.charts.by_type');
    }

    /** @return array<string, mixed> */
    protected function getData(): array
    {
        $rows = app(InvoiceStats::class)->paidByPayableType();

        return [
            'datasets' => [[
                'data' => $rows->map(fn (mixed $row): float => is_object($row) && is_numeric($row->month_sum ?? null) ? (float) $row->month_sum : 0.0)->values()->all(),
                'backgroundColor' => array_slice(self::COLORS, 0, max(1, $rows->count())),
                'borderWidth' => 0,
            ]],
            'labels' => $rows->map(fn (mixed $row): string => InvoiceStats::labelFor(is_object($row) && is_string($row->payable_type ?? null) ? $row->payable_type : '?'))->values()->all(),
        ];
    }

    protected function getType(): string
    {
        return 'doughnut';
    }

    /** @return array<string, mixed> */
    protected function getOptions(): array
    {
        return ['plugins' => ['legend' => ['position' => 'right']], 'scales' => ['x' => ['display' => false], 'y' => ['display' => false]]];
    }
}
