<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('monevs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bendungan_id')->constrained('bendungans')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->date('tanggal_laporan');
            $table->time('jam_laporan');

            // Elevasi & Tampungan (diseragamkan dari Darma, Kuningan, Situ Sedong)
            $table->decimal('elevasi_man', 10, 3)->nullable();
            $table->decimal('elevasi_maw', 10, 3)->nullable();
            $table->decimal('elevasi_ma_terkini', 10, 3)->nullable();
            $table->decimal('volume_normal', 16, 3)->nullable();
            $table->decimal('volume_tampungan_total', 16, 3)->nullable();
            $table->decimal('volume_terkini', 16, 3)->nullable();
            $table->decimal('volume_efektif', 16, 3)->nullable();
            $table->decimal('volume_efektif_saat_ini', 16, 3)->nullable();
            $table->decimal('tampungan_mati', 16, 3)->nullable();
            $table->decimal('elevasi_tampungan_mati', 10, 3)->nullable();
            $table->decimal('tampungan_kosong', 16, 3)->nullable();
            $table->decimal('tampungan_lebih', 16, 3)->nullable();
            $table->decimal('luas_genangan_man', 10, 4)->nullable();
            $table->decimal('luas_genangan', 10, 4)->nullable();

            // Debit, Rembesan & Hidrometeorologi
            $table->decimal('q_inflow', 12, 4)->nullable();
            $table->decimal('q_outflow_irrigation', 12, 4)->nullable();
            $table->decimal('q_outflow_intake_pdam', 12, 4)->nullable();
            $table->decimal('q_outflow_spillway', 12, 4)->nullable();
            $table->decimal('q_outflow_total', 12, 4)->nullable();
            $table->decimal('rembesan_1', 12, 4)->nullable();
            $table->decimal('rembesan_2', 12, 4)->nullable();
            $table->decimal('rembesan_total', 12, 4)->nullable();
            $table->string('cuaca')->nullable();
            $table->decimal('kecepatan_angin', 8, 2)->nullable();
            $table->decimal('curah_hujan', 8, 2)->nullable();
            $table->string('waktu_hujan')->nullable();
            $table->string('jam_pengamatan_ch')->nullable();
            $table->decimal('suhu', 6, 2)->nullable();

            // Irigasi & Ambang Status TMA
            $table->string('periode_tanam')->nullable();
            $table->decimal('layanan_irigasi_total', 12, 2)->nullable();
            $table->json('detail_irigasi')->nullable();
            $table->decimal('batas_normal', 10, 3)->nullable();
            $table->decimal('batas_waspada', 10, 3)->nullable();
            $table->decimal('batas_siaga', 10, 3)->nullable();
            $table->decimal('batas_awas', 10, 3)->nullable();
            $table->string('status_keamanan')->default('NORMAL');

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('monevs');
    }
};