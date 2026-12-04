<?php

namespace Tests\Feature;

use App\Models\Document;
use App\Models\User;
use App\Services\LibrarySheetSyncService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DocumentUploadTest extends TestCase
{
    use RefreshDatabase;

    public function test_create_document_page_renders_dropzone_scripts(): void
    {
        $user = User::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($user)->get(route('documents.create'));

        $response->assertOk();
        $response->assertSee('enctype="multipart/form-data"', false);
        $response->assertSee('window.handleDrop', false);
        $response->assertSee('window.removeSelectedFile', false);
        $response->assertSee("fileInput.addEventListener('change'", false);
    }

    public function test_user_can_upload_pdf_when_creating_document(): void
    {
        Storage::fake('public');
        $user = User::factory()->create(['role' => 'admin']);

        $syncMock = $this->createMock(LibrarySheetSyncService::class);
        $syncMock->expects($this->once())->method('appendDocument');
        $this->app->instance(LibrarySheetSyncService::class, $syncMock);

        $pdf = UploadedFile::fake()->create('wiring-diagram.pdf', 256, 'application/pdf');

        $response = $this->actingAs($user)->post(route('documents.store'), [
            'document_no' => 'EL-PDF-001',
            'title' => 'Kiln Drive Wiring Diagram',
            'vendor' => 'Siemens',
            'document_type' => 'Drawing',
            'revision' => 'Rev. 01',
            'date' => '2026-12-03',
            'rack' => 'R-01',
            'physical_location' => 'Cabinet A',
            'content' => 'Wiring Diagram',
            'notes' => 'Uploaded PDF test',
            'file' => $pdf,
        ]);

        $response->assertRedirect(route('library.index'));
        $response->assertSessionHas('success');

        $document = Document::where('document_no', 'EL-PDF-001')->first();
        $this->assertNotNull($document);
        $this->assertNotNull($document->file_path);
        $this->assertStringStartsWith('documents/', $document->file_path);
        Storage::disk('public')->assertExists($document->file_path);

        $viewResponse = $this->actingAs($user)->get(route('documents.view', $document));
        $viewResponse->assertOk();
        $viewResponse->assertHeader('Content-Type', 'application/pdf');
    }

    public function test_invalid_file_extension_is_rejected_on_upload(): void
    {
        Storage::fake('public');
        $user = User::factory()->create(['role' => 'admin']);

        $invalidFile = UploadedFile::fake()->create('script.exe', 100);

        $response = $this->actingAs($user)->from(route('documents.create'))->post(route('documents.store'), [
            'document_no' => 'EL-BAD-001',
            'title' => 'Invalid File Test',
            'vendor' => 'ABB',
            'document_type' => 'Manual',
            'date' => '2026-12-03',
            'rack' => 'R-02',
            'file' => $invalidFile,
        ]);

        $response->assertRedirect(route('documents.create'));
        $response->assertSessionHasErrors('file');
        $this->assertDatabaseMissing('documents', ['document_no' => 'EL-BAD-001']);
    }
}
