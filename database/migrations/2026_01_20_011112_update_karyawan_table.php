<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('karyawan', function (Blueprint $table) {
            // tambah relasi ke users
            $table->foreignId('user_id')
                  ->nullable()
                  ->after('id')
                  ->constrained('users')
                  ->nullOnDelete();

            // ubah role -> jabatan
            $table->renameColumn('role', 'jabatan');
        });

        // ubah enum (harus terpisah karena MySQL constraint)
        Schema::table('karyawan', function (Blueprint $table) {
            $table->enum('jabatan', ['chef'])->change();
        });
    }

    public function down(): void
    {
        Schema::table('karyawan', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
            $table->dropColumn('user_id');
        });

        Schema::table('karyawan', function (Blueprint $table) {
            $table->enum('jabatan', ['kasir', 'owner'])->change();
            $table->renameColumn('jabatan', 'role');
        });
    }
};
