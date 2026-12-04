<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Services\StatistikSiswa;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Validator;
use Livewire\Component;

class DashboardStatistikSiswa extends Component
{
    public string $umurMin = '';

    public string $umurMax = '';

    public string $perTanggal = '';

    public function mount(): void
    {
        $this->perTanggal = today()->toDateString();
    }

    public function resetFilter(): void
    {
        $this->reset('umurMin', 'umurMax');
        $this->perTanggal = today()->toDateString();
    }

    public function render(): View
    {
        // Input filter yang tidak valid diabaikan (statistik tetap tampil tanpa filter), bukan dipercaya.
        $sah = Validator::make(
            ['umurMin' => $this->umurMin, 'umurMax' => $this->umurMax, 'perTanggal' => $this->perTanggal],
            ['umurMin' => 'nullable|integer|between:0,30', 'umurMax' => 'nullable|integer|between:0,30', 'perTanggal' => 'required|date_format:Y-m-d'],
        )->passes();

        $min = $sah && $this->umurMin !== '' ? (int) $this->umurMin : null;
        $max = $sah && $this->umurMax !== '' ? (int) $this->umurMax : null;
        if ($min !== null && $max !== null && $min > $max) {
            [$min, $max] = [$max, $min];
        }
        $per = $sah ? Carbon::createFromFormat('Y-m-d', $this->perTanggal)->startOfDay() : today();

        return view('livewire.dashboard-statistik-siswa', [
            'stat' => (new StatistikSiswa)->hitung($min, $max, $per),
            'sah' => $sah,
            'min' => $min,
            'max' => $max,
            'per' => $per,
        ]);
    }
}
