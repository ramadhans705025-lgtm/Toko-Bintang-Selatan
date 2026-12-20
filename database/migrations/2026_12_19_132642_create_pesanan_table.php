    <?php

    use Illuminate\Database\Migrations\Migration;
    use Illuminate\Database\Schema\Blueprint;
    use Illuminate\Support\Facades\Schema;

    return new class extends Migration
    {
        public function up(): void
        {
            Schema::create('pesanan', function (Blueprint $table) {
                $table->id();
                $table->string('kode_pesanan')->unique();
                $table->string('nama_pelanggan');
                $table->date('tanggal_pesanan');
                $table->string('metode_pembayaran')->default('Transfer Bank');
                $table->string('status_pembayaran')->default('Belum Lunas');
                $table->unsignedBigInteger('total_harga')->default(0);
                $table->string('status')->default('Menunggu');
                $table->boolean('is_archived')->default(false);
                $table->timestamps();
            });
        }

        public function down(): void
        {
            Schema::dropIfExists('pesanan');
        }
    };