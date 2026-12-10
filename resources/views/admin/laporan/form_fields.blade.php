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

@once
<style>
    .wf-section{border:1px solid #d6e6f2;border-radius:16px;background:#fff;margin-bottom:16px;overflow:hidden}
    .wf-title{padding:12px 16px;background:#eef7fe;border-bottom:1px solid #d6e6f2;color:#0f2f4a;font-size:14px;font-weight:800}
    .wf-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(210px,1fr));gap:14px;padding:16px}
    .wf-field{display:flex;flex-direction:column;justify-content:flex-end;gap:6px;color:#3f5f78;font-size:12px;font-weight:600}
    .wf-input{width:100%;height:42px;box-sizing:border-box;padding:0 12px;border:1.5px solid #d6e6f2;border-radius:10px;background:#f7fbff;color:#0f2f4a;font-size:14px;font-weight:500}
    .wf-input:focus{outline:none;border-color:#0a74c9;background:#fff;box-shadow:0 0 0 3px rgba(10,116,201,.18)}
    .wf-input::placeholder{color:#9ab0c2}
    .wf-req{color:#dc2626}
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
        <div class="wf-title">1. Waktu Pengamatan</div>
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
    <section class="wf-section">
        <div class="wf-title">2. Elevasi, Volume &amp; Tampungan</div>
        <div class="wf-grid">
            @foreach($fieldsBagian2 as [$name, $label, $placeholder, $required])
                <label class="wf-field">
                    <span>{{ $label }} @if($required) <span class="wf-req">*</span> @endif</span>
                    <input type="text" inputmode="decimal" pattern="[0-9]+(,[0-9]+)?" placeholder="{{ $placeholder }}"
                           name="{{ $name }}" value="{{ $val($name) }}" class="wf-input js-koma-input" {{ $required ? 'required' : '' }}>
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
    <section class="wf-section">
        <div class="wf-title">3. Debit (Inflow/Outflow), Rembesan &amp; Cuaca</div>
        <div class="wf-grid">
            @foreach($fieldsBagian3 as [$name, $label, $kind, $placeholder, $extraPlaceholder])
                <label class="wf-field">
                    <span>{{ $label }}</span>
                    @if($kind === 'decimal')
                        <input type="text" inputmode="decimal" pattern="[0-9]+(,[0-9]+)?" placeholder="{{ $placeholder }}"
                               name="{{ $name }}" value="{{ $val($name) }}" class="wf-input js-koma-input">
                    @elseif($kind === 'time')
                        <input type="time" name="{{ $name }}" value="{{ $name === 'jam_pengamatan_ch' ? $jamCh : $val($name) }}" class="wf-input">
                    @else
                        <input type="text" placeholder="{{ $extraPlaceholder }}" name="{{ $name }}" value="{{ $val($name) }}" class="wf-input">
                    @endif
                </label>
            @endforeach
        </div>
        @if(!$laporan)
            <div class="js-ch-info" style="padding:0 16px 14px;font-size:12px;color:#3f5f78"></div>
        @endif
    </section>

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
    <section class="wf-section">
        <div class="wf-title">4. Irigasi &amp; Batas Status Elevasi</div>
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
                badge.dataset.status = badge.textContent;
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
            // nama field form => kunci di respons JSON
            var names = { curah_hujan: 'curah_hujan', jam_pengamatan_ch: 'jam', suhu: 'suhu' };
            var data  = null;

            function field(n) { return scope.querySelector('[name="' + n + '"]'); }
            function say(msg, ok) {
                if (!info) return;
                info.textContent = msg || '';
                info.style.color = ok ? '#15803d' : '#b45309';
            }

            // Jika diubah manual, tanda "otomatis" dilepas sehingga tidak ditimpa lagi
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
                        // isi hanya jika kosong, atau sebelumnya memang hasil otomatis
                        if (el.value === '' || el.dataset.auto === '1') {
                            el.value = v;
                            el.dataset.auto = '1';
                        }
                    });
                    say('Curah hujan, jam pengamatan (' + data.jam + ' WIB), dan suhu terisi otomatis dari ' + data.station + '. Masih bisa diubah.', true);
                } else {
                    // tanggal bukan hari pembacaan: kosongkan isian otomatis
                    Object.keys(names).forEach(function (n) {
                        var el = field(n);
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