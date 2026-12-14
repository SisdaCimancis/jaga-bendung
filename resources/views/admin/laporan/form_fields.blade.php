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

    // Kumpulkan rembesan tambahan (mulai dari rembesan_2 lalu rembesan_tambahan[])
    $rembesan2Val = $val('rembesan_2');
    $hasRembesan2 = $rembesan2Val !== '';

    $extraRembesanOld = old('rembesan_tambahan');
    if (is_array($extraRembesanOld)) {
        $extraRembesanList = array_values(array_map(function ($v) {
            return is_numeric($v) ? str_replace('.', ',', (string) $v) : (string) ($v ?? '');
        }, $extraRembesanOld));
    } elseif (is_array($laporan?->detail_irigasi) && !empty($laporan->detail_irigasi['rembesan_tambahan']) && is_array($laporan->detail_irigasi['rembesan_tambahan'])) {
        $extraRembesanList = array_values(array_map(function ($v) {
            return is_numeric($v) ? str_replace('.', ',', (string) $v) : (string) ($v ?? '');
        }, $laporan->detail_irigasi['rembesan_tambahan']));
    } else {
        $extraRembesanList = [];
    }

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
    $isJatigede = str_contains($namaBendunganLower, 'jatigede');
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

@once
<style>
    .wf-section{border:1px solid #d6e6f2;border-radius:16px;background:#fff;margin-bottom:16px;overflow:hidden}
    .wf-title{display:flex;align-items:center;justify-content:space-between;gap:10px;padding:12px 16px;background:#eef7fe;border-bottom:1px solid #d6e6f2;color:#0f2f4a;font-size:14px;font-weight:800}
    .wf-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(210px,1fr));gap:14px;padding:16px}
    .wf-field{display:flex;flex-direction:column;justify-content:flex-end;gap:6px;color:#3f5f78;font-size:12px;font-weight:600}
    .wf-input{width:100%;height:42px;box-sizing:border-box;padding:0 12px;border:1.5px solid #d6e6f2;border-radius:10px;background:#f7fbff;color:#0f2f4a;font-size:14px;font-weight:500}
    .wf-input:focus{outline:none;border-color:#0a74c9;background:#fff;box-shadow:0 0 0 3px rgba(10,116,201,.18)}
    .wf-input[data-formula="1"]{background:#f0f9ff;border-color:#bae6fd;font-weight:700;color:#075985}
    .wf-input::placeholder{color:#9ab0c2}
    .wf-req{color:#dc2626}
    .wf-hint{font-size:11px;font-weight:500;color:#64748b}
    .wf-btn-add{display:inline-flex;align-items:center;gap:6px;padding:6px 12px;border-radius:9px;border:1px solid #0a74c9;background:#0a74c9;color:#fff;font-size:12px;font-weight:700;cursor:pointer}
    .wf-btn-add:hover{background:#085c9f}
    .wf-extra-wrap{display:flex;align-items:center;gap:6px}
    .wf-btn-del{height:42px;min-width:38px;padding:0 10px;border-radius:10px;border:1px solid #fecaca;background:#fef2f2;color:#dc2626;font-weight:800;cursor:pointer}
    .wf-btn-del:hover{background:#dc2626;color:#fff}
    .wf-status{display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:10px;padding:12px 16px;border-top:1px solid #d6e6f2;background:#f7fbff;color:#3f5f78;font-size:12px}
    .wf-pill{display:inline-block;margin-left:6px;padding:4px 14px;border-radius:99px;border:1px solid #cbd5e1;background:#fff;color:#334155;font-weight:800}
    .wf-pill[data-status="WASPADA"]{background:#22c55e;border-color:#22c55e;color:#fff}
    .wf-pill[data-status="SIAGA"]{background:#fde047;border-color:#facc15;color:#422006}
    .wf-pill[data-status="AWAS"]{background:#dc2626;border-color:#dc2626;color:#fff}
</style>
@endonce

<div class="js-waduk-form-scope"
     data-waspada="{{ $waspadaBat }}"
     data-siaga="{{ $siagaBat }}"
     data-awas="{{ $awasBat }}"
     data-normal="{{ $normalLabel }}"
     @if(!$laporan) data-auto-ch="1" data-ch-url="{{ route('admin.laporan.curah-hujan') }}" @endif>

    {{-- 1. WAKTU PENGAMATAN --}}
    <section class="wf-section">
        <div class="wf-title"><span>1. Waktu Pengamatan</span></div>
        <div class="wf-grid">
            <label class="wf-field">
                <span>Tanggal Laporan <span class="wf-req">*</span></span>
                <input type="date" name="tanggal_laporan" value="{{ old('tanggal_laporan', $tanggal) }}" class="wf-input" required>
            </label>
            <label class="wf-field">
                <span>Jam Laporan (WIB) <span class="wf-req">*</span></span>
                <input type="time" name="jam_laporan" value="{{ old('jam_laporan', $jam) }}" class="wf-input" required>
            </label>
        </div>
    </section>

    {{-- 2. ELEVASI, VOLUME & TAMPUNGAN --}}
    @php
        $fieldsBagian2 = [
            ['elevasi_man',             'Elevasi MAN (mdpl)',              '0,000',  false, false, null],
            ['elevasi_maw',             'Elevasi MAW (mdpl)',              '0,000',  false, false, null],
            ['elevasi_ma_terkini',      'Elevasi MA Terkini (mdpl)',       '0,000',  true,  false, null],
            ['volume_normal',           'Volume Normal (m³)',              '0,000',  false, false, null],
            ['volume_tampungan_total',  'Volume Tampungan Total (m³)',     '0,000',  false, false, null],
            ['volume_terkini',          'Volume Terkini (m³)',             '0,000',  true,  false, null],
            ['volume_efektif',          'Volume Efektif (m³)',             '0,000',  false, false, null],
            ['volume_efektif_saat_ini', 'Volume Efektif Saat Ini (m³)',    '0,000',  false, false, null],
            ['tampungan_mati',          'Tampungan Mati (m³)',             '0,000',  false, false, null],
            ['elevasi_tampungan_mati',  'Elevasi Tampungan Mati (mdpl)',   '0,000',  false, false, null],
            ['tampungan_kosong',        'Sisa Volume Tampungan (m³)',      '0,000',  false, true,  'Rumus: Vol. Normal − Vol. Terkini'],
            ['tampungan_lebih',         'Tampungan Lebih (m³)',            '0,000',  false, false, null],
            ['luas_genangan_man',       'Luas Genangan MAN (km²)',         '0,0000', false, false, null],
            ['luas_genangan',           'Luas Genangan Terkini (km²)',     '0,0000', false, false, null],
        ];
    @endphp
    <section class="wf-section">
        <div class="wf-title"><span>2. Elevasi, Volume &amp; Tampungan</span></div>
        <div class="wf-grid">
            @foreach($fieldsBagian2 as [$name, $label, $placeholder, $required, $isFormula, $hint])
                <label class="wf-field">
                    <span>{{ $label }} @if($required) <span class="wf-req">*</span> @endif</span>
                    <input type="text" inputmode="decimal" pattern="[0-9]+(,[0-9]+)?" placeholder="{{ $placeholder }}"
                           name="{{ $name }}" value="{{ $val($name) }}"
                           class="wf-input js-koma-input"
                           @if($isFormula) data-formula="1" @endif
                           {{ $required ? 'required' : '' }}>
                    @if($hint)
                        <span class="wf-hint">{{ $hint }}</span>
                    @endif
                </label>
            @endforeach
        </div>
        <div class="wf-status">
            <span>
                Acuan ({{ $bendungan->nama ?? 'Default' }}):
                Waspada &ge; <strong>{{ number_format($waspadaBat, 3, ',', '.') }}</strong> |
                Siaga &ge; <strong>{{ number_format($siagaBat, 3, ',', '.') }}</strong> |
                Awas &ge; <strong>{{ number_format($awasBat, 3, ',', '.') }}</strong> mdpl
            </span>
            <span>
                Status otomatis:
                <span class="wf-pill js-preview-status" data-status="{{ $previewStatus }}">{{ $previewStatus }}</span>
            </span>
        </div>
    </section>

    {{-- 3. DEBIT, REMBESAN & CUACA --}}
    @php
        $fieldsBagian3BeforeRembesan = [
            ['q_inflow',               'Q-Inflow (m³/det)',                     'decimal', '0,0000', null,              false, null],
            ['q_outflow_irrigation',   'Q-Outflow Irigasi (m³/det)',            'decimal', '0,0000', null,              false, null],
            ['q_outflow_intake_pdam',  'Q-Outflow Intake PDAM (m³/det)',        'decimal', '0,0000', null,              false, null],
            ['q_outflow_spillway',     'Q-Outflow Spillway (m³/det)',           'decimal', '0,0000', null,              false, null],
        ];
        if ($isJatigede) {
            $fieldsBagian3BeforeRembesan[] = ['q_outflow_pww', 'Q-Outflow PWW (m³/det)', 'decimal', '0,0000', null, false, null];
        }
        $fieldsBagian3BeforeRembesan[] = [
            'q_outflow_total',
            'Q-Outflow Jumlah (m³/det)',
            'decimal',
            '0,0000',
            null,
            true,
            $isJatigede ? 'Otomatis: Irigasi + PDAM + Spillway + PWW' : 'Otomatis: Irigasi + PDAM + Spillway',
        ];

        $fieldsBagian3AfterRembesan = [
            ['curah_hujan',            'Curah Hujan (mm)',                      'decimal', '0,00',   null,              false, null],
            ['waktu_hujan',            'Waktu Hujan',                           'text',    null,     null,              false, null],
            ['jam_pengamatan_ch',      'Jam Pengamatan CH (WIB)',               'time',    null,     null,              false, null],
            ['cuaca',                  'Cuaca',                                 'text',    null,     'Cerah / Hujan',   false, null],
            ['kecepatan_angin',        'Kecepatan Angin (km/jam)',              'decimal', '0,00',   null,              false, null],
            ['suhu',                   'Suhu (°C)',                             'decimal', '0,0',    null,              false, null],
        ];
    @endphp
    <section class="wf-section">
        <div class="wf-title">
            <span>3. Debit (Inflow/Outflow), Rembesan &amp; Cuaca</span>
            <button type="button" class="wf-btn-add js-add-rembesan">+ Tambah Rembesan</button>
        </div>
        <div class="wf-grid js-bagian3-grid">
            @foreach($fieldsBagian3BeforeRembesan as [$name, $label, $kind, $placeholder, $extraPlaceholder, $isFormula, $hint])
                <label class="wf-field" data-field-box="{{ $name }}">
                    <span>{{ $label }}</span>
                    <input type="text" inputmode="decimal" pattern="[0-9]+(,[0-9]+)?" placeholder="{{ $placeholder }}"
                           name="{{ $name }}" value="{{ $val($name) }}"
                           class="wf-input js-koma-input"
                           @if($isFormula) data-formula="1" @endif>
                    @if($hint)
                        <span class="wf-hint">{{ $hint }}</span>
                    @endif
                </label>
            @endforeach

            {{-- Rembesan 1 (Selalu tampil) --}}
            <label class="wf-field" data-field-box="rembesan_1">
                <span>Rembesan 1 (Cipoletti-1 / V-notch-1)</span>
                <input type="text" inputmode="decimal" pattern="[0-9]+(,[0-9]+)?" placeholder="0,0000"
                       name="rembesan_1" value="{{ $val('rembesan_1') }}"
                       class="wf-input js-koma-input">
            </label>

            {{-- Rembesan 2 (Muncul jika diklik + Tambah Rembesan atau saat edit jika ada nilainya) --}}
            <div class="wf-field js-rembesan-2-box" data-field-box="rembesan_2" @if(!$hasRembesan2) style="display:none" @endif>
                <span>Rembesan 2 (Cipoletti-2 / V-notch-2)</span>
                <div class="wf-extra-wrap">
                    <input type="text" inputmode="decimal" pattern="[0-9]+(,[0-9]+)?" placeholder="0,0000"
                           name="rembesan_2" value="{{ $rembesan2Val }}"
                           class="wf-input js-koma-input"
                           @if(!$hasRembesan2) disabled @endif>
                    <button type="button" class="wf-btn-del js-remove-rembesan-2" title="Hapus rembesan 2">&times;</button>
                </div>
            </div>

            {{-- Rembesan 3, 4, dst. (Tambahan dinamis ke detail_irigasi['rembesan_tambahan']) --}}
            @foreach($extraRembesanList as $idx => $extraVal)
                @php $noUrut = $idx + 3; @endphp
                <div class="wf-field js-rembesan-extra-item">
                    <span>Rembesan {{ $noUrut }} (Tambahan)</span>
                    <div class="wf-extra-wrap">
                        <input type="text" inputmode="decimal" pattern="[0-9]+(,[0-9]+)?" placeholder="0,0000"
                               name="rembesan_tambahan[]" value="{{ $extraVal }}"
                               class="wf-input js-koma-input js-rembesan-extra-input">
                        <button type="button" class="wf-btn-del js-remove-rembesan" title="Hapus rembesan">&times;</button>
                    </div>
                </div>
            @endforeach

            {{-- Rembesan Jumlah (Selalu di posisi akhir kelompok rembesan) --}}
            <label class="wf-field" data-field-box="rembesan_total">
                <span>Rembesan Jumlah</span>
                <input type="text" inputmode="decimal" pattern="[0-9]+(,[0-9]+)?" placeholder="0,0000"
                       name="rembesan_total" value="{{ $val('rembesan_total') }}"
                       class="wf-input js-koma-input" data-formula="1">
                <span class="wf-hint">Otomatis: total semua rembesan</span>
            </label>

            @foreach($fieldsBagian3AfterRembesan as [$name, $label, $kind, $placeholder, $extraPlaceholder, $isFormula, $hint])
                <label class="wf-field" data-field-box="{{ $name }}">
                    <span>{{ $label }}</span>
                    @if($kind === 'decimal')
                        <input type="text" inputmode="decimal" pattern="[0-9]+(,[0-9]+)?" placeholder="{{ $placeholder }}"
                               name="{{ $name }}" value="{{ $val($name) }}"
                               class="wf-input js-koma-input"
                               @if($isFormula) data-formula="1" @endif>
                    @elseif($kind === 'time')
                        <input type="time" name="{{ $name }}" value="{{ $name === 'jam_pengamatan_ch' ? $jamCh : $val($name) }}" class="wf-input">
                    @else
                        <input type="text" placeholder="{{ $extraPlaceholder }}" name="{{ $name }}" value="{{ $val($name) }}" class="wf-input">
                    @endif
                    @if($hint)
                        <span class="wf-hint">{{ $hint }}</span>
                    @endif
                </label>
            @endforeach
        </div>
        @if(!$laporan)
            <div class="js-ch-info" style="padding:0 16px 14px;font-size:12px;color:#3f5f78"></div>
        @endif
    </section>

    {{-- 4. IRIGASI --}}
    @php
        $fieldsBagian4 = [
            ['periode_tanam',         'Periode Tanam',                'text',    null,     'MT. I / MT. II / MT. III'],
            ['layanan_irigasi_total', 'Layanan Irigasi Total (Ha)',   'decimal', '0,00',   null],
        ];
    @endphp
    <section class="wf-section">
        <div class="wf-title"><span>4. Irigasi</span></div>
        <div class="wf-grid">
            @foreach($fieldsBagian4 as [$name, $label, $kind, $placeholder, $extraPlaceholder])
                <label class="wf-field">
                    <span>{{ $label }}</span>
                    @if($kind === 'decimal')
                        <input type="text" inputmode="decimal" pattern="[0-9]+(,[0-9]+)?" placeholder="{{ $placeholder }}"
                               name="{{ $name }}" value="{{ $val($name) }}" class="wf-input js-koma-input">
                    @else
                        <input type="text" placeholder="{{ $extraPlaceholder }}" name="{{ $name }}" value="{{ $val($name) }}" class="wf-input">
                    @endif
                </label>
            @endforeach
        </div>
    </section>
</div>

<script>
(function () {
    if (window.__wadukKomaInit) {
        return;
    }
    window.__wadukKomaInit = true;

    function bersihkanAngkaKoma(raw) {
        var cleaned = String(raw || '').replace(/[^0-9,.-]/g, '');
        var isNeg = cleaned.indexOf('-') === 0;
        cleaned = cleaned.replace(/-/g, '');
        var parts = cleaned.split(',');
        if (parts.length > 2) {
            cleaned = parts[0] + ',' + parts.slice(1).join('');
        }
        return (isNeg ? '-' : '') + cleaned;
    }

    function parseAngka(valStr) {
        if (valStr === null || valStr === undefined) return NaN;
        var s = String(valStr).trim();
        if (s === '' || s === '-') return NaN;
        s = s.replace(/\s+/g, '');
        if (s.indexOf(',') !== -1) {
            s = s.replace(/\./g, '').replace(',', '.');
        }
        var n = parseFloat(s);
        return Number.isNaN(n) ? NaN : n;
    }

    function formatAngkaId(num, maxDec) {
        if (num === null || num === undefined || Number.isNaN(num)) return '';
        var rounded = Math.round(num * Math.pow(10, maxDec)) / Math.pow(10, maxDec);
        if (Object.is(rounded, -0) || Math.abs(rounded) === 0) rounded = 0;
        var str = rounded.toFixed(maxDec).replace('.', ',');
        if (str.indexOf(',') !== -1) {
            str = str.replace(/0+$/, '').replace(/,$/, '');
        }
        return str || '0';
    }

    function hitungStatus(valStr, scope) {
        var normal  = (scope && scope.dataset.normal) ? scope.dataset.normal : 'NORMAL';
        var waspada = (scope && scope.dataset.waspada) ? parseFloat(scope.dataset.waspada) : 712.65;
        var siaga   = (scope && scope.dataset.siaga) ? parseFloat(scope.dataset.siaga) : 712.8;
        var awas    = (scope && scope.dataset.awas) ? parseFloat(scope.dataset.awas) : 713.57;

        var num = parseAngka(valStr);
        if (Number.isNaN(num)) {
            return normal;
        }
        if (num >= awas) return 'AWAS';
        if (num >= siaga) return 'SIAGA';
        if (num >= waspada) return 'WASPADA';
        return normal;
    }

    function setFormulaValue(input, num, maxDec, force) {
        if (!input) return;
        if (!force && input.dataset.manualOverride === '1') return;
        input.value = formatAngkaId(num, maxDec);
    }

    function hitungRumusScope(scope, changedName) {
        if (!scope) return;

        var elVolNormal  = scope.querySelector('[name="volume_normal"]');
        var elVolTerkini = scope.querySelector('[name="volume_terkini"]');
        var elSisaVol    = scope.querySelector('[name="tampungan_kosong"]');

        if (changedName === 'tampungan_kosong' && elSisaVol) {
            if (elSisaVol.value.trim() === '') {
                delete elSisaVol.dataset.manualOverride;
            } else {
                elSisaVol.dataset.manualOverride = '1';
            }
        }

        if (elSisaVol && elSisaVol.dataset.manualOverride !== '1') {
            var vNorm = parseAngka(elVolNormal ? elVolNormal.value : '');
            var vTerk = parseAngka(elVolTerkini ? elVolTerkini.value : '');
            if (!Number.isNaN(vNorm) && !Number.isNaN(vTerk)) {
                setFormulaValue(elSisaVol, vNorm - vTerk, 3, false);
            } else if (changedName === 'volume_normal' || changedName === 'volume_terkini') {
                elSisaVol.value = '';
            }
        }

        var elQTotal = scope.querySelector('[name="q_outflow_total"]');
        if (changedName === 'q_outflow_total' && elQTotal) {
            if (elQTotal.value.trim() === '') {
                delete elQTotal.dataset.manualOverride;
            } else {
                elQTotal.dataset.manualOverride = '1';
            }
        }

        if (elQTotal && elQTotal.dataset.manualOverride !== '1') {
            var qFields = ['q_outflow_irrigation', 'q_outflow_intake_pdam', 'q_outflow_spillway', 'q_outflow_pww'];
            var qSum = 0;
            var qHasVal = false;
            qFields.forEach(function (fn) {
                var inp = scope.querySelector('[name="' + fn + '"]');
                var n = parseAngka(inp ? inp.value : '');
                if (!Number.isNaN(n)) {
                    qSum += n;
                    qHasVal = true;
                }
            });
            if (qHasVal) {
                setFormulaValue(elQTotal, qSum, 4, false);
            } else if (qFields.indexOf(changedName) !== -1) {
                elQTotal.value = '';
            }
        }

        var elRTotal = scope.querySelector('[name="rembesan_total"]');
        if (changedName === 'rembesan_total' && elRTotal) {
            if (elRTotal.value.trim() === '') {
                delete elRTotal.dataset.manualOverride;
            } else {
                elRTotal.dataset.manualOverride = '1';
            }
        }

        if (elRTotal && elRTotal.dataset.manualOverride !== '1') {
            var rSum = 0;
            var rHasVal = false;

            ['rembesan_1', 'rembesan_2'].forEach(function (fn) {
                var inp = scope.querySelector('[name="' + fn + '"]');
                if (!inp || inp.disabled) return;
                var n = parseAngka(inp.value);
                if (!Number.isNaN(n)) {
                    rSum += n;
                    rHasVal = true;
                }
            });

            scope.querySelectorAll('.js-rembesan-extra-input').forEach(function (inp) {
                if (inp.disabled) return;
                var n = parseAngka(inp.value);
                if (!Number.isNaN(n)) {
                    rSum += n;
                    rHasVal = true;
                }
            });

            if (rHasVal) {
                setFormulaValue(elRTotal, rSum, 4, false);
            } else if (changedName === 'rembesan_1' || changedName === 'rembesan_2' || changedName === 'rembesan_tambahan[]' || changedName === 'rembesan_remove') {
                elRTotal.value = '';
            }
        }
    }

    function refreshExtraRembesanLabels(scope) {
        if (!scope) return;
        var box2 = scope.querySelector('.js-rembesan-2-box');
        var hasBox2 = box2 && box2.style.display !== 'none';
        var startNo = hasBox2 ? 3 : 2;

        scope.querySelectorAll('.js-rembesan-extra-item').forEach(function (item, idx) {
            var span = item.querySelector(':scope > span');
            if (span) {
                span.textContent = 'Rembesan ' + (idx + startNo) + ' (Tambahan)';
            }
        });
    }

    function tambahKolomRembesan(scope) {
        if (!scope) return;
        var grid = scope.querySelector('.js-bagian3-grid');
        if (!grid) return;

        var box2 = scope.querySelector('.js-rembesan-2-box');
        var inp2 = box2 ? box2.querySelector('[name="rembesan_2"]') : null;
        if (box2 && inp2 && box2.style.display === 'none') {
            box2.style.display = '';
            inp2.disabled = false;
            refreshExtraRembesanLabels(scope);
            inp2.focus();
            return;
        }

        var totalExistingExtra = grid.querySelectorAll('.js-rembesan-extra-item').length;
        var noUrut = totalExistingExtra + 3;

        var wrapper = document.createElement('div');
        wrapper.className = 'wf-field js-rembesan-extra-item';
        wrapper.innerHTML =
            '<span>Rembesan ' + noUrut + ' (Tambahan)</span>' +
            '<div class="wf-extra-wrap">' +
                '<input type="text" inputmode="decimal" pattern="[0-9]+(,[0-9]+)?" placeholder="0,0000" ' +
                       'name="rembesan_tambahan[]" value="" class="wf-input js-koma-input js-rembesan-extra-input">' +
                '<button type="button" class="wf-btn-del js-remove-rembesan" title="Hapus rembesan">&times;</button>' +
            '</div>';

        var rTotalBox = grid.querySelector('[data-field-box="rembesan_total"]');
        if (rTotalBox) {
            grid.insertBefore(wrapper, rTotalBox);
        } else {
            grid.appendChild(wrapper);
        }

        refreshExtraRembesanLabels(scope);

        var newInput = wrapper.querySelector('input');
        if (newInput) newInput.focus();
    }

    function prosesInput(target) {
        if (!target || !target.classList || !target.classList.contains('js-koma-input')) {
            return;
        }
        var cleaned = bersihkanAngkaKoma(target.value);
        if (target.value !== cleaned) {
            target.value = cleaned;
        }

        var scope = target.closest('.js-waduk-form-scope');

        if (target.name === 'elevasi_ma_terkini') {
            var badge = scope ? scope.querySelector('.js-preview-status') : document.querySelector('.js-preview-status');
            if (badge) {
                badge.textContent = hitungStatus(target.value, scope);
                badge.dataset.status = badge.textContent;
            }
        }

        hitungRumusScope(scope, target.name);
    }

    document.addEventListener('click', function (e) {
        var addBtn = e.target.closest('.js-add-rembesan');
        if (addBtn) {
            var scope = addBtn.closest('.js-waduk-form-scope');
            tambahKolomRembesan(scope);
            return;
        }

        var delBtn2 = e.target.closest('.js-remove-rembesan-2');
        if (delBtn2) {
            var scope2 = delBtn2.closest('.js-waduk-form-scope');
            var box2 = scope2 ? scope2.querySelector('.js-rembesan-2-box') : null;
            var inp2 = box2 ? box2.querySelector('[name="rembesan_2"]') : null;
            if (box2 && inp2) {
                inp2.value = '';
                inp2.disabled = true;
                box2.style.display = 'none';
            }
            refreshExtraRembesanLabels(scope2);
            hitungRumusScope(scope2, 'rembesan_remove');
            return;
        }

        var delBtn = e.target.closest('.js-remove-rembesan');
        if (delBtn) {
            var scopeDel = delBtn.closest('.js-waduk-form-scope');
            var item = delBtn.closest('.js-rembesan-extra-item');
            if (item) {
                item.remove();
            }
            refreshExtraRembesanLabels(scopeDel);
            hitungRumusScope(scopeDel, 'rembesan_remove');
        }
    });

    document.addEventListener('beforeinput', function (e) {
        var target = e.target;
        if (!target || !target.classList || !target.classList.contains('js-koma-input')) {
            return;
        }
        if (typeof e.data === 'string' && e.data.length > 0) {
            if (/[^0-9,.\-]/.test(e.data)) {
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

    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('.js-waduk-form-scope').forEach(function (scope) {
            hitungRumusScope(scope, null);
        });
    });
})();
</script>

{{-- Isi otomatis curah hujan, jam pengamatan, dan suhu dari API pos (hanya form laporan baru) --}}
<script>
(function () {
    if (window.__wadukAutoCh) return;
    window.__wadukAutoCh = true;

    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('.js-waduk-form-scope[data-auto-ch="1"]').forEach(function (scope) {
            var url   = scope.dataset.chUrl;
            var tgl   = scope.querySelector('[name="tanggal_laporan"]');
            var info  = scope.querySelector('.js-ch-info');
            var names = { curah_hujan: 'curah_hujan', jam_pengamatan_ch: 'jam', suhu: 'suhu' };
            var data  = null;

            function field(n) { return scope.querySelector('[name="' + n + '"]'); }
            function say(msg, ok) {
                if (!info) return;
                info.textContent = msg || '';
                info.style.color = ok ? '#15803d' : '#b45309';
            }

            Object.keys(names).forEach(function (n) {
                var el = field(n);
                if (el) {
                    el.addEventListener('input', function () { delete el.dataset.auto; });
                    el.addEventListener('change', function () { delete el.dataset.auto; });
                }
            });

            function apply() {
                if (!data) return;
                if (!data.ok) { say(data.message, false); return; }

                if (tgl && tgl.value === data.tanggal) {
                    Object.keys(names).forEach(function (n) {
                        var el = field(n), v = data[names[n]];
                        if (!el || v === null || v === undefined) return;
                        if (el.value === '' || el.dataset.auto === '1') {
                            el.value = v;
                            el.dataset.auto = '1';
                        }
                    });
                    say('Curah hujan, jam pengamatan (' + data.jam + ' WIB), dan suhu terisi otomatis dari ' + data.station + '. Masih bisa diubah.', true);
                } else {
                    var el;
                    Object.keys(names).forEach(function (n) {
                        el = field(n);
                        if (el && el.dataset.auto === '1') { el.value = ''; delete el.dataset.auto; }
                    });
                    say('Isi otomatis hanya untuk tanggal pembacaan terakhir API (' + data.tanggal + ').', false);
                }
            }

            fetch(url, {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin'
            })
                .then(function (r) { return r.json(); })
                .then(function (d) { data = d; apply(); })
                .catch(function () {
                    data = { ok: false, message: 'Gagal menghubungi API curah hujan. Isi manual.' };
                    apply();
                });

            if (tgl) tgl.addEventListener('change', apply);
        });
    });
})();
</script>
