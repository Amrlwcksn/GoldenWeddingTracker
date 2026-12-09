<?php

namespace Tests\Feature;

use App\Models\BookingStatus;
use App\Models\Client;
use App\Models\DocumentType;
use App\Models\PaymentStatus;
use App\Models\Project;
use App\Models\ProjectStatus;
use App\Models\Role;
use App\Models\User;
use App\Models\Vendor;
use App\Models\VendorCategory;
use App\Models\WoBankAccount;
use App\Models\WorkStatus;
use App\Support\Lookup;
use Database\Seeders\AdminAndOneClientSeeder;
use Database\Seeders\AdminOnlySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FoundationTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    public function test_lookup_seeders_are_idempotent(): void
    {
        $this->seed();
        $this->seed();

        $this->assertSame(2, Role::count());
        $this->assertSame(5, ProjectStatus::count());
        $this->assertSame(4, BookingStatus::count());
        $this->assertSame(4, WorkStatus::count());
        $this->assertSame(4, PaymentStatus::count());
        $this->assertSame(5, DocumentType::count());
        $this->assertSame(6, VendorCategory::count());
        $this->assertSame(1, User::where('email', config('gwt.admin.email'))->count());
    }

    public function test_lookup_resolves_status_id_by_name(): void
    {
        $id = Lookup::statusId('project_statuses', 'draft');

        $this->assertSame(
            ProjectStatus::where('nama_status', 'draft')->value('id_status'),
            $id
        );
        $this->assertSame('draft', Lookup::statusName('project_statuses', $id));
    }

    public function test_primary_keys_follow_erd(): void
    {
        $this->assertSame('id_role', (new Role)->getKeyName());
        $this->assertSame('id_user', (new User)->getKeyName());
        $this->assertSame('id_status', (new ProjectStatus)->getKeyName());
        $this->assertSame('id_status', (new BookingStatus)->getKeyName());
        $this->assertSame('id_status', (new WorkStatus)->getKeyName());
        $this->assertSame('id_status', (new PaymentStatus)->getKeyName());
        $this->assertSame('id_jenis_dokumen', (new DocumentType)->getKeyName());
        $this->assertSame('id_kategori_vendor', (new VendorCategory)->getKeyName());
    }

    public function test_admin_only_and_admin_one_client_seeders_work_idempotently(): void
    {
        $this->artisan('migrate:fresh');

        $this->seed(AdminOnlySeeder::class);
        $this->seed(AdminOnlySeeder::class);

        $this->assertSame(1, User::count());
        $this->assertSame(0, Client::count());
        $this->assertSame(0, Project::count());
        $this->assertSame(0, Vendor::count());
        $this->assertGreaterThan(0, WoBankAccount::count());

        $this->seed(AdminAndOneClientSeeder::class);
        $this->seed(AdminAndOneClientSeeder::class);

        $this->assertSame(2, User::count());
        $this->assertSame(1, Client::count());
        $this->assertDatabaseHas('users', ['email' => 'client@goldenwedding.id']);
        $this->assertSame(0, Project::count());
        $this->assertSame(0, Vendor::count());
    }
}
