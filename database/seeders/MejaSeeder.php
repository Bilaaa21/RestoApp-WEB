<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class MejaSeeder extends Seeder
{
    public function run(): void
    {
        $now = Carbon::now();

        $mejas = [];
        for ($i = 1; $i <= 10; $i++) {
            $mejas[] = [
                'nomor_meja' => $i,
                'status'     => 'available',
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        DB::table('meja')->insert($mejas);
    }
}
