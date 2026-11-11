<x-filament-panels::page>
    @php($invoice = $this->invoice())
    @php($R = \TelegramBotEssentials\Billing\Web\Manage\InvoiceResource::class)
    <div class="grid gap-6">
        @if ($invoice->needsFulfillment())
            <x-filament::section icon="heroicon-o-exclamation-triangle" icon-color="danger">
                <x-slot name="heading">{{ __('tbe-billing::web.not_delivered') }}</x-slot>
                <p>{{ $invoice->getAttribute('fulfillment_error') }}</p>
            </x-filament::section>
        @endif
        <x-filament::section>
            <x-tbe::facts>
                <x-tbe::fact :label="__('tbe-billing::web.member')" :value="$R::memberName($invoice->botUser)" />
                <x-tbe::fact :label="__('tbe-billing::web.for')" :value="$this->kind()" />
                <x-tbe::fact :label="__('tbe-billing::web.price')" :value="$R::money($invoice->price)" />
                <x-tbe::fact :label="__('tbe-billing::web.status')">
                    <x-filament::badge :color="$R::statusColor($invoice->status)">{{ $R::statusLabel($invoice->status) }}</x-filament::badge>
                </x-tbe::fact>
                @if ($invoice->offer)
                    <x-tbe::fact :label="__('tbe-billing::web.offer')"><code>{{ $invoice->offer->code }}</code> · {{ $R::money($invoice->original_price) }} → {{ $R::money($invoice->price) }}</x-tbe::fact>
                @endif
                <x-tbe::fact :label="__('tbe-billing::web.payment')" :value="$invoice->paymentAttempt ? class_basename($invoice->paymentAttempt).' #'.$invoice->paymentAttempt->getKey().' · '.($invoice->paymentAttempt->status ?? '—') : null" />
                <x-tbe::fact :label="__('tbe-billing::web.created')"><x-tbe::when :at="$invoice->created_at" exact /></x-tbe::fact>
            </x-tbe::facts>
        </x-filament::section>
        <x-filament::section>
            <x-slot name="heading">{{ __('tbe-billing::web.order') }}</x-slot>
            <p style="white-space:pre-line;">{{ $this->description() }}</p>
        </x-filament::section>
    </div>
</x-filament-panels::page>
