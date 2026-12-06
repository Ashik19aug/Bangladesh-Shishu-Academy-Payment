<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class LogViewerAccessTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'log-viewer.username' => 'viewer',
            'log-viewer.password' => 'test-viewer-password',
            'log-viewer.cache_driver' => 'array',
        ]);
    }

    #[TestWith(['/log-viewer'])]
    #[TestWith(['/log-viewer/api/files'])]
    public function test_viewer_routes_require_credentials(string $path): void
    {
        $this->get($path)->assertUnauthorized()
            ->assertHeader('WWW-Authenticate', 'Basic realm="Academy Log Viewer", charset="UTF-8"');
    }

    public function test_viewer_rejects_an_incorrect_password(): void
    {
        $this->withBasicAuth('viewer', 'incorrect')->get('/log-viewer')->assertUnauthorized();
    }

    public function test_viewer_denies_access_without_configured_credentials(): void
    {
        config(['log-viewer.password' => null]);

        $this->get('/log-viewer')->assertForbidden();
    }

    public function test_authorized_viewer_loads_the_ui_and_lists_daily_logs(): void
    {
        $disk = Storage::fake('local');
        $disk->put('laravel-2026-12-06.log', "[2026-12-06 04:15:00] local.INFO: Daily application log entry.\n");
        config(['log-viewer.include_files' => [$disk->path('*.log')]]);

        $this->withBasicAuth('viewer', 'test-viewer-password')->get('/log-viewer')
            ->assertOk()->assertSee('Log Viewer');
        $this->withBasicAuth('viewer', 'test-viewer-password')->getJson('/log-viewer/api/files')
            ->assertOk()->assertJsonFragment(['name' => 'laravel-2026-12-06.log', 'can_delete' => false]);
    }
}
