<?php

namespace App\Support;

use App\Models\Project;
use App\Models\ProjectVendor;
use App\Models\ProjectVendorDocument;
use Illuminate\Support\Facades\URL;

/**
 * Signed URL berumur pendek untuk download dokumen privat.
 */
final class DocumentDownloadUrl
{
    public function admin(
        Project $project,
        ProjectVendor $assignment,
        ProjectVendorDocument $document
    ): string {
        return $this->make('admin.projects.assignments.documents.download', [
            'project' => $project->getKey(),
            'assignment' => $assignment->getKey(),
            'document' => $document->getKey(),
        ]);
    }

    public function client(ProjectVendorDocument $document): string
    {
        return $this->make('client.documents.download', [
            'document' => $document->getKey(),
        ]);
    }

    /**
     * @param  array<string, mixed>  $parameters
     */
    private function make(string $routeName, array $parameters): string
    {
        $minutes = max(1, (int) config('gwt.documents.signed_minutes', 10));

        return URL::temporarySignedRoute(
            $routeName,
            now()->addMinutes($minutes),
            $parameters
        );
    }
}
