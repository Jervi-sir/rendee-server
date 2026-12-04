<?php

namespace App\Providers;

use App\Models\PartnerSchedule;
use App\Models\PartnerService;
use App\Services\AlgeriaOtp\AlgeriaOtpService;
use App\Services\AlgeriaOtp\Contracts\AlgeriaOtpServiceInterface;
use App\Services\NabdaOtp\Contracts\NabdaOtpServiceInterface;
use App\Services\NabdaOtp\NabdaOtpService;
use App\Services\Otp\Contracts\OtpServiceInterface;
use App\Services\Otp\OtpService;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(NabdaOtpServiceInterface::class, fn() => new NabdaOtpService);
        $this->app->singleton(AlgeriaOtpServiceInterface::class, fn() => new AlgeriaOtpService);
        $this->app->singleton(OtpServiceInterface::class, OtpService::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        URL::forceScheme('https');
        Relation::morphMap([
            'partner_service' => PartnerService::class,
            'partner_schedule' => PartnerSchedule::class,
        ]);
        $this->configureDefaults();
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(
            fn(): ?Password => app()->isProduction()
                ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
                : null,
        );
    }
}
