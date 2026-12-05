<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Services\SystemCommandService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rule;

class SystemCommandController extends Controller
{
    public function __construct(private SystemCommandService $commandService)
    {
    }

    private function ensureAdmin(): void
    {
        if (session('login_type') === 'firm') {
            abort(403, 'Access denied.');
        }

        $user = Auth::user();
        if (!$user || !$user->isAdmin()) {
            abort(403, 'Access denied. Only Admins can access System Commands.');
        }
    }

    public function index()
    {
        $this->ensureAdmin();

        return view('admin.system-commands.index', [
            'commands'           => $this->commandService->commands(),
            'passwordConfigured' => $this->commandService->isPasswordConfigured(),
        ]);
    }

    public function run(Request $request)
    {
        $this->ensureAdmin();

        $allowedActions = array_keys($this->commandService->commands());
        $validated = $request->validate([
            'action'           => ['required', 'string', Rule::in($allowedActions)],
            'command_password' => ['required', 'string', 'max:255'],
        ]);

        if (!$this->commandService->isPasswordConfigured()) {
            return back()->with('command_error', 'SYSTEM_COMMAND_PASSWORD is not configured in .env. Please add it first.');
        }

        $throttleKey = 'system-cmd-auth:' . Auth::id() . '|' . $request->ip();
        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            return back()->with('command_error', "Too many invalid password attempts. Please wait {$seconds} second(s) and try again.");
        }

        if (!$this->commandService->verifyPassword($validated['command_password'])) {
            RateLimiter::hit($throttleKey, 60);
            AuditLog::log(
                'System Commands',
                'Auth Failed',
                "Invalid password attempt for action '{$validated['action']}' from IP {$request->ip()}"
            );
            return back()
                ->withInput(['action' => $validated['action']])
                ->withErrors(['command_password' => 'Incorrect system command password.']);
        }

        RateLimiter::clear($throttleKey);

        $result = $this->commandService->run($validated['action']);

        return back()->with([
            'command_result' => $result,
            $result['success'] ? 'success' : 'command_error' => $result['success']
                ? "{$result['label']} finished in {$result['duration_ms']}ms."
                : "{$result['label']} finished with errors.",
        ]);
    }
}
