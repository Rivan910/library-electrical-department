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
        $this->assertSame('wiring-diagram.pdf', $document->original_filename);
        $this->assertNotSame('documents/wiring-diagram.pdf', $document->file_path);
        $this->assertStringStartsWith('documents/', $document->file_path);
        Storage::disk('public')->assertExists($document->file_path);

        $viewResponse = $this->actingAs($user)->get(route('documents.view', $document));
        $viewResponse->assertOk();
        $viewResponse->assertHeader('Content-Type', 'application/pdf');

        $downloadResponse = $this->actingAs($user)->get(route('documents.download', $document));
        $downloadResponse->assertOk();
        $this->assertStringContainsString(
            'wiring-diagram.pdf',
            (string) $downloadResponse->headers->get('Content-Disposition')
        );

        // Replace PDF via modal uploadPdf -> updates original_filename to Profile.pdf
        $replacementPdf = UploadedFile::fake()->create('Profile.pdf', 128, 'application/pdf');
        $this->actingAs($user)->post(route('documents.pdf.upload', $document), [
            'file' => $replacementPdf,
        ])->assertRedirect();

        $document->refresh();
        $this->assertSame('Profile.pdf', $document->original_filename);
        $this->assertNotNull($document->file_path);

        // Delete PDF -> clears both file_path and original_filename
        $this->actingAs($user)->delete(route('documents.pdf.delete', $document))->assertRedirect();
        $document->refresh();
        $this->assertNull($document->file_path);
        $this->assertNull($document->original_filename);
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

    public function test_content_is_not_auto_guessed_from_title_and_is_nullable_on_create(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $syncMock = $this->createMock(LibrarySheetSyncService::class);
        $syncMock->expects($this->once())
            ->method('appendDocument')
            ->with($this->callback(fn (Document $doc) => $doc->content === null));
        $this->app->instance(LibrarySheetSyncService::class, $syncMock);

        $createResponse = $this->actingAs($admin)->post(route('documents.store'), [
            'document_no' => 'EL-RAW-001',
            'title' => 'Main Turbine Drawing Manual Electrical Parts List',
            'vendor' => 'Siemens',
            'date' => '2026-12-09',
            'rack' => 'R-01',
            'content' => '',
        ]);

        $createResponse->assertRedirect(route('library.index'));
        $createResponse->assertSessionHas('success');

        $doc = Document::where('document_no', 'EL-RAW-001')->firstOrFail();
        $this->assertNull($doc->content);
        $this->assertSame('-', $doc->display_content);
        $this->assertSame([], \App\Http\Controllers\DocumentController::getDistinctDocumentTypes());

        $createPage = $this->actingAs($admin)->get(route('documents.create'));
        $createPage->assertOk();
        $createPage->assertSee('Content');
        $createPage->assertDontSee('Document Type');

        $editPage = $this->actingAs($admin)->get(route('documents.edit', $doc));
        $editPage->assertOk();
        $editPage->assertSee('Content');
        $editPage->assertDontSee('Document Type');
        $editPage->assertHeader('X-Content-Type-Options', 'nosniff');
        $editPage->assertHeader('X-Frame-Options', 'SAMEORIGIN');
    }

    public function test_spoofed_mime_type_with_pdf_extension_and_path_traversal_are_rejected(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create(['role' => 'admin']);

        $tmpPath = tempnam(sys_get_temp_dir(), 'spoof_');
        file_put_contents($tmpPath, 'PLAIN TEXT CONTENT NOT A VALID PDF HEADER');
        $spoofedPdf = new UploadedFile($tmpPath, 'spoofed.pdf', 'application/pdf', null, true);

        try {
            $response = $this->actingAs($admin)->from(route('documents.create'))->post(route('documents.store'), [
                'document_no' => 'EL-SPOOF-001',
                'title' => 'Spoofed Payload Test',
                'vendor' => 'ABB',
                'date' => '2026-12-09',
                'rack' => 'R-01',
                'file' => $spoofedPdf,
            ]);
        } finally {
            if (file_exists($tmpPath)) {
                @unlink($tmpPath);
            }
        }

        $response->assertRedirect(route('documents.create'));
        $response->assertSessionHasErrors('file');
        $this->assertDatabaseMissing('documents', ['document_no' => 'EL-SPOOF-001']);

        $traversedDoc = Document::create([
            'document_no' => 'EL-TRAV-001',
            'title' => 'Traversal Attempt',
            'vendor' => 'Siemens',
            'date' => '2026-12-09',
            'rack' => 'R-01',
            'file_path' => '../.env',
        ]);

        $this->actingAs($admin)->get(route('documents.view', $traversedDoc))->assertNotFound();
        $this->actingAs($admin)->get(route('documents.download', $traversedDoc))->assertNotFound();
    }
}
