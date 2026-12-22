<?php

namespace App\Providers;

use App\Contracts\MdmServiceInterface;
use App\Services\Mdm\ApiMdmService;
use App\Services\Mdm\MdmClient;
use App\Services\Mdm\MockMdmService;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(MdmClient::class, function (): MdmClient {
            return new MdmClient(
                baseUrl: (string) config('mdm.base_url'),
                token: config('mdm.token'),
                timeout: (int) config('mdm.timeout', 15),
                retryTimes: (int) config('mdm.retry.times', 2),
                retrySleepMs: (int) config('mdm.retry.sleep_ms', 200),
            );
        });

        $this->app->bind(MdmServiceInterface::class, function ($app): MdmServiceInterface {
            $driver = strtolower((string) config('mdm.driver', 'auto'));
            $client = $app->make(MdmClient::class);

            if ($driver === 'api' || ($driver === 'auto' && $client->hasToken())) {
                return new ApiMdmService($client);
            }

            return new MockMdmService;
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if (str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }
    }
}
