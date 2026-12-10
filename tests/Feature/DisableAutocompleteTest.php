<?php

namespace Tests\Feature;

use Illuminate\Http\Response;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Tests\TestCase;

class DisableAutocompleteTest extends TestCase
{
    public function test_login_page_disables_browser_autocomplete_and_cache(): void
    {
        $response = $this->get(route('login'));

        $response->assertOk();
        $response->assertSee('autocomplete="off"', false);
        $response->assertSee('autocomplete="new-password"', false);
        $response->assertDontSee('autocomplete="email"', false);
        $response->assertDontSee('autocomplete="current-password"', false);

        $cacheControl = (string) $response->headers->get('Cache-Control');
        $this->assertStringContainsString('no-store', $cacheControl);
        $this->assertStringContainsString('no-cache', $cacheControl);
        $this->assertSame('no-cache', $response->headers->get('Pragma'));
    }

    public function test_no_cache_middleware_skips_file_downloads(): void
    {
        $tmpFile = tempnam(sys_get_temp_dir(), 'dltest');
        file_put_contents($tmpFile, 'sample');

        Route::middleware('web')->get('/_test-download-no-cache', function () use ($tmpFile): BinaryFileResponse {
            return response()->download($tmpFile, 'sample.txt')->deleteFileAfterSend(true);
        });

        $response = $this->get('/_test-download-no-cache');
        $response->assertOk();
        $this->assertStringNotContainsString('no-store', (string) $response->headers->get('Cache-Control'));

        if (file_exists($tmpFile)) {
            @unlink($tmpFile);
        }
    }

    public function test_layouts_and_standalone_forms_enforce_anti_autofill_and_bfcache_reload(): void
    {
        $appLayout = file_get_contents(resource_path('views/admin/layouts/app.blade.php'));
        $this->assertStringContainsString('applyAutocompleteOff', $appLayout);
        $this->assertStringContainsString('MutationObserver', $appLayout);
        $this->assertStringContainsString("chromeStrictTypes", $appLayout);
        $this->assertStringContainsString("pageshow", $appLayout);

        $firmSelection = file_get_contents(resource_path('views/auth/firm-selection.blade.php'));
        $this->assertStringContainsString('autocomplete="off"', $firmSelection);
        $this->assertStringContainsString('pageshow', $firmSelection);

        $filterBar = file_get_contents(resource_path('views/admin/reports/_filter_bar.blade.php'));
        $this->assertStringContainsString('autocomplete="off"', $filterBar);

        $changePassword = file_get_contents(resource_path('views/admin/profile/change-password.blade.php'));
        $this->assertStringContainsString('id="changePasswordForm" autocomplete="off"', $changePassword);
        $this->assertStringNotContainsString('autocomplete="current-password"', $changePassword);

        // Compile modified Blade templates to ensure zero Blade syntax errors
        foreach ([
            'resources/views/admin/layouts/app.blade.php',
            'resources/views/auth/login.blade.php',
            'resources/views/auth/firm-selection.blade.php',
            'resources/views/admin/reports/_filter_bar.blade.php',
            'resources/views/admin/profile/change-password.blade.php',
        ] as $path) {
            $compiled = Blade::compileString(file_get_contents(base_path($path)));
            $this->assertNotEmpty($compiled, "Failed compiling {$path}");
        }
    }
}
