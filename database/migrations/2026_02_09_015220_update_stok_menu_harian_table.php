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
        Schema::table('stok_menu_harian', function (Blueprint $table) {
            
            // The FK was already dropped in a previous migration.
            // We just need to drop the index if it exists, then the column.
            
            try {
                 $table->dropUnique(['operational_day_id', 'menu_id']);
            } catch (\Exception $e) {
                // Index might not exist
            }

            if (Schema::hasColumn('stok_menu_harian', 'operational_day_id')) {
                 $table->dropColumn('operational_day_id');
            }
            
            if (!Schema::hasColumn('stok_menu_harian', 'date')) {
                $table->date('date')->after('id'); // Removed ->index() to avoid duplicate index if unique is added
            }
            
            // Add unique constraint for date and menu_id
            // We use a shorter name to avoid length issues
            $table->unique(['date', 'menu_id'], 'stok_harian_date_menu_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
         Schema::table('stok_menu_harian', function (Blueprint $table) {
            $table->dropUnique('stok_harian_date_menu_unique');
            $table->dropColumn('date');
            $table->unsignedBigInteger('operational_day_id')->nullable();
         });
    }
};
