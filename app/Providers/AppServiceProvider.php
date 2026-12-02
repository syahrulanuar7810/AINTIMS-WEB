<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use App\Models\User;
use Illuminate\Pagination\Paginator;

// Model-model TMS
use App\Models\Tms\TrainingSession;
use App\Models\Tms\UserTraining;
use App\Models\Tms\TmsQuiz;

// Pemerhati Penyelarasan (Sync Observers) TMS
use App\Observers\Tms\TrainingSessionObserver;
use App\Observers\Tms\UserTrainingObserver;
use App\Observers\Tms\TmsQuizObserver;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Daftarkan sebarang perkhidmatan aplikasi.
     */
    public function register(): void
    {
        //
    }

    /**
     * Butkan sebarang perkhidmatan aplikasi.
     */
    public function boot(): void
    {
        Paginator::useBootstrapFour();

        // Kuatkuasakan skema HTTPS untuk URL dan aset apabila diakses melalui HTTPS / Cloudflare
        if (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https') {
            \Illuminate\Support\Facades\URL::forceScheme('https');
        } elseif (isset($_SERVER['HTTP_CF_VISITOR']) && str_contains($_SERVER['HTTP_CF_VISITOR'], 'https')) {
            \Illuminate\Support\Facades\URL::forceScheme('https');
        }

        // ── Pemerhati Penyelarasan TMS ─────────────────────────────────────────
        // Ini memastikan jadual legasi HR_0026, HR_0027 dan kuiz sentiasa diselaraskan
        // secara automatik setiap kali jadual TMS ditulis.
        TrainingSession::observe(TrainingSessionObserver::class);
        UserTraining::observe(UserTrainingObserver::class);
        TmsQuiz::observe(TmsQuizObserver::class);

        Auth::provider('legacy', function ($app, array $config) {
            return new class($app['hash'], $config['model']) extends \Illuminate\Auth\EloquentUserProvider {
                public function retrieveById($identifier)
                {
                    return User::find($identifier);
                }

                public function retrieveByCredentials(array $credentials)
                {
                    if (empty($credentials) || (count($credentials) === 1 && array_key_exists('password', $credentials))) {
                        return;
                    }

                    return User::findByCredentials($credentials);
                }

                public function validateCredentials(\Illuminate\Contracts\Auth\Authenticatable $user, array $credentials)
                {
                    $plain = $credentials['password'];
                    return $plain === $user->getAuthPassword();
                }
            };
        });
    }
}
