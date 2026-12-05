<?php

namespace App\Console\Commands;

use App\Services\FirmTestDataService;
use Illuminate\Console\Command;

class SeedFirmTestData extends Command
{
    protected $signature = 'test:seed-firms {--firm_id= : Seed sample testing data only for a specific Firm ID}';
    protected $description = 'Add isolated, non-destructive [TSTxx] sample data across ERP modules for each firm without altering existing data.';

    public function handle(FirmTestDataService $service): int
    {
        $firmId = $this->option('firm_id') ? (int) $this->option('firm_id') : null;
        $summary = $service->seedForAllFirms($firmId);

        if (empty($summary)) {
            $this->warn('No matching firms found.');
            return self::SUCCESS;
        }

        $totalCreated = 0;
        foreach ($summary as $row) {
            $totalCreated += $row['created'];
            $this->line(sprintf(
                '  [%s] Firm #%d (%s): %d new test record(s) added.',
                $row['tag'],
                $row['firm_id'],
                $row['firm_name'],
                $row['created']
            ));
        }

        $this->info("Completed per-firm test data sync: {$totalCreated} new test record(s) created across " . count($summary) . ' firm(s).');
        return self::SUCCESS;
    }
}
