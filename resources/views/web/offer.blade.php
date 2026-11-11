<x-filament-panels::page>
    @php($offer = $this->offer())
    @php($R = \TelegramBotEssentials\Billing\Web\Manage\InvoiceResource::class)
    <div class="grid gap-6">
        <x-filament::section>
            <x-tbe::facts>
                <x-tbe::fact :label="__('tbe-billing::web.discount')" :value="\TelegramBotEssentials\Billing\Web\Manage\OfferResource::discount($offer)" />
                <x-tbe::fact :label="__('tbe-billing::web.fields.min_price')" :value="$offer->min_price !== null ? $R::money($offer->min_price) : null" />
                <x-tbe::fact :label="__('tbe-billing::web.fields.max_price')" :value="$offer->max_price !== null ? $R::money($offer->max_price) : null" />
                <x-tbe::fact :label="__('tbe-billing::web.fields.usage_limit')" :value="$offer->usage_limit" />
                <x-tbe::fact :label="__('tbe-billing::web.fields.usage_limit_per_user')" :value="$offer->usage_limit_per_user" />
                <x-tbe::fact :label="__('tbe-billing::web.expires')"><x-tbe::when :at="$offer->expires_at" exact /></x-tbe::fact>
                <x-tbe::fact :label="__('tbe-billing::web.enabled')">
                    <x-filament::badge :color="$offer->is_enabled && ! $offer->isExpired() ? 'success' : 'gray'">{{ $offer->isExpired() ? __('tbe-billing::web.expired') : ($offer->is_enabled ? __('tbe-billing::web.on') : __('tbe-billing::web.off')) }}</x-filament::badge>
                </x-tbe::fact>
            </x-tbe::facts>
        </x-filament::section>
        <x-filament::section>
            <x-slot name="heading">{{ __('tbe-billing::web.usage', ['count' => $this->redeemedCount(), 'total' => $this->totalDiscount()]) }}</x-slot>
            @forelse ($this->recent() as $redemption)
                <x-tbe::row>
                    <span>{{ $R::memberName($redemption->botUser) }}</span>
                    <span>{{ $R::money($redemption->amount_applied) }}</span>
                    <x-tbe::when :at="$redemption->created_at" />
                </x-tbe::row>
            @empty
                <x-tbe::empty>{{ __('tbe-billing::offers.main.text.noRedemptions') }}</x-tbe::empty>
            @endforelse
        </x-filament::section>
    </div>
</x-filament-panels::page>
