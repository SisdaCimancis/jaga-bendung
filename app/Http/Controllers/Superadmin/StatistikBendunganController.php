<?php

namespace App\Http\Controllers\Superadmin;

use App\Http\Controllers\Controller;
use App\Models\Bendungan;
use App\Models\Monev;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class StatistikBendunganController extends Controller
{
    public const AVAILABLE_FIELDS = [
        'elevasi_ma_terkini'      => 'Elevasi MA Terkini (mdpl)',
        'elevasi_man'             => 'Elevasi MAN (mdpl)',
        'elevasi_maw'             => 'Elevasi MAW (mdpl)',
        'volume_normal'           => 'Volume Normal (m³)',
        'volume_tampungan_total'  => 'Volume Tampungan Total (m³)',
        'volume_terkini'          => 'Volume Terkini (m³)',
        'volume_efektif'          => 'Volume Efektif (m³)',
        'volume_efektif_saat_ini' => 'Volume Efektif Saat Ini (m³)',
        'tampungan_mati'          => 'Tampungan Mati (m³)',
        'tampungan_kosong'        => 'Tampungan Kosong (m³)',
        'tampungan_lebih'         => 'Tampungan Lebih (m³)',
        'luas_genangan'           => 'Luas Genangan (km²)',
        'q_inflow'                => 'Q-Inflow (m³/det)',
        'q_outflow_total'         => 'Q-Outflow Total (m³/det)',
        'rembesan_total'          => 'Rembesan Total',
        'curah_hujan'             => 'Curah Hujan (mm)',
    ];

    public static function resolveThresholds(Bendungan $bendungan): array
    {
        $config = config('bendungan_status', []);
        $default = $config['default'] ?? [
            'normal_label' => 'NORMAL',
            'normal'       => 712.500,
            'waspada'      => 712.650,
            'siaga'        => 712.800,
            'awas'         => 713.570,
        ];

        $namaLower = Str::lower((string) $bendungan->nama);

        foreach (($config['profiles'] ?? []) as $profile) {
            foreach (($profile['match'] ?? []) as $keyword) {
                if ($keyword !== '' && Str::contains($namaLower, Str::lower($keyword))) {
                    return array_merge($default, $profile);
                }
            }
        }

        return $default;
    }

    public function show(Request $request, Bendungan $bendungan)
    {
        $chartType = $request->input('chart_type', 'line');
        if (!in_array($chartType, ['line', 'bar', 'pie'], true)) {
            $chartType = 'line';
        }

        $defaultFields  = ['elevasi_ma_terkini', 'volume_terkini', 'tampungan_mati'];
        $selectedFields = array_values(array_intersect(
            (array) $request->input('fields', $defaultFields),
            array_keys(self::AVAILABLE_FIELDS)
        ));

        if (empty($selectedFields)) {
            $selectedFields = $defaultFields;
        }

        $startDate = $request->input('start_date', now()->startOfMonth()->toDateString());
        $endDate   = $request->input('end_date', now()->toDateString());

        $rows = Monev::where('bendungan_id', $bendungan->id)
            ->whereDate('tanggal_laporan', '>=', $startDate)
            ->whereDate('tanggal_laporan', '<=', $endDate)
            ->orderBy('tanggal_laporan')
            ->orderBy('jam_laporan')
            ->get();

        $labels = $rows->map(function ($row) {
            return Carbon::parse($row->tanggal_laporan)->format('d M')
                . ' ' . substr((string) $row->jam_laporan, 0, 5);
        })->values();

        $datasets = collect($selectedFields)->map(function ($field) use ($rows) {
            return [
                'label' => self::AVAILABLE_FIELDS[$field],
                'data'  => $rows->pluck($field)
                    ->map(fn ($v) => $v === null ? null : (float) $v)
                    ->values(),
            ];
        })->values();

        $latestOverall = Monev::where('bendungan_id', $bendungan->id)
            ->orderByDesc('tanggal_laporan')
            ->orderByDesc('jam_laporan')
            ->first();

        $latest    = $rows->last() ?? $latestOverall;
        $thresholds = self::resolveThresholds($bendungan);

        $pieLabels = collect($selectedFields)->map(fn ($f) => self::AVAILABLE_FIELDS[$f])->values();
        $pieData   = collect($selectedFields)->map(fn ($f) => (float) ($latest?->{$f} ?? 0))->values();
        $totalRows = $rows->count();

        $availableFields = self::AVAILABLE_FIELDS;

        return view('superadmin.bendungan.statistik', compact(
            'bendungan',
            'chartType',
            'selectedFields',
            'availableFields',
            'startDate',
            'endDate',
            'labels',
            'datasets',
            'pieLabels',
            'pieData',
            'latest',
            'totalRows',
            'thresholds'
        ));
    }
}