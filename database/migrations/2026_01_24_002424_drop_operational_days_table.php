<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stok_menu_harian', function (Blueprint $table) {
            $table->dropForeign(['operational_day_id']);
        });

        Schema::table('pesanan', function (Blueprint $table) {
            $table->dropForeign(['operational_day_id']);
        });
    }

    public function down(): void
    {
        Schema::table('stok_menu_harian', function (Blueprint $table) {
            $table->foreign('operational_day_id')
                  ->references('id')
                  ->on('operational_days')
                  ->onDelete('cascade');
        });

        Schema::table('pesanan', function (Blueprint $table) {
            $table->foreign('operational_day_id')
                  ->references('id')
                  ->on('operational_days')
                  ->onDelete('cascade');
        });
    }
};
