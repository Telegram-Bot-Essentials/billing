<x-filament-panels::page>
    @php($offer = $this->offer())
    @php($R = \TelegramBotEssentials\Billing\Web\Manage\InvoiceResource::class)
    <div class="grid gap-6">
        <x-filament::section>
            <dl style="display:grid;grid-template-columns:repeat(auto-fit,minmax(11rem,1fr));gap:1rem;">
                <div><dt style="font-size:.875rem;opacity:.7;">{{ __('tbe-billing::web.discount') }}</dt><dd style="font-weight:600;">{{ \TelegramBotEssentials\Billing\Web\Manage\OfferResource::discount($offer) }}</dd></div>
                <div><dt style="font-size:.875rem;opacity:.7;">{{ __('tbe-billing::web.fields.min_price') }}</dt><dd style="font-weight:600;">{{ $offer->min_price !== null ? $R::money($offer->min_price) : '—' }}</dd></div>
                <div><dt style="font-size:.875rem;opacity:.7;">{{ __('tbe-billing::web.fields.max_price') }}</dt><dd style="font-weight:600;">{{ $offer->max_price !== null ? $R::money($offer->max_price) : '—' }}</dd></div>
                <div><dt style="font-size:.875rem;opacity:.7;">{{ __('tbe-billing::web.fields.usage_limit') }}</dt><dd style="font-weight:600;">{{ $offer->usage_limit ?? '—' }}</dd></div>
                <div><dt style="font-size:.875rem;opacity:.7;">{{ __('tbe-billing::web.fields.usage_limit_per_user') }}</dt><dd style="font-weight:600;">{{ $offer->usage_limit_per_user ?? '—' }}</dd></div>
                <div><dt style="font-size:.875rem;opacity:.7;">{{ __('tbe-billing::web.expires') }}</dt><dd style="font-weight:600;">{{ $offer->expires_at?->format('Y-m-d H:i') ?? '—' }}</dd></div>
                <div><dt style="font-size:.875rem;opacity:.7;">{{ __('tbe-billing::web.enabled') }}</dt><dd><x-filament::badge :color="$offer->is_enabled && ! $offer->isExpired() ? 'success' : 'gray'">{{ $offer->isExpired() ? __('tbe-billing::web.expired') : ($offer->is_enabled ? __('tbe-billing::web.on') : __('tbe-billing::web.off')) }}</x-filament::badge></dd></div>
            </dl>
        </x-filament::section>
        <x-filament::section>
            <x-slot name="heading">{{ __('tbe-billing::web.usage', ['count' => $this->redeemedCount(), 'total' => $this->totalDiscount()]) }}</x-slot>
            @forelse ($this->recent() as $redemption)
                <div style="display:flex;gap:1rem;justify-content:space-between;padding:.375rem 0;border-bottom:1px solid rgb(127 127 127 / .15);">
                    <span>{{ $R::memberName($redemption->botUser) }}</span>
                    <span>{{ $R::money($redemption->amount_applied) }}</span>
                    <span style="opacity:.7;">{{ $redemption->created_at?->format('Y-m-d') }}</span>
                </div>
            @empty
                <p style="opacity:.7;">{{ __('tbe-billing::offers.main.text.noRedemptions') }}</p>
            @endforelse
        </x-filament::section>
    </div>
</x-filament-panels::page>
