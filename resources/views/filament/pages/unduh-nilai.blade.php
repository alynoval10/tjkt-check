<x-filament-panels::page>
    <x-filament::section>
        <x-slot name="heading">Unduh Nilai Siswa</x-slot>
        <x-slot name="description">File Excel berisi nilai terbaru setiap siswa pada tiap materi, termasuk status belum diuji.</x-slot>

        <div class="grid gap-4 md:grid-cols-3">
            <div>
                <label for="kelas-nilai" class="mb-2 block text-sm font-medium">Kelas</label>
                <x-filament::input.wrapper>
                    <x-filament::input.select id="kelas-nilai" wire:model.live="kelasId">
                        <option value="semua">Semua Kelas</option>
                        @foreach ($kelasOptions as $id => $nama)
                            <option value="{{ $id }}">{{ $nama }}</option>
                        @endforeach
                    </x-filament::input.select>
                </x-filament::input.wrapper>
            </div>

            <div>
                <label for="materi-nilai" class="mb-2 block text-sm font-medium">Materi</label>
                <x-filament::input.wrapper>
                    <x-filament::input.select id="materi-nilai" wire:model="materiId" :disabled="$kelasId === 'semua'">
                        <option value="semua">Semua Materi</option>
                        @foreach ($materiOptions as $id => $nama)
                            <option value="{{ $id }}">{{ $nama }}</option>
                        @endforeach
                    </x-filament::input.select>
                </x-filament::input.wrapper>
                @if ($kelasId === 'semua')
                    <p class="mt-1 text-xs text-gray-500">Pilih kelas untuk mengunduh satu materi tertentu.</p>
                @endif
            </div>

            <div>
                <label for="format-nilai" class="mb-2 block text-sm font-medium">Versi File</label>
                <x-filament::input.wrapper>
                    <x-filament::input.select id="format-nilai" wire:model="format">
                        <option value="lengkap">Lengkap — detail nilai, tanggal, periode, dan catatan</option>
                        <option value="ringkas">Ringkas — satu baris per siswa, nilai per materi</option>
                    </x-filament::input.select>
                </x-filament::input.wrapper>
            </div>
        </div>

        <div class="mt-6 flex justify-end">
            <x-filament::button icon="heroicon-o-arrow-down-tray" wire:click="download" wire:loading.attr="disabled" wire:target="download">
                Unduh Excel
            </x-filament::button>
        </div>
    </x-filament::section>
</x-filament-panels::page>
