<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Carbon\Carbon;

class RandomizeTimestamps extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:randomize-timestamps';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Update created_at and updated_at with random dates from last month';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $tables = DB::select('SHOW TABLES');
        $dbNameKey = 'Tables_in_' . DB::getDatabaseName();

        foreach ($tables as $tableObj) {
            $table = $tableObj->$dbNameKey;

            if (!Schema::hasColumn($table, 'created_at') || !Schema::hasColumn($table, 'updated_at')) {
                $this->line("⏩ Skipping {$table}, no timestamps.");
                continue;
            }

            $rows = DB::table($table)->select('id')->get(); // Assuming each table has `id`

            foreach ($rows as $row) {
                $randomDate = $this->getRandomLastMonthDate();

                DB::table($table)
                    ->where('id', $row->id)
                    ->update([
                        'created_at' => $randomDate,
                        'updated_at' => $randomDate,
                    ]);
            }

            $this->info("✅ Updated timestamps in {$table}");
        }

        $this->info("🎉 All done! Timestamps randomized.");
    }

    private function getRandomLastMonthDate()
    {
        return Carbon::now()->subDays(rand(1, 30));
    }
}
