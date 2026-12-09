<?php

namespace Tests\Feature;

use App\Models\BookingStatus;
use App\Models\DocumentType;
use App\Models\PaymentStatus;
use App\Models\ProjectStatus;
use App\Models\Role;
use App\Models\User;
use App\Models\VendorCategory;
use App\Models\WorkStatus;
use App\Support\Lookup;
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
}
