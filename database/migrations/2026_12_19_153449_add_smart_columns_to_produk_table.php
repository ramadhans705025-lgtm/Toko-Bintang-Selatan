<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('produk', function (Blueprint $table) {
            $table->decimal('skor_smart', 8, 4)->nullable()->after('stok');
            $table->unsignedInteger('peringkat_smart')->nullable()->after('skor_smart');
            $table->text('detail_smart')->nullable()->after('peringkat_smart');
            $table->timestamp('rekomendasi_diperbarui_at')->nullable()->after('detail_smart');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('produk', function (Blueprint $table) {
            $table->dropColumn([
                'skor_smart',
                'peringkat_smart',
                'detail_smart',
                'rekomendasi_diperbarui_at',
            ]);
        });
    }
};
