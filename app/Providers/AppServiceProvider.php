<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::define('viewLogViewer', static function (?User $user): bool {
            $username = config('log-viewer.username');
            $password = config('log-viewer.password');

            abort_unless(is_string($username) && $username !== '' && is_string($password) && $password !== '', 403);

            abort_unless(
                hash_equals($username, request()->getUser() ?? '') && hash_equals($password, request()->getPassword() ?? ''),
                401,
                'Log Viewer credentials required.',
                ['WWW-Authenticate' => 'Basic realm="Academy Log Viewer", charset="UTF-8"'],
            );

            return true;
        });

        Gate::define('deleteLogFile', static fn (?User $user): bool => false);
        Gate::define('deleteLogFolder', static fn (?User $user): bool => false);
    }
}
