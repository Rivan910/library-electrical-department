<?php

namespace Tests\Feature;

use App\Models\Document;
use App\Models\User;
use App\Services\GoogleSheetsService;
use App\Services\LibrarySheetSyncService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class SettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_cannot_access_settings_routes(): void
    {
        $this->get(route('settings.index'))->assertRedirect(route('login'));
        $this->put(route('settings.profile'), [])->assertRedirect(route('login'));
        $this->delete(route('settings.profile.avatar.destroy'))->assertRedirect(route('login'));
        $this->put(route('settings.password'), [])->assertRedirect(route('login'));
        $this->post(route('settings.racks.store'), [])->assertRedirect(route('login'));
        $this->put(route('settings.racks.save'), [])->assertRedirect(route('login'));
        $this->put(route('settings.racks.update', '1'), [])->assertRedirect(route('login'));
        $this->delete(route('settings.racks.destroy', '1'))->assertRedirect(route('login'));
        $this->post(route('settings.users.store'), [])->assertRedirect(route('login'));
        $this->put(route('settings.users.save'), [])->assertRedirect(route('login'));
        $this->put(route('settings.users.update', 1), [])->assertRedirect(route('login'));
        $this->delete(route('settings.users.destroy', 1))->assertRedirect(route('login'));
        $this->post(route('settings.sync'))->assertRedirect(route('login'));
        $this->post(route('settings.cache-clear'))->assertRedirect(route('login'));
    }

    public function test_authenticated_user_can_view_tabbed_settings_page(): void
    {
        $user = User::factory()->create([
            'name' => 'Workshop Admin',
            'email' => 'admin@indocement.test',
            'role' => 'admin',
        ]);

        Document::create([
            'document_no' => 'DOC-001',
            'title' => 'Main Switchgear Manual',
            'rack' => 'R-01',
        ]);

        config()->set('services.google_sheets.spreadsheet_id', '1NG3RgWxjXhafJTN2XfsRdDlpTbHILf3K3OM4rR8lkcs');
        config()->set('services.google_sheets.library_tab', 'library');

        $response = $this->actingAs($user)->get(route('settings.index'));

        $response->assertOk();
        $response->assertSee('ADMINISTRATION');
        $response->assertSee('System Settings');
        $response->assertSee('CONFIGURATION CENTER');
        $response->assertSee('Administrator access');
        $response->assertSee('Profile Settings');
        $response->assertDontSee('Document Settings');
        $response->assertDontSee('Upload preferences');
        $response->assertDontSee('Default Document Type');
        $response->assertDontSee('Maximum Upload Size');
        $response->assertDontSee('Default Document Status');
        $response->assertDontSee('Allowed File Formats');
        $response->assertSee('Rack Management');
        $response->assertSee('User Management');
        $response->assertSee('RACK NUMBER');
        $response->assertSee('NAME');
        $response->assertSee('USERNAME');
        $response->assertSee('ROLE');
        $response->assertSee('ACTIONS');
        $response->assertDontSee('ACCOUNT STATUS');
        $response->assertDontSee('Email Address');
        $response->assertSee('Admin');
        $response->assertDontSee('value="Document Controller"', false);
        $response->assertSee('R-01');
        $response->assertSee('R-12');
        $response->assertSee('Workshop Admin');
        $response->assertSee('is-active');
    }

    public function test_document_settings_section_is_removed_and_default_tab_is_profile(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($admin)->get(route('settings.index'));

        $response->assertOk();
        $response->assertSee('data-tab-btn="profile"', false);
        $response->assertSee('data-tab-btn="racks"', false);
        $response->assertSee('data-tab-btn="users"', false);
        $response->assertDontSee('data-tab-btn="documents"', false);
        $response->assertDontSee('data-tab-panel="documents"', false);
        $response->assertDontSee('Document Settings');
        $response->assertDontSee('Allowed File Formats');

        // Default active panel is profile (not hidden)
        $response->assertSee('<div data-tab-panel="profile" class="">', false);
        $response->assertSee('<div data-tab-panel="racks" class="hidden">', false);
    }

    public function test_user_can_add_and_delete_rack(): void
    {
        Storage::fake('local');
        $user = User::factory()->create(['role' => 'admin']);

        $createResponse = $this->actingAs($user)->post(route('settings.racks.store'), [
            'rack_number' => 'R-13',
            'rack_name' => 'HV Substation',
            'rack_description' => 'High-voltage transformer & relay schematics',
            'rack_status' => 'Maintenance',
        ]);

        $createResponse->assertRedirect(route('settings.index'));
        $createResponse->assertSessionHas('success');
        $createResponse->assertSessionHas('active_tab', 'racks');

        $racks = json_decode(Storage::disk('local')->get('settings/racks.json'), true);
        $this->assertCount(13, $racks);
        $createdRack = collect($racks)->firstWhere('code', 'R-13');
        $this->assertNotNull($createdRack);
        $this->assertSame('HV Substation', $createdRack['name']);
        $this->assertSame('Maintenance', $createdRack['status']);

        $duplicateResponse = $this->actingAs($user)->from(route('settings.index'))->post(route('settings.racks.store'), [
            'rack_number' => 'r-13',
            'rack_name' => 'Duplicate',
            'rack_description' => 'Should fail',
            'rack_status' => 'Active',
        ]);

        $duplicateResponse->assertRedirect(route('settings.index'));
        $duplicateResponse->assertSessionHasErrors('rack_number');

        $deleteResponse = $this->actingAs($user)->delete(route('settings.racks.destroy', $createdRack['id']));
        $deleteResponse->assertRedirect(route('settings.index'));
        $deleteResponse->assertSessionHas('success');
        $deleteResponse->assertSessionHas('active_tab', 'racks');

        $remaining = json_decode(Storage::disk('local')->get('settings/racks.json'), true);
        $this->assertCount(12, $remaining);
        $this->assertNull(collect($remaining)->firstWhere('code', 'R-13'));
    }

    public function test_admin_can_edit_rack_and_maintenance_rack_is_filtered_from_add_document(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create(['role' => 'admin']);
        $viewer = User::factory()->create(['role' => 'viewer']);

        Document::create([
            'document_no' => 'DOC-R01-HIST',
            'title' => 'Legacy Turbine Schematic',
            'rack' => 'R-01',
        ]);

        // Settings page renders edit rack button and form
        $settingsPage = $this->actingAs($admin)->get(route('settings.index'));
        $settingsPage->assertOk();
        $settingsPage->assertSee('edit-rack-btn');
        $settingsPage->assertSee('editRackForm');

        // Viewer is forbidden from updating a rack
        $this->actingAs($viewer)
            ->put(route('settings.racks.update', '1'), [
                'rack_number' => 'R-01',
                'rack_name' => 'Unauthorized',
                'rack_status' => 'Maintenance',
            ])
            ->assertForbidden();

        // Duplicate rack number (R-02) is rejected when editing R-01
        $duplicateResponse = $this->actingAs($admin)
            ->from(route('settings.index'))
            ->put(route('settings.racks.update', '1'), [
                'rack_number' => 'R-02',
                'rack_name' => 'Duplicate Code',
                'rack_status' => 'Active',
            ]);
        $duplicateResponse->assertRedirect(route('settings.index'));
        $duplicateResponse->assertSessionHasErrors('rack_number');

        // Admin updates R-01 to Maintenance with new name & description
        $updateResponse = $this->actingAs($admin)->put(route('settings.racks.update', '1'), [
            'rack_number' => 'R-01',
            'rack_name' => 'Turbine Overhaul Bay',
            'rack_description' => 'Temporarily under shelf reorganization',
            'rack_status' => 'Maintenance',
        ]);

        $updateResponse->assertRedirect(route('settings.index'));
        $updateResponse->assertSessionHas('active_tab', 'racks');
        $updateResponse->assertSessionHas('success');

        $racks = json_decode(Storage::disk('local')->get('settings/racks.json'), true);
        $rack1 = collect($racks)->firstWhere('id', '1');
        $this->assertSame('Turbine Overhaul Bay', $rack1['name']);
        $this->assertSame('Temporarily under shelf reorganization', $rack1['description']);
        $this->assertSame('Maintenance', $rack1['status']);

        // Add Document dropdown excludes R-01 (Maintenance) and keeps R-02 (Active)
        $createPage = $this->actingAs($admin)->get(route('documents.create'));
        $createPage->assertOk();
        $createPage->assertDontSee('<option value="R-01"', false);
        $createPage->assertSee('<option value="R-02"', false);

        // Submitting a document to Maintenance rack R-01 is rejected
        $storeInvalid = $this->actingAs($admin)->from(route('documents.create'))->post(route('documents.store'), [
            'document_no' => 'DOC-NEW-99',
            'title' => 'New Turbine Doc',
            'vendor' => 'GE',
            'document_type' => 'Drawing',
            'date' => '2026-12-09',
            'rack' => 'R-01',
        ]);
        $storeInvalid->assertRedirect(route('documents.create'));
        $storeInvalid->assertSessionHasErrors('rack');

        // Browse by Rack still renders R-01 safely with Maintenance badge and historical document
        $browsePage = $this->actingAs($viewer)->get(route('documents.racks', ['rack' => 'R-01']));
        $browsePage->assertOk();
        $browsePage->assertSee('R-01');
        $browsePage->assertSee('Maintenance');
        $browsePage->assertSee('Legacy Turbine Schematic');

        // Admin updates R-01 back to Active
        $restoreResponse = $this->actingAs($admin)->put(route('settings.racks.update', '1'), [
            'rack_number' => 'R-01',
            'rack_name' => 'Turbine Drawings',
            'rack_description' => 'Turbine & rotating equipment drawings',
            'rack_status' => 'Active',
        ]);
        $restoreResponse->assertRedirect(route('settings.index'));
        $restoreResponse->assertSessionHas('active_tab', 'racks');

        $createPageAfter = $this->actingAs($admin)->get(route('documents.create'));
        $createPageAfter->assertOk();
        $createPageAfter->assertSee('<option value="R-01"', false);
    }

    public function test_user_can_add_and_delete_users_except_self(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create(['role' => 'admin']);

        $createResponse = $this->actingAs($admin)->post(route('settings.users.store'), [
            'name' => 'Budi Santoso',
            'username' => 'budi',
            'password' => 'secret123',
            'role' => 'Viewer',
        ]);

        $createResponse->assertRedirect(route('settings.index'));
        $createResponse->assertSessionHas('success');
        $createResponse->assertSessionHas('active_tab', 'users');

        $created = User::where('username', 'budi')->first();
        $this->assertNotNull($created);
        $this->assertSame('Budi Santoso', $created->name);
        $this->assertSame('budi', $created->username);
        $this->assertSame('budi@p611.local', $created->email);
        $this->assertSame('viewer', $created->role);
        $this->assertTrue(Hash::check('secret123', $created->password));

        $invalidRoleResponse = $this->actingAs($admin)->from(route('settings.index'))->post(route('settings.users.store'), [
            'name' => 'Invalid Role User',
            'username' => 'invaliduser',
            'password' => 'secret123',
            'role' => 'Document Controller',
        ]);
        $invalidRoleResponse->assertRedirect(route('settings.index'));
        $invalidRoleResponse->assertSessionHasErrors('role');

        $selfDeleteResponse = $this->actingAs($admin)->delete(route('settings.users.destroy', $admin));
        $selfDeleteResponse->assertRedirect(route('settings.index'));
        $selfDeleteResponse->assertSessionHas('error');
        $this->assertDatabaseHas('users', ['id' => $admin->id]);

        $deleteResponse = $this->actingAs($admin)->delete(route('settings.users.destroy', $created));
        $deleteResponse->assertRedirect(route('settings.index'));
        $deleteResponse->assertSessionHas('success');
        $deleteResponse->assertSessionHas('active_tab', 'users');
        $this->assertDatabaseMissing('users', ['id' => $created->id]);
    }

    public function test_admin_can_edit_user_and_viewer_cannot_manage_users(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create(['role' => 'admin']);
        $viewer = User::factory()->create([
            'name' => 'Viewer User',
            'username' => 'vieweruser',
            'email' => 'viewer@indocement.test',
            'role' => 'viewer',
            'password' => Hash::make('viewer123'),
        ]);

        // Admin edits the viewer account
        $updateResponse = $this->actingAs($admin)->put(route('settings.users.update', $viewer), [
            'name' => 'Updated Viewer',
            'username' => 'updatedviewer',
            'password' => 'newpass123',
            'role' => 'Admin',
        ]);

        $updateResponse->assertRedirect(route('settings.index'));
        $updateResponse->assertSessionHas('success');
        $updateResponse->assertSessionHas('active_tab', 'users');

        $viewer->refresh();
        $this->assertSame('Updated Viewer', $viewer->name);
        $this->assertSame('updatedviewer', $viewer->username);
        $this->assertSame('admin', $viewer->role);
        $this->assertTrue(Hash::check('newpass123', $viewer->password));

        // Viewer can only access Library and Browse by Rack (Add Document, Reports, Settings hidden + 403)
        $viewer->update(['role' => 'viewer']);

        $libraryResponse = $this->actingAs($viewer)->get(route('library.index'));
        $libraryResponse->assertOk();
        $libraryResponse->assertSee('Library');
        $libraryResponse->assertSee('Browse by Rack');
        $libraryResponse->assertDontSee(route('documents.create'), false);
        $libraryResponse->assertDontSee(route('documents.reports'), false);
        $libraryResponse->assertDontSee(route('settings.index'), false);

        $this->actingAs($viewer)->get(route('documents.racks'))->assertOk();

        $this->actingAs($viewer)->get(route('documents.create'))->assertForbidden();
        $this->actingAs($viewer)->post(route('documents.store'), [])->assertForbidden();
        $this->actingAs($viewer)->get(route('documents.reports'))->assertForbidden();
        $this->actingAs($viewer)->get(route('documents.reports.exportPdf'))->assertForbidden();
        $this->actingAs($viewer)->get(route('documents.reports.exportExcel'))->assertForbidden();
        $this->actingAs($viewer)->get(route('settings.index'))->assertForbidden();
        $this->actingAs($viewer)->put(route('settings.profile'), [])->assertForbidden();
        $this->actingAs($viewer)->put(route('settings.password'), [])->assertForbidden();
        $this->actingAs($viewer)->post(route('settings.racks.store'), [])->assertForbidden();
        $this->actingAs($viewer)->put(route('settings.racks.update', '1'), [])->assertForbidden();
        $this->actingAs($viewer)->delete(route('settings.racks.destroy', '1'))->assertForbidden();
        $this->actingAs($viewer)->post(route('library.sync'))->assertForbidden();
        $this->actingAs($viewer)->post(route('settings.sync'))->assertForbidden();
        $this->actingAs($viewer)->post(route('settings.cache-clear'))->assertForbidden();

        $this->actingAs($viewer)->post(route('settings.users.store'), [
            'name' => 'Unauthorized',
            'username' => 'unauth',
            'password' => 'secret123',
            'role' => 'Viewer',
        ])->assertForbidden();

        $this->actingAs($viewer)->put(route('settings.users.update', $admin), [
            'name' => 'Hacked',
            'username' => $admin->username,
            'role' => 'Viewer',
        ])->assertForbidden();

        $this->actingAs($viewer)->put(route('settings.users.save'), [])->assertForbidden();
        $this->actingAs($viewer)->delete(route('settings.users.destroy', $admin))->assertForbidden();
    }

    public function test_user_can_update_profile(): void
    {
        $user = User::factory()->create([
            'name' => 'Old Name',
            'username' => 'oldadmin',
            'email' => 'old@indocement.test',
            'password' => Hash::make('secret123'),
            'role' => 'admin',
        ]);

        $response = $this->actingAs($user)->put(route('settings.profile'), [
            'name' => 'New Admin Name',
            'username' => 'newadmin',
        ]);

        $response->assertRedirect(route('settings.index'));
        $response->assertSessionHas('success');
        $response->assertSessionHas('active_tab', 'profile');

        $user->refresh();
        $this->assertSame('New Admin Name', $user->name);
        $this->assertSame('newadmin', $user->username);
        $this->assertTrue(Hash::check('secret123', $user->password));
    }

    public function test_admin_can_upload_and_persist_profile_photo(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        $admin = User::factory()->create([
            'name' => 'Admin Photo',
            'username' => 'adminphoto',
            'email' => 'photo@indocement.test',
            'role' => 'admin',
        ]);

        $photo = UploadedFile::fake()->image('avatar.png', 200, 200);

        $response = $this->actingAs($admin)->put(route('settings.profile'), [
            'name' => 'Admin Photo',
            'username' => 'adminphoto',
            'avatar' => $photo,
        ]);

        $response->assertRedirect(route('settings.index'));
        $response->assertSessionHas('success');
        $response->assertSessionHas('active_tab', 'profile');

        $admin->refresh();
        $avatarPath = $admin->avatar_path;
        $this->assertNotNull($avatarPath);
        Storage::disk('public')->assertExists($avatarPath);

        $settingsPage = $this->actingAs($admin)->get(route('settings.index'));
        $settingsPage->assertOk();
        $settingsPage->assertSee($admin->avatar_url, false);
        $settingsPage->assertSee('Remove Photo');

        $this->actingAs($admin)->get(route('avatar.show', $admin))->assertOk();

        $deleteResponse = $this->actingAs($admin)->delete(route('settings.profile.avatar.destroy'));
        $deleteResponse->assertRedirect(route('settings.index'));
        $deleteResponse->assertSessionHas('success');
        $deleteResponse->assertSessionHas('active_tab', 'profile');

        $admin->refresh();
        $this->assertNull($admin->avatar_path);
        Storage::disk('public')->assertMissing($avatarPath);
        $this->actingAs($admin)->get(route('avatar.show', $admin))->assertNotFound();

        $afterDeletePage = $this->actingAs($admin)->get(route('settings.index'));
        $afterDeletePage->assertOk();
        $afterDeletePage->assertDontSee('id="removePhotoBtn"', false);
    }

    public function test_user_can_update_password_with_valid_current_password(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('old-password-123'),
            'role' => 'admin',
        ]);

        $response = $this->actingAs($user)->put(route('settings.password'), [
            'current_password' => 'old-password-123',
            'password' => 'new-password-456',
            'password_confirmation' => 'new-password-456',
        ]);

        $response->assertRedirect(route('settings.index'));
        $response->assertSessionHas('success');
        $response->assertSessionHas('active_tab', 'profile');

        $user->refresh();
        $this->assertTrue(Hash::check('new-password-456', $user->password));
    }

    public function test_password_update_fails_with_incorrect_current_password(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('old-password-123'),
            'role' => 'admin',
        ]);

        $response = $this->actingAs($user)->from(route('settings.index'))->put(route('settings.password'), [
            'current_password' => 'wrong-password',
            'password' => 'new-password-456',
            'password_confirmation' => 'new-password-456',
        ]);

        $response->assertRedirect(route('settings.index'));
        $response->assertSessionHasErrors('current_password');

        $user->refresh();
        $this->assertTrue(Hash::check('old-password-123', $user->password));
    }

    public function test_manual_sync_endpoint_runs_sync_service_and_handles_errors(): void
    {
        $user = User::factory()->create(['role' => 'admin']);

        $googleMock = $this->createMock(GoogleSheetsService::class);
        $googleMock->expects($this->once())->method('clearCache');

        $syncMock = $this->createMock(LibrarySheetSyncService::class);
        $syncMock->expects($this->once())
            ->method('sync')
            ->willReturn([
                'total_rows' => 10,
                'inserted' => 2,
                'updated' => 1,
                'unchanged' => 7,
                'deleted' => 0,
            ]);

        $this->app->instance(GoogleSheetsService::class, $googleMock);
        $this->app->instance(LibrarySheetSyncService::class, $syncMock);

        $response = $this->actingAs($user)->post(route('settings.sync'));
        $response->assertRedirect(route('settings.index'));
        $response->assertSessionHas('success');
        $response->assertSessionHas('active_tab', 'profile');

        $failingGoogleMock = $this->createMock(GoogleSheetsService::class);
        $failingGoogleMock->expects($this->once())->method('clearCache');

        $failingSyncMock = $this->createMock(LibrarySheetSyncService::class);
        $failingSyncMock->expects($this->once())
            ->method('sync')
            ->willThrowException(new RuntimeException('Sheets unreachable'));

        $this->app->instance(GoogleSheetsService::class, $failingGoogleMock);
        $this->app->instance(LibrarySheetSyncService::class, $failingSyncMock);

        $errorResponse = $this->actingAs($user)->post(route('settings.sync'));
        $errorResponse->assertRedirect(route('settings.index'));
        $errorResponse->assertSessionHas('error');
        $errorResponse->assertSessionHas('active_tab', 'profile');
    }

    public function test_cache_clear_endpoint_clears_caches_and_redirects(): void
    {
        $user = User::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($user)->post(route('settings.cache-clear'));

        $response->assertRedirect(route('settings.index'));
        $response->assertSessionHas('success');
        $response->assertSessionHas('active_tab', 'profile');
    }

    public function test_racks_stay_synced_between_settings_library_browse_by_rack_and_reports(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create(['role' => 'admin']);

        $syncMock = $this->createMock(LibrarySheetSyncService::class);
        $syncMock->method('sync')->willReturn([
            'total_rows' => 0,
            'inserted' => 0,
            'updated' => 0,
            'unchanged' => 0,
            'deleted' => 0,
        ]);
        $this->app->instance(LibrarySheetSyncService::class, $syncMock);

        // 1. Add R-13 in Settings
        $this->actingAs($admin)->post(route('settings.racks.store'), [
            'rack_number' => 'R-13',
            'rack_name' => 'Spare Archive',
            'rack_description' => 'Extra shelf',
            'rack_status' => 'Active',
        ])->assertRedirect(route('settings.index'));

        // Library dropdown and KPI reflect R-13
        $libraryResponse = $this->actingAs($admin)->get(route('library.index'));
        $libraryResponse->assertOk();
        $libraryResponse->assertSee('<option value="R-13"', false);
        $libraryResponse->assertSee('Rack R-13', false);
        $libraryResponse->assertSee('<span class="wtl-kpi-num">13</span>', false);

        // Browse by Rack reflects R-13 with dynamic pagination text and selects page 2
        $racksResponse = $this->actingAs($admin)->get(route('documents.racks', ['rack' => 'R-13']));
        $racksResponse->assertOk();
        $racksResponse->assertSee('Showing R-09 – R-13 of 13 racks');
        $racksResponse->assertSee('let currentRackPage = 2;', false);

        // Reports dropdown, label, and chart reflect R-13
        $reportsResponse = $this->actingAs($admin)->get(route('documents.reports'));
        $reportsResponse->assertOk();
        $reportsResponse->assertSee('<option value="R-13"', false);
        $reportsResponse->assertSee('Distribution across R-01 to R-13');
        $reportsResponse->assertSee('13 racks');

        // 2. Document in DB with R-14 also surfaces across Library, Browse by Rack, and Reports
        Document::create([
            'document_no' => 'DOC-R14-001',
            'title' => 'External Rack Doc',
            'rack' => 'R-14',
        ]);

        $libraryWithDoc = $this->actingAs($admin)->get(route('library.index', ['rack' => 'R-14']));
        $libraryWithDoc->assertOk();
        $libraryWithDoc->assertSee('<option value="R-14"', false);
        $libraryWithDoc->assertSee('DOC-R14-001');

        $browseWithDoc = $this->actingAs($admin)->get(route('documents.racks', ['rack' => 'R-14']));
        $browseWithDoc->assertOk();
        $browseWithDoc->assertSee('Showing R-09 – R-14 of 14 racks');
        $browseWithDoc->assertSee('DOC-R14-001');

        // 3. Deleting unused R-13 in Settings removes it from Library and Browse by Rack
        $racks = json_decode(Storage::disk('local')->get('settings/racks.json'), true);
        $rack13 = collect($racks)->firstWhere('code', 'R-13');
        $this->assertNotNull($rack13);

        $this->actingAs($admin)->delete(route('settings.racks.destroy', $rack13['id']))
            ->assertRedirect(route('settings.index'));

        $libraryAfterDelete = $this->actingAs($admin)->get(route('library.index'));
        $libraryAfterDelete->assertOk();
        $libraryAfterDelete->assertDontSee('<option value="R-13"', false);
        $libraryAfterDelete->assertSee('<option value="R-14"', false);
    }
}
