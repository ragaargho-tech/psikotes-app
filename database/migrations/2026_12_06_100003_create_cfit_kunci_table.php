<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cfit_kunci', function (Blueprint $table) {
            $table->id();
            // Kode jenis tes (lihat config/cfit_kunci.php). Satu kunci per jenis tes.
            $table->string('jenis_tes', 20)->unique();
            // Huruf A sampai E, atau "." untuk butir yang belum diisi. Urutan: bagian 1 nomor 1 ke bawah, lalu bagian 2, dan seterusnya.
            $table->string('kunci', 100)->default('');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cfit_kunci');
    }
};
