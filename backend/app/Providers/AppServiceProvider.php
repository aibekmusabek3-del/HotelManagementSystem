<?php
namespace App\Providers;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Gate;
use App\Models\User;
use App\Policies\AccessPolicy;
class AppServiceProvider extends ServiceProvider {
    public function boot(): void {
        Gate::define('permission', [AccessPolicy::class, 'permission']);
        Gate::policy(\App\Models\Booking::class, \App\Policies\BookingPolicy::class);
        Gate::policy(\App\Models\HousekeepingTask::class, \App\Policies\HousekeepingTaskPolicy::class);
    }
}
