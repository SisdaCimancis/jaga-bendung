@php
    // Nilai: old() dulu (setelah validasi gagal), lalu data laporan, lalu default
    $val = function (string $name, $default = null) use ($laporan) {
        return old($name, $laporan?->{$name} ?? $default);
    };
    $tanggal = $laporan ? $laporan->tanggal_laporan->toDateString() : now()->toDateString();
    $jam     = $laporan ? substr((string) $laporan->jam_laporan, 0, 5) : now()->format('H:i');
    $status  = old('status_keamanan', $laporan->status_keamanan ?? 'NORMAL');
@endphp

<h6 class="fw-bold text-primary border-bottom pb-1 mb-3">1. Waktu Pengamatan</h6>
<div class="row g-3 mb-4">
    <div class="col-md-4">
        <label class="form-label">Tanggal Laporan</label>
        <input type="date" name="tanggal_laporan" value="{{ old('tanggal_laporan', $tanggal) }}" class="form-control" required>
    </div>
    <div class="col-md-4">
        <label class="form-label">Jam Laporan (WIB)</label>
        <input type="time" name="jam_laporan" value="{{ old('jam_laporan', $jam) }}" class="form-control" required>
    </div>
    <div class="col-md-4">
        <label class="form-label">Status Keamanan</label>
        <select name="status_keamanan" class="form-select">
            @foreach(['NORMAL' => 'NORMAL / AMAN', 'WASPADA' => 'WASPADA', 'SIAGA' => 'SIAGA', 'AWAS' => 'AWAS'] as $k => $lbl)
                <option value="{{ $k }}" {{ $status === $k ? 'selected' : '' }}>{{ $lbl }}</option>
            @endforeach
        </select>
    </div>
</div>

<h6 class="fw-bold text-primary border-bottom pb-1 mb-3">2. Elevasi, Volume & Tampungan (Standar Seragam)</h6>
<div class="row g-3 mb-4">
    @php
        $fieldsBagian2 = [
            ['elevasi_man',             'Elevasi MAN (mdpl)',              '0.001',  false],
            ['elevasi_maw',             'Elevasi MAW (mdpl)',              '0.001',  false],
            ['elevasi_ma_terkini',      'Elevasi MA Terkini (mdpl)',       '0.001',  true],
            ['elevasi_tampungan_mati',  'Elevasi Tampungan Mati (mdpl)',   '0.001',  false],
            ['volume_normal',           'Volume Normal (m³)',              '0.001',  false],
            ['volume_tampungan_total',  'Volume Tampungan Total (m³)',     '0.001',  false],
            ['volume_terkini',          'Volume Terkini (m³)',             '0.001',  true],
            ['volume_efektif',          'Volume Efektif (m³)',             '0.001',  false],
            ['volume_efektif_saat_ini', 'Volume Efektif Saat Ini (m³)',    '0.001',  false],
            ['tampungan_mati',          'Tampungan Mati (m³)',             '0.001',  false],
            ['tampungan_kosong',        'Tampungan Kosong (m³)',           '0.001',  false],
            ['tampungan_lebih',         'Tampungan Lebih (m³)',            '0.001',  false],
            ['luas_genangan_man',       'Luas Genangan MAN (km²)',         '0.0001', false],
            ['luas_genangan',           'Luas Genangan Terkini (km²)',     '0.0001', false],
        ];
    @endphp
    @foreach($fieldsBagian2 as [$name, $label, $step, $required])
        <div class="col-md-3">
            <label class="form-label">{{ $label }}</label>
            <input type="number" step="{{ $step }}" name="{{ $name }}" value="{{ $val($name) }}" class="form-control" {{ $required ? 'required' : '' }}>
        </div>
    @endforeach
</div>

<h6 class="fw-bold text-primary border-bottom pb-1 mb-3">3. Debit (Inflow/Outflow), Rembesan & Cuaca</h6>
<div class="row g-3 mb-4">
    @php
        $fieldsDebit = [
            ['q_inflow',               'Q-Inflow (m³/det)'],
            ['q_outflow_irrigation',   'Q-Outflow Irigasi (m³/det)'],
            ['q_outflow_intake_pdam',  'Q-Outflow Intake PDAM (m³/det)'],
            ['q_outflow_spillway',     'Q-Outflow Spillway (m³/det)'],
            ['q_outflow_total',        'Q-Outflow Jumlah (m³/det)'],
            ['rembesan_1',             'Rembesan 1 (Cipoletti-1 / V-notch-1)'],
            ['rembesan_2',             'Rembesan 2 (Cipoletti-2 / V-notch-2)'],
            ['rembesan_total',         'Rembesan Jumlah'],
        ];
    @endphp
    @foreach($fieldsDebit as [$name, $label])
        <div class="col-md-3">
            <label class="form-label">{{ $label }}</label>
            <input type="number" step="0.0001" name="{{ $name }}" value="{{ $val($name) }}" class="form-control">
        </div>
    @endforeach

    <div class="col-md-2">
        <label class="form-label">Curah Hujan (mm)</label>
        <input type="number" step="0.01" name="curah_hujan" value="{{ $val('curah_hujan') }}" class="form-control">
    </div>
    <div class="col-md-2">
        <label class="form-label">Waktu Hujan</label>
        <input type="text" name="waktu_hujan" value="{{ $val('waktu_hujan') }}" class="form-control">
    </div>
    <div class="col-md-2">
        <label class="form-label">Jam Pengamatan CH</label>
        <input type="text" name="jam_pengamatan_ch" value="{{ $val('jam_pengamatan_ch') }}" placeholder="07:00 WIB" class="form-control">
    </div>
    <div class="col-md-2">
        <label class="form-label">Cuaca</label>
        <input type="text" name="cuaca" value="{{ $val('cuaca') }}" placeholder="Cerah / Hujan" class="form-control">
    </div>
    <div class="col-md-2">
        <label class="form-label">Kecepatan Angin (km/jam)</label>
        <input type="number" step="0.01" name="kecepatan_angin" value="{{ $val('kecepatan_angin') }}" class="form-control">
    </div>
    <div class="col-md-2">
        <label class="form-label">Suhu (°C)</label>
        <input type="number" step="0.1" name="suhu" value="{{ $val('suhu') }}" class="form-control">
    </div>
</div>

<h6 class="fw-bold text-primary border-bottom pb-1 mb-3">4. Irigasi & Batas Status Elevasi</h6>
<div class="row g-3">
    <div class="col-md-3">
        <label class="form-label">Periode Tanam</label>
        <input type="text" name="periode_tanam" value="{{ $val('periode_tanam') }}" placeholder="MT. I / MT. II / MT. III" class="form-control">
    </div>
    <div class="col-md-3">
        <label class="form-label">Layanan Irigasi Total (Ha)</label>
        <input type="number" step="0.01" name="layanan_irigasi_total" value="{{ $val('layanan_irigasi_total') }}" class="form-control">
    </div>
    @foreach([
        ['batas_normal',  'Batas Normal (mdpl)'],
        ['batas_waspada', 'Batas Waspada (mdpl)'],
        ['batas_siaga',   'Batas Siaga (mdpl)'],
        ['batas_awas',    'Batas Awas (mdpl)'],
    ] as [$name, $label])
        <div class="col-md-3">
            <label class="form-label">{{ $label }}</label>
            <input type="number" step="0.001" name="{{ $name }}" value="{{ $val($name) }}" class="form-control">
        </div>
    @endforeach
</div>