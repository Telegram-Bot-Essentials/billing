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
            <dl style="display:grid;grid-template-columns:repeat(auto-fit,minmax(11rem,1fr));gap:1rem;">
                <div><dt style="font-size:.875rem;opacity:.7;">{{ __('tbe-billing::web.member') }}</dt><dd style="font-weight:600;">{{ $R::memberName($invoice->botUser) }}</dd></div>
                <div><dt style="font-size:.875rem;opacity:.7;">{{ __('tbe-billing::web.for') }}</dt><dd style="font-weight:600;">{{ $this->kind() }}</dd></div>
                <div><dt style="font-size:.875rem;opacity:.7;">{{ __('tbe-billing::web.price') }}</dt><dd style="font-weight:600;">{{ $R::money($invoice->price) }}</dd></div>
                <div><dt style="font-size:.875rem;opacity:.7;">{{ __('tbe-billing::web.status') }}</dt><dd><x-filament::badge :color="$R::statusColor($invoice->status)">{{ $R::statusLabel($invoice->status) }}</x-filament::badge></dd></div>
                @if ($invoice->offer)
                    <div><dt style="font-size:.875rem;opacity:.7;">{{ __('tbe-billing::web.offer') }}</dt><dd style="font-weight:600;"><code>{{ $invoice->offer->code }}</code> · {{ $R::money($invoice->original_price) }} → {{ $R::money($invoice->price) }}</dd></div>
                @endif
                <div><dt style="font-size:.875rem;opacity:.7;">{{ __('tbe-billing::web.payment') }}</dt><dd style="font-weight:600;">{{ $invoice->paymentAttempt ? class_basename($invoice->paymentAttempt).' #'.$invoice->paymentAttempt->getKey().' · '.($invoice->paymentAttempt->status ?? '—') : '—' }}</dd></div>
                <div><dt style="font-size:.875rem;opacity:.7;">{{ __('tbe-billing::web.created') }}</dt><dd style="font-weight:600;">{{ $invoice->created_at?->format('Y-m-d H:i') }}</dd></div>
            </dl>
        </x-filament::section>
        <x-filament::section>
            <x-slot name="heading">{{ __('tbe-billing::web.order') }}</x-slot>
            <p style="white-space:pre-line;">{{ $this->description() }}</p>
        </x-filament::section>
    </div>
</x-filament-panels::page>
