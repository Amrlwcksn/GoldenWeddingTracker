<?php

namespace App\Providers;

use App\Models\Client;
use App\Models\Project;
use App\Models\ProjectVendor;
use App\Models\ProjectVendorDocument;
use App\Models\ProjectVendorPayment;
use App\Models\Vendor;
use App\Models\VendorCategory;
use App\Models\VendorProgressUpdate;
use App\Models\VendorService;
use App\Models\VendorUpdateMedia;
use App\Policies\AssignmentPolicy;
use App\Policies\BackupPolicy;
use App\Policies\ClientPolicy;
use App\Policies\DocumentPolicy;
use App\Policies\MediaPolicy;
use App\Policies\PaymentPolicy;
use App\Policies\ProgressPolicy;
use App\Policies\ProjectPolicy;
use App\Policies\VendorCategoryPolicy;
use App\Policies\VendorPolicy;
use App\Policies\VendorServicePolicy;
use Illuminate\Support\Carbon;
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
        Carbon::setLocale(config('app.locale'));

        Gate::policy(Project::class, ProjectPolicy::class);
        Gate::policy(ProjectVendor::class, AssignmentPolicy::class);
        Gate::policy(Client::class, ClientPolicy::class);
        Gate::policy(VendorProgressUpdate::class, ProgressPolicy::class);
        Gate::policy(VendorUpdateMedia::class, MediaPolicy::class);
        Gate::policy(ProjectVendorDocument::class, DocumentPolicy::class);
        Gate::policy(ProjectVendorPayment::class, PaymentPolicy::class);
        Gate::policy(Vendor::class, VendorPolicy::class);
        Gate::policy(VendorCategory::class, VendorCategoryPolicy::class);
        Gate::policy(VendorService::class, VendorServicePolicy::class);

        // Backup/restore bukan resource Eloquent; pakai ability global.
        Gate::define('manage-backups', [BackupPolicy::class, 'manage']);
    }
}
