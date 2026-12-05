<?php

namespace App\Console\Commands;

use App\Services\SystemCommandService;
use Illuminate\Console\Command;

class SystemMaintenanceCommand extends Command
{
    protected $signature = 'system:maintenance
        {action=post_deploy : Action to execute (post_deploy|tally:sync|test:seed-firms|migrate|optimize:clear|view:clear|route:clear|config:clear)}
        {--password= : Secret password matching SYSTEM_COMMAND_PASSWORD in .env}';

    protected $description = 'Password-protected runner for allow-listed maintenance, migration, cache clear, Tally sync, and per-firm test data commands.';

    public function handle(SystemCommandService $service): int
    {
        $action = (string) $this->argument('action');

        if (!$service->isAllowed($action)) {
            $this->error("Invalid action '{$action}'. Allowed: " . implode(', ', array_keys($service->commands())));
            return self::FAILURE;
        }

        if (!$service->isPasswordConfigured()) {
            $this->error('SYSTEM_COMMAND_PASSWORD is not configured in .env. Please set it before running system:maintenance.');
            return self::FAILURE;
        }

        $password = $this->option('password');
        if ($password === null || $password === '') {
            if ($this->input->isInteractive()) {
                $password = (string) $this->secret('Enter SYSTEM_COMMAND_PASSWORD');
            } else {
                $this->error('Missing --password option.');
                return self::FAILURE;
            }
        }

        if (!$service->verifyPassword((string) $password)) {
            $this->error('Invalid system command password.');
            return self::FAILURE;
        }

        $result = $service->run($action);
        $this->line($result['output']);

        if (!$result['success']) {
            $this->error("Action '{$action}' failed.");
            return self::FAILURE;
        }

        $this->info("Completed '{$result['label']}' in {$result['duration_ms']}ms.");
        return self::SUCCESS;
    }
}
