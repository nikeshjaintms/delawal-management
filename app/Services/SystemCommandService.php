<?php

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Support\Facades\Artisan;

class SystemCommandService
{
    /**
     * Return all strictly allow-listed safe maintenance commands.
     * Destructive commands (migrate:fresh, refresh, reset, db:wipe, truncate, drop) are never permitted.
     *
     * @return array<string, array<string, mixed>>
     */
    public function commands(): array
    {
        return [
            'post_deploy' => [
                'label'       => 'Post-Deploy Sync (All Safe Steps)',
                'description' => 'Clears caches, clears compiled views, runs pending migrations safely, and synchronizes Tally ledgers & receipts.',
                'artisan'     => ['optimize:clear', 'view:clear', 'migrate --force', 'tally:sync'],
                'icon'        => 'fa-solid fa-rocket',
                'tone'        => 'primary',
                'steps'       => [
                    ['command' => 'optimize:clear', 'params' => []],
                    ['command' => 'view:clear', 'params' => []],
                    ['command' => 'migrate', 'params' => ['--force' => true]],
                    ['command' => 'tally:sync', 'params' => []],
                ],
            ],
            'tally:sync' => [
                'label'       => 'Sync Tally Ledgers & Receipts',
                'description' => 'Backfills and reconciles existing bookings, sales, payments, rentals, expenses, and vouchers into Tally Ledgers & Receipts.',
                'artisan'     => ['tally:sync'],
                'icon'        => 'fa-solid fa-rotate',
                'tone'        => 'emerald',
                'steps'       => [
                    ['command' => 'tally:sync', 'params' => []],
                ],
            ],
            'test:seed-firms' => [
                'label'       => 'Add Testing Data for Each Firm',
                'description' => 'Adds isolated, non-destructive [TSTxx] sample records across modules for every active Firm without modifying existing data.',
                'artisan'     => ['test:seed-firms'],
                'icon'        => 'fa-solid fa-database',
                'tone'        => 'amber',
                'steps'       => [
                    ['command' => 'test:seed-firms', 'params' => []],
                ],
            ],
            'migrate' => [
                'label'       => 'Run Pending Migrations (--force)',
                'description' => 'Applies only pending database migrations while keeping all existing tables and records untouched.',
                'artisan'     => ['migrate --force'],
                'icon'        => 'fa-solid fa-code-branch',
                'tone'        => 'indigo',
                'steps'       => [
                    ['command' => 'migrate', 'params' => ['--force' => true]],
                ],
            ],
            'optimize:clear' => [
                'label'       => 'Clear All Caches (optimize:clear)',
                'description' => 'Clears compiled config, routes, views, events, and application cache.',
                'artisan'     => ['optimize:clear'],
                'icon'        => 'fa-solid fa-broom',
                'tone'        => 'sky',
                'steps'       => [
                    ['command' => 'optimize:clear', 'params' => []],
                ],
            ],
            'view:clear' => [
                'label'       => 'Clear Compiled Views (view:clear)',
                'description' => 'Clears compiled Blade templates after uploading updated PDF or view files.',
                'artisan'     => ['view:clear'],
                'icon'        => 'fa-solid fa-eye-slash',
                'tone'        => 'slate',
                'steps'       => [
                    ['command' => 'view:clear', 'params' => []],
                ],
            ],
            'route:clear' => [
                'label'       => 'Clear Route Cache (route:clear)',
                'description' => 'Clears cached Laravel route definitions.',
                'artisan'     => ['route:clear'],
                'icon'        => 'fa-solid fa-route',
                'tone'        => 'slate',
                'steps'       => [
                    ['command' => 'route:clear', 'params' => []],
                ],
            ],
            'config:clear' => [
                'label'       => 'Clear Config Cache (config:clear)',
                'description' => 'Clears cached application config so updated .env values take effect.',
                'artisan'     => ['config:clear'],
                'icon'        => 'fa-solid fa-sliders',
                'tone'        => 'slate',
                'steps'       => [
                    ['command' => 'config:clear', 'params' => []],
                ],
            ],
        ];
    }

    /**
     * Determine whether SYSTEM_COMMAND_PASSWORD is configured.
     */
    public function isPasswordConfigured(): bool
    {
        return trim((string) config('app.system_command_password')) !== '';
    }

    /**
     * Timing-safe verification against the configured secret password.
     */
    public function verifyPassword(?string $candidate): bool
    {
        $configured = (string) config('app.system_command_password');
        if (trim($configured) === '' || $candidate === null || $candidate === '') {
            return false;
        }

        return hash_equals($configured, $candidate);
    }

    /**
     * Check whether an action key is in the strict allow-list.
     */
    public function isAllowed(string $action): bool
    {
        return array_key_exists($action, $this->commands());
    }

    /**
     * Execute an allow-listed maintenance action via Artisan::call and return structured results.
     *
     * @param string $action
     * @param array<string, mixed> $extraParams
     * @return array<string, mixed>
     */
    public function run(string $action, array $extraParams = []): array
    {
        $commands = $this->commands();
        if (!isset($commands[$action])) {
            throw new \InvalidArgumentException("Unsupported or disallowed system command action: {$action}");
        }

        $definition = $commands[$action];
        $startedAt = microtime(true);
        $stepResults = [];
        $combinedLines = [];
        $overallSuccess = true;

        foreach ($definition['steps'] as $step) {
            $params = array_merge($step['params'], $extraParams[$step['command']] ?? []);
            $exitCode = Artisan::call($step['command'], $params);
            $output = trim((string) Artisan::output());

            $stepResults[] = [
                'command'   => $step['command'],
                'exit_code' => $exitCode,
                'output'    => $output,
            ];

            $combinedLines[] = '$ php artisan ' . $step['command'] . ($params ? ' ' . implode(' ', array_keys($params)) : '');
            $combinedLines[] = $output !== '' ? $output : '[No console output]';

            if ($exitCode !== 0) {
                $overallSuccess = false;
                break;
            }
        }

        $durationMs = (int) round((microtime(true) - $startedAt) * 1000);

        AuditLog::log(
            'System Commands',
            $overallSuccess ? 'Execute Command' : 'Command Failed',
            "Executed allow-listed action '{$action}' ({$definition['label']}) in {$durationMs}ms"
        );

        return [
            'action'      => $action,
            'label'       => $definition['label'],
            'success'     => $overallSuccess,
            'duration_ms' => $durationMs,
            'steps'       => $stepResults,
            'output'      => implode("\n", $combinedLines),
        ];
    }
}
