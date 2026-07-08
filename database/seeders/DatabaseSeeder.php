<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     *
     * @return void
     */
    public function run()
    {
        // Path to your SQL file
        $sqlPath = database_path('source/dummy/saleprodownload.sql');

        // Read and execute SQL file
        if (File::exists($sqlPath)) {
            $sql = File::get($sqlPath);
            DB::unprepared($sql);
            $this->command->info('Database seeded successfully from SQL file.');
        } else {
            $this->command->error('SQL file not found.');
        }
    }
}
