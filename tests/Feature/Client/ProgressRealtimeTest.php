<?php

namespace Tests\Feature\Client;

use App\Models\Client;
use App\Models\Project;
use App\Models\User;
use App\Models\VendorService;
use App\Models\VendorUpdateMedia;
use App\Services\AssignmentService;
use App\Services\ProgressService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProgressRealtimeTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
        Storage::fake('local');

        config([
            'gwt.realtime.cache_seconds' => 2,
            'gwt.realtime.sse_duration_seconds' => 1,
            'gwt.realtime.sse_interval_seconds' => 1,
        ]);
    }

    private function admin(): User
    {
        return User::where('email', config('gwt.admin.email'))->firstOrFail();
    }

    private function projectWithAssignment(?Client $client = null): array
    {
        $project = Project::factory()->for($client ?? Client::factory(), 'client')->create();

        $service = VendorService::factory()->create([
            'nama_layanan' => 'Layanan Visible E06',
        ]);

        $assignment = app(AssignmentService::class)->create($project, [
            'vendor_service_id' => $service->id_vendor_service,
            'status_booking' => 'confirmed',
            'harga_kesepakatan' => '10000000.00',
            'jumlah_dp' => '0',
            'target_mulai' => now()->subDays(3)->toDateString(),
            'target_selesai' => now()->addDays(3)->toDateString(),
        ], $this->admin());

        return [$project, $assignment];
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'judul_update' => 'Update visible E06',
            'deskripsi' => 'Deskripsi visible E06.',
            'progress_baru' => '40',
            'status_pekerjaan' => 'proses',
            'is_visible' => 1,
            'catatan_internal' => null,
        ], $overrides);
    }

    public function test_client_sees_only_visible_progress_without_internal_data(): void
    {
        [$project, $assignment] = $this->projectWithAssignment();
        $service = app(ProgressService::class);

        $visible = $service->record($assignment, $this->payload([
            'catatan_internal' => 'RAHASIA-INTERNAL-E06',
            'media' => [UploadedFile::fake()->create('dokumentasi-visible.jpg', 10, 'image/jpeg')],
        ]), $this->admin());

        $service->record($assignment, $this->payload([
            'judul_update' => 'Update hidden E06',
            'deskripsi' => 'DESKRIPSI-HIDDEN-E06',
            'progress_baru' => '90',
            'is_visible' => 0,
            'catatan_internal' => 'ALASAN-HIDDEN-E06',
        ]), $this->admin());

        $client = $project->client;

        $this->actingAs($client->user)
            ->get(route('client.projects.show', $project))
            ->assertOk()
            ->assertSee('40,0%')
            ->assertDontSee('RAHASIA-INTERNAL-E06')
            ->assertDontSee('Update hidden E06');

        $this->get(route('client.projects.assignments.progress', [$project, $assignment]))
            ->assertOk()
            ->assertSee('Update visible E06')
            ->assertSee('Deskripsi visible E06.')
            ->assertSee('dokumentasi-visible.jpg')
            ->assertDontSee('Update hidden E06')
            ->assertDontSee('DESKRIPSI-HIDDEN-E06')
            ->assertDontSee('ALASAN-HIDDEN-E06')
            ->assertDontSee('RAHASIA-INTERNAL-E06');

        $response = $this->get(route('client.state'))
            ->assertOk()
            ->assertHeaderContains('Cache-Control', 'no-store');

        $body = (string) $response->getContent();
        $state = json_decode($body, true);

        $this->assertEquals(40.0, $state['projects'][0]['vendors'][0]['progress']);
        $this->assertEquals(40.0, $state['projects'][0]['progress']);
        $this->assertCount(1, $state['projects'][0]['vendors'][0]['updates']);
        $this->assertStringContainsString('dokumentasi-visible.jpg', $body);
        $this->assertStringNotContainsString('Update hidden E06', $body);
        $this->assertStringNotContainsString('ALASAN-HIDDEN-E06', $body);
        $this->assertStringNotContainsString('catatan_internal', $body);
        $this->assertStringNotContainsString('path_file', $body);
        $this->assertStringNotContainsString('progress_terkini', $body);

        $media = $visible->media()->firstOrFail();
        $this->assertStringNotContainsString($media->path_file, $body);
    }

    public function test_client_isolation_blocks_other_client_progress_media_and_write_routes(): void
    {
        [$projectA, $assignmentA] = $this->projectWithAssignment();
        [$projectB, $assignmentB] = $this->projectWithAssignment();
        $service = app(ProgressService::class);

        $visibleA = $service->record($assignmentA, $this->payload([
            'media' => [UploadedFile::fake()->create('media-a.jpg', 10, 'image/jpeg')],
        ]), $this->admin());

        $hiddenA = $service->record($assignmentA, $this->payload([
            'judul_update' => 'Hidden milik A',
            'is_visible' => 0,
            'catatan_internal' => 'Rahasia A',
            'media' => [UploadedFile::fake()->create('media-hidden-a.jpg', 10, 'image/jpeg')],
        ]), $this->admin());

        $visibleB = $service->record($assignmentB, $this->payload([
            'judul_update' => 'Update milik client B',
            'media' => [UploadedFile::fake()->create('media-b.jpg', 10, 'image/jpeg')],
        ]), $this->admin());

        $this->actingAs($projectA->client->user)
            ->get(route('client.projects.assignments.progress', [$projectB, $assignmentB]))
            ->assertNotFound()
            ->assertDontSee('Update milik client B');

        $this->get(route('client.projects.assignments.progress', [$projectA, $assignmentA]))
            ->assertOk()
            ->assertDontSee('Hidden milik A')
            ->assertDontSee('Update milik client B');

        $this->get(route('client.progress.media.download', $visibleA->media()->firstOrFail()))
            ->assertOk();

        $this->get(route('client.progress.media.download', $hiddenA->media()->firstOrFail()))
            ->assertForbidden();

        $this->get(route('client.progress.media.download', $visibleB->media()->firstOrFail()))
            ->assertForbidden();

        $this->post(route('admin.projects.assignments.progress.store', [$projectA, $assignmentA]), $this->payload())
            ->assertForbidden();

        $this->put(route('admin.projects.assignments.progress.update', [$projectA, $assignmentA, $visibleA]), $this->payload())
            ->assertForbidden();

        $this->delete(route('admin.projects.assignments.progress.destroy', [$projectA, $assignmentA, $visibleA]))
            ->assertForbidden();

        $this->assertDatabaseCount('vendor_progress_updates', 3);
        $this->assertDatabaseCount('vendor_update_media', 3);
    }

    public function test_sse_endpoint_streams_safe_state(): void
    {
        [$project, $assignment] = $this->projectWithAssignment();
        $service = app(ProgressService::class);

        $service->record($assignment, $this->payload([
            'judul_update' => 'Update SSE visible',
        ]), $this->admin());

        $service->record($assignment, $this->payload([
            'judul_update' => 'Update SSE hidden',
            'is_visible' => 0,
            'catatan_internal' => 'RAHASIA-SSE',
        ]), $this->admin());

        $response = $this->actingAs($project->client->user)
            ->get(route('client.events'))
            ->assertOk()
            ->assertHeaderContains('Content-Type', 'text/event-stream')
            ->assertHeaderContains('Cache-Control', 'no-cache')
            ->assertHeader('X-Accel-Buffering', 'no');

        $body = (string) $response->streamedContent();

        $this->assertStringContainsString('event: state', $body);
        $this->assertStringContainsString('Update SSE visible', $body);
        $this->assertStringNotContainsString('Update SSE hidden', $body);
        $this->assertStringNotContainsString('RAHASIA-SSE', $body);
        $this->assertStringNotContainsString('catatan_internal', $body);
        $this->assertStringNotContainsString('path_file', $body);
    }

    public function test_sse_sends_ping_when_only_generated_at_changes(): void
    {
        [$project] = $this->projectWithAssignment();

        config([
            'gwt.realtime.cache_seconds' => 1,
            'gwt.realtime.sse_duration_seconds' => 2,
            'gwt.realtime.sse_interval_seconds' => 1,
        ]);

        $body = (string) $this->actingAs($project->client->user)
            ->get(route('client.events'))
            ->assertOk()
            ->streamedContent();

        $this->assertSame(1, substr_count($body, 'event: state'));
        $this->assertStringContainsString(': ping', $body);
    }

    public function test_media_upload_rejects_invalid_type_size_and_count(): void
    {
        [$project, $assignment] = $this->projectWithAssignment();

        $this->actingAs($this->admin());

        $tooMany = array_fill(0, 11, UploadedFile::fake()->create('banyak.jpg', 10, 'image/jpeg'));
        $this->post(route('admin.projects.assignments.progress.store', [$project, $assignment]), $this->payload([
            'media' => $tooMany,
        ]))->assertSessionHasErrors('media');

        $this->post(route('admin.projects.assignments.progress.store', [$project, $assignment]), $this->payload([
            'media' => [UploadedFile::fake()->create('dokumen.txt', 1, 'text/plain')],
        ]))->assertSessionHasErrors('media.0');

        $this->post(route('admin.projects.assignments.progress.store', [$project, $assignment]), $this->payload([
            'media' => [UploadedFile::fake()->create('besar.mp4', 20481, 'video/mp4')],
        ]))->assertSessionHasErrors('media.0');

        $this->assertSame(0, VendorUpdateMedia::count());
        $this->assertSame(0, $assignment->progressUpdates()->count());
    }
}
