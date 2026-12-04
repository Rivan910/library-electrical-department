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
        $this->put(route('settings.documents'), [])->assertRedirect(route('login'));
        $this->post(route('settings.racks.store'), [])->assertRedirect(route('login'));
        $this->put(route('settings.racks.save'), [])->assertRedirect(route('login'));
        $this->delete(route('settings.racks.destroy', '1'))->assertRedirect(route('login'));
        $this->post(route('settings.users.store'), [])->assertRedirect(route('login'));
        $this->put(route('settings.users.save'), [])->assertRedirect(route('login'));
        $this->put(route('settings.users.update', 1), [])->assertRedirect(route('login'));
        $this->delete(route('settings.users.destroy', 1))->assertRedirect(route('login'));
        $this->put(route('settings.preferences'), [])->assertRedirect(route('login'));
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
        $response->assertSee('Document Settings');
        $response->assertSee('Rack Management');
        $response->assertSee('User Management');
        $response->assertSee('System Preferences');
        $response->assertSee('RACK NUMBER');
        $response->assertSee('RACK NAME');
        $response->assertSee('RACK DESCRIPTION');
        $response->assertSee('USER NAME');
        $response->assertSee('ACCOUNT STATUS');
        $response->assertSee('Admin');
        $response->assertDontSee('value="Document Controller"', false);
        $response->assertSee('Turbine Drawings');
        $response->assertSee('R-01');
        $response->assertSee('R-12');
        $response->assertSee('Date Format');
        $response->assertSee('Notification Preferences');
        $response->assertSee('Email Notifications');
        $response->assertSee('Document Activity Alerts');
        $response->assertSee('Rack Status Alerts');
        $response->assertSee('Workshop Admin');
        $response->assertSee('Allowed File Formats');
        $response->assertDontSee('DWG');
        $response->assertSee('is-active');
    }

    public function test_user_can_save_document_settings_and_dwg_is_rejected(): void
    {
        Storage::fake('local');
        $user = User::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($user)->put(route('settings.documents'), [
            'default_document_type' => 'Electrical Doc',
            'max_upload_size' => 25,
            'default_status' => 'unavailable',
            'allowed_formats' => ['PDF', 'XLSX'],
        ]);

        $response->assertRedirect(route('settings.index'));
        $response->assertSessionHas('success');
        $response->assertSessionHas('active_tab', 'documents');

        Storage::disk('local')->assertExists('settings/document.json');
        $saved = json_decode(Storage::disk('local')->get('settings/document.json'), true);
        $this->assertSame('Electrical Doc', $saved['default_document_type']);
        $this->assertSame(25, $saved['max_upload_size']);
        $this->assertSame('unavailable', $saved['default_status']);
        $this->assertSame(['PDF', 'XLSX'], $saved['allowed_formats']);

        $invalidResponse = $this->actingAs($user)->from(route('settings.index'))->put(route('settings.documents'), [
            'default_document_type' => 'Drawing',
            'max_upload_size' => 50,
            'default_status' => 'available',
            'allowed_formats' => ['DWG'],
        ]);

        $invalidResponse->assertRedirect(route('settings.index'));
        $invalidResponse->assertSessionHasErrors('allowed_formats.0');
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

    public function test_user_can_add_and_delete_users_except_self(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create(['role' => 'admin']);

        $createResponse = $this->actingAs($admin)->post(route('settings.users.store'), [
            'name' => 'Budi Santoso',
            'email' => 'budi@indocement.test',
            'password' => 'secret123',
            'role' => 'Viewer',
            'status' => 'Inactive',
        ]);

        $createResponse->assertRedirect(route('settings.index'));
        $createResponse->assertSessionHas('success');
        $createResponse->assertSessionHas('active_tab', 'users');

        $created = User::where('email', 'budi@indocement.test')->first();
        $this->assertNotNull($created);
        $this->assertSame('Budi Santoso', $created->name);
        $this->assertSame('viewer', $created->role);
        $this->assertTrue(Hash::check('secret123', $created->password));

        $invalidRoleResponse = $this->actingAs($admin)->from(route('settings.index'))->post(route('settings.users.store'), [
            'name' => 'Invalid Role User',
            'email' => 'invalid@indocement.test',
            'password' => 'secret123',
            'role' => 'Document Controller',
            'status' => 'Active',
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
            'email' => 'viewer@indocement.test',
            'role' => 'viewer',
            'password' => Hash::make('viewer123'),
        ]);

        // Admin edits the viewer account
        $updateResponse = $this->actingAs($admin)->put(route('settings.users.update', $viewer), [
            'name' => 'Updated Viewer',
            'email' => 'updated.viewer@indocement.test',
            'password' => 'newpass123',
            'role' => 'Admin',
            'status' => 'Inactive',
        ]);

        $updateResponse->assertRedirect(route('settings.index'));
        $updateResponse->assertSessionHas('success');
        $updateResponse->assertSessionHas('active_tab', 'users');

        $viewer->refresh();
        $this->assertSame('Updated Viewer', $viewer->name);
        $this->assertSame('updated.viewer@indocement.test', $viewer->email);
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
        $this->actingAs($viewer)->put(route('settings.documents'), [])->assertForbidden();
        $this->actingAs($viewer)->post(route('settings.racks.store'), [])->assertForbidden();
        $this->actingAs($viewer)->put(route('settings.preferences'), [])->assertForbidden();
        $this->actingAs($viewer)->post(route('settings.sync'))->assertForbidden();
        $this->actingAs($viewer)->post(route('settings.cache-clear'))->assertForbidden();

        $this->actingAs($viewer)->post(route('settings.users.store'), [
            'name' => 'Unauthorized',
            'email' => 'unauth@indocement.test',
            'password' => 'secret123',
            'role' => 'Viewer',
            'status' => 'Active',
        ])->assertForbidden();

        $this->actingAs($viewer)->put(route('settings.users.update', $admin), [
            'name' => 'Hacked',
            'email' => $admin->email,
            'role' => 'Viewer',
            'status' => 'Active',
        ])->assertForbidden();

        $this->actingAs($viewer)->put(route('settings.users.save'), [])->assertForbidden();
        $this->actingAs($viewer)->delete(route('settings.users.destroy', $admin))->assertForbidden();
    }

    public function test_user_can_update_profile(): void
    {
        $user = User::factory()->create([
            'name' => 'Old Name',
            'email' => 'old@indocement.test',
            'password' => Hash::make('secret123'),
            'role' => 'admin',
        ]);

        $response = $this->actingAs($user)->put(route('settings.profile'), [
            'name' => 'New Admin Name',
            'email' => 'new@indocement.test',
        ]);

        $response->assertRedirect(route('settings.index'));
        $response->assertSessionHas('success');
        $response->assertSessionHas('active_tab', 'profile');

        $user->refresh();
        $this->assertSame('New Admin Name', $user->name);
        $this->assertSame('new@indocement.test', $user->email);
        $this->assertTrue(Hash::check('secret123', $user->password));
    }

    public function test_admin_can_upload_and_persist_profile_photo(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        $admin = User::factory()->create([
            'name' => 'Admin Photo',
            'email' => 'photo@indocement.test',
            'role' => 'admin',
        ]);

        $photo = UploadedFile::fake()->image('avatar.png', 200, 200);

        $response = $this->actingAs($admin)->put(route('settings.profile'), [
            'name' => 'Admin Photo',
            'email' => 'photo@indocement.test',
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
        $response->assertSessionHas('active_tab', 'documents');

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
        $errorResponse->assertSessionHas('active_tab', 'documents');
    }

    public function test_cache_clear_endpoint_clears_caches_and_redirects(): void
    {
        $user = User::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($user)->post(route('settings.cache-clear'));

        $response->assertRedirect(route('settings.index'));
        $response->assertSessionHas('success');
        $response->assertSessionHas('active_tab', 'preferences');
    }

    public function test_user_can_save_system_preferences(): void
    {
        Storage::fake('local');
        $user = User::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($user)->put(route('settings.preferences'), [
            'date_format' => 'YYYY-MM-DD',
            'language' => 'Bahasa Indonesia',
            'email_notifications' => '1',
            'rack_status_alerts' => '1',
        ]);

        $response->assertRedirect(route('settings.index'));
        $response->assertSessionHas('success');
        $response->assertSessionHas('active_tab', 'preferences');

        Storage::disk('local')->assertExists('settings/preferences.json');
        $saved = json_decode(Storage::disk('local')->get('settings/preferences.json'), true);
        $this->assertSame('YYYY-MM-DD', $saved['date_format']);
        $this->assertSame('Bahasa Indonesia', $saved['language']);
        $this->assertTrue($saved['email_notifications']);
        $this->assertFalse($saved['document_activity_alerts']);
        $this->assertTrue($saved['rack_status_alerts']);
    }
}
