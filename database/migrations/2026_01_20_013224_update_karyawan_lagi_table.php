<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('karyawan', function (Blueprint $table) {
            $table->enum('jabatan', [
                'chef',
                'pelayan',
                'kasir',
                'owner'
            ])->change();
        });
    }

    public function down(): void
    {
        Schema::table('karyawan', function (Blueprint $table) {
            // rollback ke kondisi awal (chef saja)
            $table->enum('jabatan', ['chef'])->change();
        });
    }
};
