<x-filament-panels::page>
    @include('tbe-billing::web.stats', ['rows' => $this->stats()])

    {{ $this->content }}
</x-filament-panels::page>
