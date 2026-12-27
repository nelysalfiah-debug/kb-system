<x-filament-panels::page>
    <x-filament::section>
        <form method="get" action="{{ route('cetak.laporan') }}" target="_blank"
              style="display:flex;flex-wrap:wrap;gap:1rem;align-items:center">
            <label for="bulan">Bulan laporan</label>
            <x-filament::input.wrapper>
                <x-filament::input type="month" id="bulan" name="bulan" value="{{ now()->format('Y-m') }}" required />
            </x-filament::input.wrapper>
            <x-filament::button type="submit" icon="heroicon-o-printer">Buka laporan</x-filament::button>
        </form>
    </x-filament::section>
</x-filament-panels::page>
