    @if ($rows->isNotEmpty())
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(14rem,1fr));gap:1rem;">
            @foreach ($rows as $row)
                <x-filament::section>
                    <x-slot name="heading">{{ \TelegramBotEssentials\Billing\Services\InvoiceStats::labelFor($row->payable_type) }}</x-slot>
                    <dl style="display:grid;grid-template-columns:1fr auto;gap:.25rem 1rem;font-size:.9rem;">
                        <dt style="opacity:.7;">{{ __('tbe-billing::web.stats.day') }}</dt><dd>{{ \TelegramBotEssentials\Billing\Web\Manage\InvoiceResource::money($row->day_sum) }}</dd>
                        <dt style="opacity:.7;">{{ __('tbe-billing::web.stats.week') }}</dt><dd>{{ \TelegramBotEssentials\Billing\Web\Manage\InvoiceResource::money($row->week_sum) }}</dd>
                        <dt style="opacity:.7;">{{ __('tbe-billing::web.stats.month') }}</dt><dd style="font-weight:600;">{{ \TelegramBotEssentials\Billing\Web\Manage\InvoiceResource::money($row->month_sum) }}</dd>
                        <dt style="opacity:.7;">{{ __('tbe-billing::web.stats.month_count') }}</dt><dd>{{ number_format((int) $row->month_count) }} · {{ __('tbe-billing::web.stats.buyers', ['count' => number_format((int) $row->month_buyers)]) }}</dd>
                        <dt style="opacity:.7;">{{ __('tbe-billing::web.stats.total') }}</dt><dd>{{ \TelegramBotEssentials\Billing\Web\Manage\InvoiceResource::money($row->total_sum) }}</dd>
                    </dl>
                </x-filament::section>
            @endforeach
        </div>
    @endif
