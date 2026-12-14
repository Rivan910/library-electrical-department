<?php

namespace Tests\Feature;

use App\Models\Document;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ViewerRoleAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_viewer_can_access_read_only_pages_and_view_or_download_files(): void
    {
        Storage::fake('public');
        $viewer = User::factory()->create(['role' => 'viewer']);

        $filePath = UploadedFile::fake()->create('wiring.pdf', 128, 'application/pdf')->store('documents', 'public');
        $document = Document::create([
            'document_no' => 'EL-VIEW-001',
            'title' => 'Viewer Readable Manual',
            'vendor' => 'ABB',
            'type' => 'Manual',
            'date' => '2026-12-03',
            'rack' => 'R-01',
            'file_path' => $filePath,
        ]);

        $this->actingAs($viewer)->get(route('documents.racks'))->assertOk();
        $this->actingAs($viewer)->get(route('documents.view', $document))->assertOk();
        $this->actingAs($viewer)->get(route('documents.download', $document))->assertOk();
    }

    public function test_viewer_does_not_see_write_actions_in_dashboard_racks_or_sidebar(): void
    {
        $viewer = User::factory()->create(['role' => 'viewer']);

        $document = Document::create([
            'document_no' => 'EL-VIEW-002',
            'title' => 'Document Without File',
            'vendor' => 'Siemens',
            'type' => 'Drawing',
            'date' => '2026-12-03',
            'rack' => 'R-01',
            'file_path' => null,
        ]);

        $racksResponse = $this->actingAs($viewer)->get(route('documents.racks'));
        $racksResponse->assertOk();
        $racksResponse->assertSee('Library', false);
        $racksResponse->assertSee('Browse by Rack', false);
        $racksResponse->assertSee('No digital file attached yet', false);
        $racksResponse->assertDontSee('Reports', false);
        $racksResponse->assertDontSee('Upload / Attach File', false);
        $racksResponse->assertDontSee('Edit Document', false);
        $racksResponse->assertDontSee('Delete Document', false);
        $racksResponse->assertDontSee('Add Document', false);
        $racksResponse->assertDontSee('Settings', false);

        $dashboardView = $this->actingAs($viewer)->view('dashboard', [
            'documents' => new LengthAwarePaginator([$document], 1, 15, 1),
            'stats' => ['total_documents' => 1, 'available' => 1, 'racks' => 1],
            'vendors' => ['Siemens'],
            'types' => ['Drawing'],
            'racks' => ['R-01'],
            'search' => '',
            'vendorFilter' => '',
            'typeFilter' => '',
            'rackFilter' => '',
            'lastSyncedAt' => null,
        ]);

        $dashboardView->assertSee('No PDF file attached', false);
        $dashboardView->assertSee('Open / View PDF', false);
        $dashboardView->assertSee('Download File', false);
        $dashboardView->assertDontSee('Reports', false);
        $dashboardView->assertDontSee('Add PDF', false);
        $dashboardView->assertDontSee('Replace PDF', false);
        $dashboardView->assertDontSee('Delete PDF', false);
        $dashboardView->assertDontSee('Edit Document', false);
        $dashboardView->assertDontSee('Delete Document', false);
        $dashboardView->assertDontSee('Add Document', false);
        $dashboardView->assertDontSee('Settings', false);
    }

    public function test_admin_sees_write_actions_and_admin_sidebar_links(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $document = Document::create([
            'document_no' => 'EL-ADM-001',
            'title' => 'Admin Editable Doc',
            'vendor' => 'Siemens',
            'type' => 'Drawing',
            'date' => '2026-12-03',
            'rack' => 'R-01',
            'file_path' => null,
        ]);

        $dashboardView = $this->actingAs($admin)->view('dashboard', [
            'documents' => new LengthAwarePaginator([$document], 1, 15, 1),
            'stats' => ['total_documents' => 1, 'available' => 1, 'racks' => 1],
            'vendors' => ['Siemens'],
            'types' => ['Drawing'],
            'racks' => ['R-01'],
            'search' => '',
            'vendorFilter' => '',
            'typeFilter' => '',
            'rackFilter' => '',
            'lastSyncedAt' => null,
        ]);

        $dashboardView->assertSee('Add PDF', false);
        $dashboardView->assertSee('Replace PDF', false);
        $dashboardView->assertSee('Delete PDF', false);
        $dashboardView->assertSee('Edit Document', false);
        $dashboardView->assertSee('Add Document', false);
        $dashboardView->assertSee('Reports', false);
        $dashboardView->assertSee('Settings', false);

        $this->actingAs($admin)->get(route('documents.reports'))->assertOk();
    }

    public function test_viewer_is_forbidden_from_document_modification_pdf_upload_and_settings_routes(): void
    {
        Storage::fake('public');
        $viewer = User::factory()->create(['role' => 'viewer']);
        $document = Document::create([
            'document_no' => 'EL-LOCK-001',
            'title' => 'Protected Document',
            'vendor' => 'ABB',
            'type' => 'Manual',
            'date' => '2026-12-03',
            'rack' => 'R-01',
        ]);

        $pdf = UploadedFile::fake()->create('blocked.pdf', 100, 'application/pdf');

        $this->actingAs($viewer)->get(route('documents.create'))->assertForbidden();
        $this->actingAs($viewer)->post(route('documents.store'), [])->assertForbidden();
        $this->actingAs($viewer)->get(route('documents.edit', $document))->assertForbidden();
        $this->actingAs($viewer)->put(route('documents.update', $document), [])->assertForbidden();
        $this->actingAs($viewer)->patch(route('documents.update', $document), [])->assertForbidden();
        $this->actingAs($viewer)->delete(route('documents.destroy', $document))->assertForbidden();
        $this->actingAs($viewer)->post(route('documents.pdf.upload', $document), ['file' => $pdf])->assertForbidden();
        $this->actingAs($viewer)->delete(route('documents.pdf.delete', $document))->assertForbidden();
        $this->actingAs($viewer)->get(route('documents.reports'))->assertForbidden();
        $this->actingAs($viewer)->get(route('documents.reports.exportPdf'))->assertForbidden();
        $this->actingAs($viewer)->get(route('documents.reports.exportExcel'))->assertForbidden();
        $this->actingAs($viewer)->get(route('settings.index'))->assertForbidden();
        $this->actingAs($viewer)->post(route('library.sync'))->assertForbidden();
        $this->actingAs($viewer)->post(route('settings.racks.store'), [])->assertForbidden();
        $this->actingAs($viewer)->put(route('settings.racks.update', '1'), [])->assertForbidden();
        $this->actingAs($viewer)->delete(route('settings.racks.destroy', '1'))->assertForbidden();

        $this->assertDatabaseHas('documents', ['id' => $document->id]);
    }
}
