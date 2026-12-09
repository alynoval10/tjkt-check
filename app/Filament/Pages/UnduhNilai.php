<?php

namespace App\Filament\Pages;

use App\Exports\NilaiSiswaExport;
use App\Models\Kelas;
use App\Models\Kelulusan;
use App\Models\Materi;
use App\Models\Siswa;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use UnitEnum;

class UnduhNilai extends Page
{
    protected string $view = 'filament.pages.unduh-nilai';

    protected static ?string $title = 'Unduh Nilai';

    protected static ?string $navigationLabel = 'Unduh Nilai';

    protected static string|UnitEnum|null $navigationGroup = 'Penilaian';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowDownTray;

    protected static ?int $navigationSort = 3;

    public string $kelasId = 'semua';

    public string $materiId = 'semua';

    public string $format = 'lengkap';

    public function updatedKelasId(): void
    {
        $this->materiId = 'semua';
    }

    protected function getViewData(): array
    {
        $kelas = $this->kelasId === 'semua' ? null : Kelas::query()->where('is_active', true)->find($this->kelasId);

        return [
            'kelasOptions' => Kelas::query()->where('is_active', true)->orderBy('tingkat')->orderBy('nama')->pluck('nama', 'id'),
            'materiOptions' => $kelas
                ? Materi::query()->where('tingkat', $kelas->tingkat)->orderBy('nama')->pluck('nama', 'id')
                : collect(),
        ];
    }

    public function download(): BinaryFileResponse
    {
        $kelas = $this->kelasId === 'semua'
            ? Kelas::query()->where('is_active', true)->orderBy('tingkat')->orderBy('nama')->get()
            : Kelas::query()->where('is_active', true)->whereKey($this->kelasId)->get();

        abort_if($kelas->isEmpty(), 404, 'Kelas tidak ditemukan.');

        $materiTerpilih = $this->materiId === 'semua' ? null : Materi::query()->find($this->materiId);
        if ($materiTerpilih && ($kelas->count() !== 1 || $materiTerpilih->tingkat !== $kelas->first()->tingkat)) {
            abort(422, 'Materi tidak sesuai dengan kelas yang dipilih.');
        }

        $rows = [];
        $ringkasSiswa = [];
        $ringkasMateri = [];
        foreach ($kelas as $rombel) {
            $materis = $materiTerpilih
                ? collect([$materiTerpilih])
                : Materi::query()->where('tingkat', $rombel->tingkat)->orderBy('kode')->get();
            if ($materis->isEmpty()) {
                continue;
            }

            foreach ($materis as $materi) {
                $ringkasMateri[$materi->id] = $materi->kode.' - '.$materi->nama;
            }

            $siswas = Siswa::query()->where('kelas_id', $rombel->id)->where('status', 'aktif')->orderBy('nama')->get();
            $nilaiTerakhir = Kelulusan::query()
                ->whereIn('siswa_id', $siswas->pluck('id'))
                ->whereIn('materi_id', $materis->pluck('id'))
                ->with('periodeAkademik:id,tahun_ajaran,semester')
                ->orderByDesc('id')
                ->get()
                ->unique(fn (Kelulusan $nilai): string => "{$nilai->siswa_id}:{$nilai->materi_id}")
                ->keyBy(fn (Kelulusan $nilai): string => "{$nilai->siswa_id}:{$nilai->materi_id}");

            foreach ($siswas as $siswa) {
                $ringkasSiswa[$siswa->id] ??= [
                    'dasar' => [$rombel->nama, $rombel->tingkat, (string) $siswa->nis, $siswa->nama],
                    'nilai' => [],
                ];

                foreach ($materis as $materi) {
                    $nilai = $nilaiTerakhir->get("{$siswa->id}:{$materi->id}");
                    $ringkasSiswa[$siswa->id]['nilai'][$materi->id] = $nilai?->nilai === null
                        ? 'Belum Diuji'
                        : $nilai->nilai;
                    $rows[] = [
                        $rombel->nama, $rombel->tingkat, (string) $siswa->nis, $siswa->nama,
                        $materi->kode, $materi->nama, $nilai?->nilai,
                        $nilai?->nilai === null ? 'Belum Diuji' : ($nilai->nilai >= 75 ? 'Lulus' : 'Remedial'),
                        $nilai?->tanggal_uji?->format('Y-m-d'), $nilai?->periodeAkademik?->label, $nilai?->catatan,
                    ];
                }
            }
        }

        if ($this->format === 'ringkas' && $ringkasSiswa !== []) {
            ksort($ringkasMateri);
            $headings = array_merge(['Kelas', 'Tingkat', 'NIS', 'Nama Siswa'], array_values($ringkasMateri));
            $rows = array_map(
                fn (array $siswa): array => array_merge(
                    $siswa['dasar'],
                    array_map(fn (int|string $materiId): int|string => $siswa['nilai'][$materiId] ?? '', array_keys($ringkasMateri)),
                ),
                array_values($ringkasSiswa),
            );
        } else {
            $headings = null;
        }

        if ($rows === []) {
            Notification::make()->title('Tidak ada siswa atau materi untuk diunduh')->warning()->send();

            return Excel::download(new NilaiSiswaExport([]), 'nilai-kosong.xlsx');
        }

        $namaFile = 'nilai'.($this->kelasId === 'semua' ? '-semua-kelas' : '-kelas-'.$kelas->first()->id)
            .($materiTerpilih ? '-materi-'.$materiTerpilih->id : '-semua-materi')
            .($this->format === 'ringkas' ? '-ringkas' : '-lengkap').'.xlsx';

        $export = $headings
            ? new NilaiSiswaExport($rows, $headings)
            : new NilaiSiswaExport($rows);

        return Excel::download($export, $namaFile);
    }
}
