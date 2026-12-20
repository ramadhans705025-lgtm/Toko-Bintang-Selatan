<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pesanan', function (Blueprint $table) {
            $table->string('no_hp', 30)->nullable()->after('nama_pelanggan');
            $table->text('alamat')->nullable()->after('no_hp');
            $table->text('catatan')->nullable()->after('alamat');
        });

        Schema::table('detail_pesanan', function (Blueprint $table) {
            $table->string('warna', 50)->nullable()->after('ukuran');
        });
    }

    public function down(): void
    {
        Schema::table('detail_pesanan', function (Blueprint $table) {
            $table->dropColumn('warna');
        });

        Schema::table('pesanan', function (Blueprint $table) {
            $table->dropColumn(['no_hp', 'alamat', 'catatan']);
        });
    }
};