@php
    $val = function (string $name, $default = null) use ($laporan) {
        $raw = old($name, $laporan?->{$name} ?? $default);
        if ($raw === null || $raw === '') {
            return '';
        }
        return is_numeric($raw) ? str_replace('.', ',', (string) $raw) : (string) $raw;
    };

    $normalizeTime = function ($rawTime): string {
        $s = trim((string) ($rawTime ?? ''));
        if ($s === '') {
            return '';
        }
        $s = preg_replace('/\s*wib\s*/i', '', $s);
        $s = str_replace('.', ':', $s);
        if (preg_match('/^(\d{1,2}):(\d{2})(?::\d{2})?$/', $s, $m)) {
            $hh = str_pad($m[1], 2, '0', STR_PAD_LEFT);
            $mm = $m[2];
            return $hh . ':' . $mm;
        }
        return '';
    };

    $tanggal = $laporan ? $laporan->tanggal_laporan->toDateString() : now()->toDateString();
    $jam     = $laporan ? substr((string) $laporan->jam_laporan, 0, 5) : now()->format('H:i');

    $jamChRaw = old('jam_pengamatan_ch', $laporan?->jam_pengamatan_ch ?? '');
    $jamCh    = $normalizeTime($jamChRaw);

    $cfg = config('bendungan_status');
    $defaultCfg = $cfg['default'] ?? [
        'normal_label' => 'NORMAL',
        'normal'       => 712.500,
        'waspada'      => 712.650,
        'siaga'        => 712.800,
        'awas'         => 713.570,
    ];

    $activeCfg = $defaultCfg;
    $namaBendunganLower = mb_strtolower((string) ($bendungan->nama ?? ''));
    if ($namaBendunganLower !== '' && !empty($cfg['profiles']) && is_array($cfg['profiles'])) {
        foreach ($cfg['profiles'] as $prof) {
            foreach ($prof['match'] ?? [] as $kw) {
                $kw = mb_strtolower(trim((string) $kw));
                if ($kw !== '' && str_contains($namaBendunganLower, $kw)) {
                    $activeCfg = array_merge($defaultCfg, $prof);
                    break 2;
                }
            }
        }
    }

    $elevasiRaw  = $val('elevasi_ma_terkini');
    $elevasiNum  = $elevasiRaw !== '' ? (float) str_replace(',', '.', str_replace('.', '', $elevasiRaw)) : null;
    $normalLabel = strtoupper((string) ($activeCfg['normal_label'] ?? 'NORMAL'));
    $waspadaBat  = (float) ($activeCfg['waspada'] ?? 712.650);
    $siagaBat    = (float) ($activeCfg['siaga'] ?? 712.800);
    $awasBat     = (float) ($activeCfg['awas'] ?? 713.570);

    if ($elevasiNum === null) {
        $previewStatus = $normalLabel;
    } elseif ($elevasiNum >= $awasBat) {
        $previewStatus = 'AWAS';
    } elseif ($elevasiNum >= $siagaBat) {
        $previewStatus = 'SIAGA';
    } elseif ($elevasiNum >= $waspadaBat) {
        $previewStatus = 'WASPADA';
    } else {
        $previewStatus = $normalLabel;
    }
@endphp

<style>
    .waduk-table-wrap {
        width: 100%;
        overflow-x: auto;
        border-radius: 12px;
        border: 1px solid #cbd5e1;
        margin-bottom: 1.25rem;
        background: #ffffff;
    }
    .waduk-form-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 0.88rem;
    }
    .waduk-form-table thead th {
        background-color: #041c32;
        color: #f5b82e;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.4px;
        padding: 0.65rem 0.9rem;
        border-bottom: 3px solid #f5b82e;
        text-align: left;
        font-size: 0.8rem;
    }
    .waduk-form-table tbody td {
        padding: 0.55rem 0.75rem;
        border-bottom: 1px solid #e2e8f0;
        vertical-align: middle;
    }
    .waduk-form-table tbody tr:nth-child(even) {
        background-color: #f8fafc;
    }
    .waduk-label-cell {
        font-weight: 600;
        color: #041c32;
        width: 28%;
        background-color: rgba(4, 28, 50, 0.025);
    }
    .waduk-input-cell {
        width: 22%;
    }
    .waduk-control {
        width: 100%;
        box-sizing: border-box;
        padding: 0.45rem 0.65rem;
        border: 1px solid #94a3b8;
        border-radius: 8px;
        background-color: #ffffff;
        color: #041c32;
        font-size: 0.88rem;
    }
    .waduk-control:focus {
        outline: none;
        border-color: #041c32;
        box-shadow: 0 0 0 3px rgba(245, 184, 46, 0.35);
    }
    .waduk-req {
        color: #d97706;
        font-weight: 700;
    }
    .waduk-status-bar {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 0.5rem;
        padding: 0.65rem 0.9rem;
        background-color: #f8fafc;
        border-top: 1px solid #e2e8f0;
        font-size: 0.8rem;
        color: #041c32;
    }
    .waduk-status-pill {
        display: inline-block;
        padding: 0.2rem 0.65rem;
        border-radius: 999px;
        font-weight: 800;
        font-size: 0.75rem;
        background-color: #041c32;
        color: #f5b82e;
    }
</style>

<div class="js-waduk-form-scope"
     data-waspada="{{ $waspadaBat }}"
     data-siaga="{{ $siagaBat }}"
     data-awas="{{ $awasBat }}"
     data-normal="{{ $normalLabel }}">

    {{-- 1. WAKTU PENGAMATAN --}}
    <div class="waduk-table-wrap">
        <table class="waduk-form-table">
            <thead>
                <tr>
                    <th colspan="4">1. Waktu Pengamatan</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td class="waduk-label-cell">Tanggal Laporan <span class="waduk-req">*</span></td>
                    <td class="waduk-input-cell">
                        <input type="date" name="tanggal_laporan" value="{{ old('tanggal_laporan', $tanggal) }}" class="waduk-control" required>
                    </td>
                    <td class="waduk-label-cell">Jam Laporan (WIB) <span class="waduk-req">*</span></td>
                    <td class="waduk-input-cell">
                        <input type="time" name="jam_laporan" value="{{ old('jam_laporan', $jam) }}" class="waduk-control" required>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>

    {{-- 2. ELEVASI, VOLUME & TAMPUNGAN --}}
    @php
        $fieldsBagian2 = [
            ['elevasi_man',             'Elevasi MAN (mdpl)',            '0,000',  false],
            ['elevasi_maw',             'Elevasi MAW (mdpl)',            '0,000',  false],
            ['elevasi_ma_terkini',      'Elevasi MA Terkini (mdpl)',     '615,34', true],
            ['volume_normal',           'Volume Normal (m³)',            '0,000',  false],
            ['volume_tampungan_total',  'Volume Tampungan Total (m³)',   '0,000',  false],
            ['volume_terkini',          'Volume Terkini (m³)',           '0,000',  true],
            ['volume_efektif',          'Volume Efektif (m³)',           '0,000',  false],
            ['volume_efektif_saat_ini', 'Volume Efektif Saat Ini (m³)',  '0,000',  false],
            ['tampungan_mati',          'Tampungan Mati (m³)',           '0,000',  false],
            ['elevasi_tampungan_mati',  'Elevasi Tampungan Mati (mdpl)', '0,000',  false],
            ['tampungan_kosong',        'Tampungan Kosong (m³)',         '0,000',  false],
            ['tampungan_lebih',         'Tampungan Lebih (m³)',          '0,000',  false],
            ['luas_genangan_man',       'Luas Genangan MAN (km²)',       '0,0000', false],
            ['luas_genangan',           'Luas Genangan Terkini (km²)',   '0,0000', false],
        ];
    @endphp
    <div class="waduk-table-wrap">
        <table class="waduk-form-table">
            <thead>
                <tr>
                    <th colspan="4">2. Elevasi, Volume &amp; Tampungan (Standar Seragam)</th>
                </tr>
            </thead>
            <tbody>
                @foreach(array_chunk($fieldsBagian2, 2) as $pair)
                    <tr>
                        @foreach($pair as [$name, $label, $placeholder, $required])
                            <td class="waduk-label-cell">
                                {{ $label }}
                                @if($required) <span class="waduk-req">*</span> @endif
                            </td>
                            <td class="waduk-input-cell">
                                <input
                                    type="text"
                                    inputmode="decimal"
                                    pattern="[0-9]+(,[0-9]+)?"
                                    placeholder="{{ $placeholder }}"
                                    name="{{ $name }}"
                                    value="{{ $val($name) }}"
                                    class="waduk-control js-koma-input"
                                    {{ $required ? 'required' : '' }}
                                >
                            </td>
                        @endforeach
                        @if(count($pair) === 1)
                            <td colspan="2"></td>
                        @endif
                    </tr>
                @endforeach
            </tbody>
        </table>
        <div class="waduk-status-bar">
            <span>
                Acuan Config ({{ $bendungan->nama ?? 'Default' }}):
                Waspada &ge; <strong>{{ number_format($waspadaBat, 3, ',', '.') }}</strong> |
                Siaga &ge; <strong>{{ number_format($siagaBat, 3, ',', '.') }}</strong> |
                Awas &ge; <strong>{{ number_format($awasBat, 3, ',', '.') }}</strong> mdpl
            </span>
            <span>
                Status otomatis: <span class="waduk-status-pill js-preview-status">{{ $previewStatus }}</span>
            </span>
        </div>
    </div>

    {{-- 3. DEBIT, REMBESAN & CUACA --}}
    @php
        $fieldsBagian3 = [
            ['q_inflow',               'Q-Inflow (m³/det)',                     'decimal', '0,0000', null],
            ['q_outflow_irrigation',   'Q-Outflow Irigasi (m³/det)',            'decimal', '0,0000', null],
            ['q_outflow_intake_pdam',  'Q-Outflow Intake PDAM (m³/det)',        'decimal', '0,0000', null],
            ['q_outflow_spillway',     'Q-Outflow Spillway (m³/det)',           'decimal', '0,0000', null],
            ['q_outflow_total',        'Q-Outflow Jumlah (m³/det)',             'decimal', '0,0000', null],
            ['rembesan_1',             'Rembesan 1 (Cipoletti-1 / V-notch-1)',  'decimal', '0,0000', null],
            ['rembesan_2',             'Rembesan 2 (Cipoletti-2 / V-notch-2)',  'decimal', '0,0000', null],
            ['rembesan_total',         'Rembesan Jumlah',                       'decimal', '0,0000', null],
            ['curah_hujan',            'Curah Hujan (mm)',                      'decimal', '0,00',   null],
            ['waktu_hujan',            'Waktu Hujan',                           'text',    null,     null],
            ['jam_pengamatan_ch',      'Jam Pengamatan CH (WIB)',               'time',    null,     null],
            ['cuaca',                  'Cuaca',                                 'text',    null,     'Cerah / Hujan'],
            ['kecepatan_angin',        'Kecepatan Angin (km/jam)',              'decimal', '0,00',   null],
            ['suhu',                   'Suhu (°C)',                             'decimal', '0,0',    null],
        ];
    @endphp
    <div class="waduk-table-wrap">
        <table class="waduk-form-table">
            <thead>
                <tr>
                    <th colspan="4">3. Debit (Inflow/Outflow), Rembesan &amp; Cuaca</th>
                </tr>
            </thead>
            <tbody>
                @foreach(array_chunk($fieldsBagian3, 2) as $pair)
                    <tr>
                        @foreach($pair as [$name, $label, $kind, $placeholder, $extraPlaceholder])
                            <td class="waduk-label-cell">{{ $label }}</td>
                            <td class="waduk-input-cell">
                                @if($kind === 'decimal')
                                    <input
                                        type="text"
                                        inputmode="decimal"
                                        pattern="[0-9]+(,[0-9]+)?"
                                        @if($placeholder) placeholder="{{ $placeholder }}" @endif
                                        name="{{ $name }}"
                                        value="{{ $val($name) }}"
                                        class="waduk-control js-koma-input"
                                    >
                                @elseif($kind === 'time')
                                    <input
                                        type="time"
                                        name="{{ $name }}"
                                        value="{{ $name === 'jam_pengamatan_ch' ? $jamCh : $val($name) }}"
                                        class="waduk-control"
                                    >
                                @else
                                    <input
                                        type="text"
                                        @if($extraPlaceholder) placeholder="{{ $extraPlaceholder }}" @endif
                                        name="{{ $name }}"
                                        value="{{ $val($name) }}"
                                        class="waduk-control"
                                    >
                                @endif
                            </td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    {{-- 4. IRIGASI & BATAS STATUS ELEVASI --}}
    @php
        $fieldsBagian4 = [
            ['periode_tanam',         'Periode Tanam',                'text',    null,     'MT. I / MT. II / MT. III'],
            ['layanan_irigasi_total', 'Layanan Irigasi Total (Ha)',   'decimal', '0,00',   null],
            ['batas_normal',          'Batas Normal (mdpl)',          'decimal', '0,000',  null],
            ['batas_waspada',         'Batas Waspada (mdpl)',         'decimal', '0,000',  null],
            ['batas_siaga',           'Batas Siaga (mdpl)',           'decimal', '0,000',  null],
            ['batas_awas',            'Batas Awas (mdpl)',            'decimal', '0,000',  null],
        ];
    @endphp
    <div class="waduk-table-wrap">
        <table class="waduk-form-table">
            <thead>
                <tr>
                    <th colspan="4">4. Irigasi &amp; Batas Status Elevasi</th>
                </tr>
            </thead>
            <tbody>
                @foreach(array_chunk($fieldsBagian4, 2) as $pair)
                    <tr>
                        @foreach($pair as [$name, $label, $kind, $placeholder, $extraPlaceholder])
                            <td class="waduk-label-cell">{{ $label }}</td>
                            <td class="waduk-input-cell">
                                @if($kind === 'decimal')
                                    <input
                                        type="text"
                                        inputmode="decimal"
                                        pattern="[0-9]+(,[0-9]+)?"
                                        @if($placeholder) placeholder="{{ $placeholder }}" @endif
                                        name="{{ $name }}"
                                        value="{{ $val($name) }}"
                                        class="waduk-control js-koma-input"
                                    >
                                @else
                                    <input
                                        type="text"
                                        @if($extraPlaceholder) placeholder="{{ $extraPlaceholder }}" @endif
                                        name="{{ $name }}"
                                        value="{{ $val($name) }}"
                                        class="waduk-control"
                                    >
                                @endif
                            </td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>

<script>
(function () {
    if (window.__wadukKomaInit) {
        return;
    }
    window.__wadukKomaInit = true;

    function bersihkanAngkaKoma(raw) {
        var cleaned = String(raw || '').replace(/[^0-9,]/g, '');
        var parts = cleaned.split(',');
        if (parts.length > 2) {
            cleaned = parts[0] + ',' + parts.slice(1).join('');
        }
        return cleaned;
    }

    function hitungStatus(valStr, scope) {
        var normal  = (scope && scope.dataset.normal) ? scope.dataset.normal : 'NORMAL';
        var waspada = (scope && scope.dataset.waspada) ? parseFloat(scope.dataset.waspada) : 712.65;
        var siaga   = (scope && scope.dataset.siaga) ? parseFloat(scope.dataset.siaga) : 712.8;
        var awas    = (scope && scope.dataset.awas) ? parseFloat(scope.dataset.awas) : 713.57;

        if (!valStr) {
            return normal;
        }
        var num = parseFloat(String(valStr).trim().replace(/\./g, '').replace(',', '.'));
        if (Number.isNaN(num)) {
            return normal;
        }
        if (num >= awas) {
            return 'AWAS';
        }
        if (num >= siaga) {
            return 'SIAGA';
        }
        if (num >= waspada) {
            return 'WASPADA';
        }
        return normal;
    }

    function prosesInput(target) {
        if (!target || !target.classList || !target.classList.contains('js-koma-input')) {
            return;
        }
        var cleaned = bersihkanAngkaKoma(target.value);
        if (target.value !== cleaned) {
            target.value = cleaned;
        }

        if (target.name === 'elevasi_ma_terkini') {
            var scope = target.closest('.js-waduk-form-scope');
            var badge = scope ? scope.querySelector('.js-preview-status') : document.querySelector('.js-preview-status');
            if (badge) {
                badge.textContent = hitungStatus(target.value, scope);
            }
        }
    }

    document.addEventListener('beforeinput', function (e) {
        var target = e.target;
        if (!target || !target.classList || !target.classList.contains('js-koma-input')) {
            return;
        }
        if (typeof e.data === 'string' && e.data.length > 0) {
            if (/[^0-9,.]/.test(e.data)) {
                e.preventDefault();
            }
        }
    }, true);

    document.addEventListener('input', function (e) {
        prosesInput(e.target);
    }, true);

    document.addEventListener('change', function (e) {
        prosesInput(e.target);
    }, true);
})();
</script>