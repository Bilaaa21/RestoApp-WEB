<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Jika kolom status menggunakan ENUM
        DB::statement("ALTER TABLE pesanan MODIFY COLUMN status ENUM('pending','confirmed','preparing','ready','paid','cancelled') NOT NULL DEFAULT 'pending'");
    }

    public function down(): void
    {
        DB::statement("ALTER TABLE pesanan MODIFY COLUMN status ENUM('paid','cancelled') NOT NULL DEFAULT 'pending'");
    }
};
