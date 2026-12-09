<?php

namespace Tests\Feature;

use App\Http\Middleware\ThrottleUploads;
use App\Models\Client;
use App\Models\DocumentType;
use App\Models\Project;
use App\Models\ProjectVendor;
use App\Models\ProjectVendorDocument;
use App\Models\Role;
use App\Models\User;
use App\Models\Vendor;
use App\Models\VendorService;
use App\Services\AssignmentService;
use App\Services\DocumentService;
use App\Services\PaymentService;
use App\Services\ProgressService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class HardeningTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
    }

    private function admin(): User
    {
        return User::where('email', config('gwt.admin.email'))->firstOrFail();
    }

    /**
     * @return array{0: Client, 1: Project}
     */
    private function clientProject(string $name): array
    {
        $client = Client::factory()->create(['nama_lengkap' => 'Client '.$name]);

        return [$client, Project::factory()->for($client, 'client')->create(['nama_project' => $name])];
    }

    private function assignment(Project $project, string $serviceName): ProjectVendor
    {
        $service = VendorService::factory()->create(['nama_layanan' => $serviceName]);

        return app(AssignmentService::class)->create($project, [
            'vendor_service_id' => $service->id_vendor_service,
            'status_booking' => 'confirmed',
            'harga_kesepakatan' => '10000000.00',
            'jumlah_dp' => '0',
            'target_mulai' => now()->subDays(2)->toDateString(),
            'target_selesai' => now()->addDays(2)->toDateString(),
        ], $this->admin());
    }

    public function test_all_admin_and_client_routes_are_guarded_and_vendor_has_no_account(): void
    {
        $routes = collect(Route::getRoutes()->getRoutes());
        $this->assertGreaterThan(0, $routes->count());

        foreach ($routes as $route) {
            $name = (string) $route->getName();
            $middleware = $route->gatherMiddleware();

            if (str_starts_with($name, 'admin.')) {
                $this->assertContains('auth', $middleware, $name);
                $this->assertContains('role:admin', $middleware, $name);
            }

            if (str_starts_with($name, 'client.')) {
                $this->assertContains('auth', $middleware, $name);
                $this->assertContains('role:client', $middleware, $name);
            }
        }

        $clientWrites = $routes
            ->filter(fn ($route) => str_starts_with((string) $route->getName(), 'client.')
                && array_intersect($route->methods(), ['POST', 'PUT', 'PATCH', 'DELETE']) !== [])
            ->map(fn ($route) => $route->getName())
            ->sort()
            ->values()
            ->all();

        $this->assertSame(['client.profile.password.update'], $clientWrites);
        $this->assertFalse(Route::has('vendor.login'));
        $this->assertFalse(Route::has('vendor.register'));
        $this->assertSame(0, Role::whereNotIn('role', ['admin', 'client'])->count());
    }

    public function test_guest_cannot_reach_client_data_reports_or_realtime_endpoints(): void
    {
        [, $project] = $this->clientProject('Project Guest E10 '.uniqid());

        $paths = [
            route('client.state'),
            route('client.events'),
            route('client.payments.index'),
            route('client.reports.index'),
            route('client.reports.export', ['format' => 'csv']),
            route('client.projects.show', $project),
        ];

        foreach ($paths as $path) {
            $this->get($path)->assertRedirect(route('login'));
        }
    }

    public function test_admin_cannot_reach_client_nested_routes(): void
    {
        [, $project] = $this->clientProject('Project Admin E10 '.uniqid());

        $this->actingAs($this->admin());

        $this->get(route('client.projects.show', $project))->assertForbidden();
        $this->get(route('client.payments.index'))->assertForbidden();
        $this->get(route('client.reports.index'))->assertForbidden();
        $this->get(route('client.state'))->assertForbidden();
        $this->get(route('client.events'))->assertForbidden();
    }

    public function test_admin_nested_routes_reject_foreign_project_and_child_ids(): void
    {
        [, $projectA] = $this->clientProject('Project Induk A E10 '.uniqid());
        [, $projectB] = $this->clientProject('Project Induk B E10 '.uniqid());

        $assignmentA = $this->assignment($projectA, 'Layanan Induk A E10 '.uniqid());
        $assignmentB = $this->assignment($projectB, 'Layanan Induk B E10 '.uniqid());

        $updateB = app(ProgressService::class)->record($assignmentB, [
            'judul_update' => 'Update B E10',
            'deskripsi' => 'Update milik project B.',
            'progress_baru' => '25.00',
            'status_pekerjaan' => 'proses',
            'is_visible' => 1,
        ], $this->admin());

        $documentB = app(DocumentService::class)->upload($assignmentB, [
            'jenis_dokumen_id' => DocumentType::where('nama_jenis', 'invoice')->firstOrFail()->id_jenis_dokumen,
            'nomor_dokumen' => 'DOC-E10-B',
            'tanggal_dokumen' => now()->toDateString(),
            'keterangan' => 'Dokumen B',
            'is_visible_to_client' => 1,
        ], $this->admin(), UploadedFile::fake()->create('bukti-e10.pdf', 16, 'application/pdf'));

        $paymentB = app(PaymentService::class)->createTerm($assignmentB, [
            'termin_ke' => 1,
            'jumlah' => '1000000.00',
            'tanggal_jatuh_tempo' => now()->addDays(3)->toDateString(),
        ], $this->admin());

        $this->actingAs($this->admin());

        $this->get(route('admin.projects.assignments.edit', [$projectA, $assignmentB]))->assertForbidden();

        foreach ([
            'progress.index' => route('admin.projects.assignments.progress.index', [$projectA, $assignmentB]),
            'progress.edit' => route('admin.projects.assignments.progress.edit', [$projectA, $assignmentB, $updateB]),
            'documents.index' => route('admin.projects.assignments.documents.index', [$projectA, $assignmentB]),
            'documents.edit' => route('admin.projects.assignments.documents.edit', [$projectA, $assignmentB, $documentB]),
            'payments.index' => route('admin.projects.assignments.payments.index', [$projectA, $assignmentB]),
            'payments.edit' => route('admin.projects.assignments.payments.edit', [$projectA, $assignmentB, $paymentB]),
        ] as $label => $path) {
            $status = $this->get($path)->getStatusCode();
            $this->assertContains($status, [403, 404], $label.' returned '.$status);
        }

        // Pastikan data induk A sendiri tetap bisa diakses.
        $this->get(route('admin.projects.assignments.progress.index', [$projectA, $assignmentA]))->assertOk();
    }

    public function test_client_report_export_rejects_foreign_project_filter(): void
    {
        [$clientA] = $this->clientProject('Client Filter A E10 '.uniqid());
        [, $projectB] = $this->clientProject('Client Filter B E10 '.uniqid());

        $this->actingAs($clientA->user)
            ->get(route('client.reports.export', [
                'jenis' => 'progres',
                'project_id' => $projectB->id_project,
                'format' => 'csv',
            ]))
            ->assertRedirect()
            ->assertSessionHasErrors('project_id');
    }

    public function test_vendor_service_mismatch_with_vendor_parameter_is_rejected(): void
    {
        $vendorA = Vendor::factory()->create(['nama_vendor' => 'Vendor A E10 '.uniqid()]);
        $vendorB = Vendor::factory()->create(['nama_vendor' => 'Vendor B E10 '.uniqid()]);

        $serviceB = VendorService::factory()->create([
            'vendor_id' => $vendorB->id_vendor,
            'nama_layanan' => 'Layanan B E10 '.uniqid(),
        ]);

        $this->actingAs($this->admin())
            ->get(route('admin.vendors.services.edit', [$vendorA, $serviceB]))
            ->assertNotFound();
    }

    public function test_request_id_is_generated_and_echoed_for_logging(): void
    {
        $response = $this->get('/login')->assertOk();

        $header = $response->headers->get('X-Request-ID');
        $this->assertNotNull($header);
        $this->assertTrue(Str::isUuid((string) $header));

        $this->withHeader('X-Request-ID', 'audit-e10-123')
            ->get('/login')
            ->assertOk()
            ->assertHeader('X-Request-ID', 'audit-e10-123');

        $sanitized = $this->withHeader('X-Request-ID', 'spaced value')
            ->get('/login')
            ->assertOk()
            ->headers->get('X-Request-ID');

        $this->assertNotSame('spaced value', $sanitized);
        $this->assertTrue(Str::isUuid((string) $sanitized));
    }

    public function test_backup_commands_validate_driver_and_path_and_health_check_passes(): void
    {
        Config::set('backup.database.driver', 'sqlite');
        $this->artisan('gwt:db:backup')->assertFailed();

        Config::set('backup.database.driver', 'mysql');
        $this->artisan('gwt:db:restore', ['file' => '../.env', '--force' => true])->assertFailed();

        $this->artisan('gwt:health')->assertSuccessful();
    }

    public function test_upload_throttle_counts_files_not_requests(): void
    {
        $request = function (int $count, string $ip): Request {
            $files = [];

            for ($i = 0; $i < $count; $i++) {
                $files[] = UploadedFile::fake()->create('file-'.$i.'.pdf', 1, 'application/pdf');
            }

            $created = Request::create('/upload', 'POST', [], [], ['files' => $files]);
            $created->server->set('REMOTE_ADDR', $ip);
            $created->setUserResolver(fn () => null);

            return $created;
        };

        $middleware = new ThrottleUploads;

        $allowed = $middleware->handle($request(1, '10.10.1.1'), fn () => new Response('ok', 200));
        $this->assertSame(200, $allowed->getStatusCode());

        $this->expectException(ThrottleRequestsException::class);
        $middleware->handle($request(21, '10.10.1.2'), fn () => new Response('ok', 200));
    }

    public function test_soft_deleted_files_are_pruned_only_after_retention(): void
    {
        [, $project] = $this->clientProject('Project Retensi E10 '.uniqid());
        $assignment = $this->assignment($project, 'Layanan Retensi E10 '.uniqid());

        $document = app(DocumentService::class)->upload($assignment, [
            'jenis_dokumen_id' => DocumentType::where('nama_jenis', 'invoice')->firstOrFail()->id_jenis_dokumen,
            'nomor_dokumen' => 'DOC-E10-RETENSI',
            'tanggal_dokumen' => now()->toDateString(),
            'keterangan' => 'Dokumen untuk uji retensi.',
            'is_visible_to_client' => 1,
        ], $this->admin(), UploadedFile::fake()->create('retensi-e10.pdf', 16, 'application/pdf'));

        $document->delete();

        ProjectVendorDocument::withTrashed()
            ->whereKey($document->getKey())
            ->update(['deleted_at' => now()->subDays(31)]);

        $path = (string) $document->path_file;
        Storage::disk('local')->assertExists($path);

        $this->artisan('gwt:files:prune')->assertSuccessful();
        Storage::disk('local')->assertExists($path);

        $this->artisan('gwt:files:prune', ['--force' => true])->assertSuccessful();
        Storage::disk('local')->assertMissing($path);

        $this->assertNotNull(ProjectVendorDocument::withTrashed()->find($document->getKey()));
    }
}
