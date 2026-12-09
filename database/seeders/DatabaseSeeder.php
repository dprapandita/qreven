<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            $this->command?->warn('Demo seeder tidak dijalankan di production. Gunakan --class=DemoSeeder hanya jika memang disengaja.');

            return;
        }

        $this->call(DemoSeeder::class);
    }
}
