<?php

namespace App\Http\Controllers;

use App\Models\Document;
use App\Models\User;
use App\Services\GoogleSheetsService;
use App\Services\LibrarySheetSyncService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class SettingController extends Controller
{
    /**
     * Display the system settings page.
     */
    public function index(Request $request): View
    {
        $spreadsheetId = trim((string) config('services.google_sheets.spreadsheet_id', ''));
        $libraryTab = trim((string) config('services.google_sheets.library_tab', 'library')) ?: 'library';
        $serviceAccountExists = file_exists(storage_path('app/google/service-account.json'));
        $isSpreadsheetConfigured = $spreadsheetId !== '';
        $isSheetsConnected = $serviceAccountExists && $isSpreadsheetConfigured;

        $lastSyncedRaw = Document::max('updated_at');
        $lastSyncedAt = $lastSyncedRaw ? Carbon::parse($lastSyncedRaw) : null;

        $storageUsage = $this->getStorageUsage(storage_path('app/public/documents'));

        $racks = $this->getRacks();
        $rackCodes = array_values(array_map(fn (array $rack) => $rack['code'], $racks));

        $totalByRack = $rackCodes !== []
            ? Document::query()
                ->selectRaw('rack, COUNT(*) as total')
                ->whereIn('rack', $rackCodes)
                ->groupBy('rack')
                ->pluck('total', 'rack')
            : collect();

        $unavailableByRack = $rackCodes !== []
            ? Document::query()
                ->selectRaw('rack, COUNT(*) as total')
                ->whereIn('rack', $rackCodes)
                ->whereNotNull('notes')
                ->where(function (Builder $q) {
                    $q->where('notes', 'like', '%rusak%')
                        ->orWhere('notes', 'like', '%hilang%')
                        ->orWhere('notes', 'like', '%damaged%')
                        ->orWhere('notes', 'like', '%missing%')
                        ->orWhere('notes', 'like', '%tidak tersedia%')
                        ->orWhere('notes', 'like', '%dipinjam%')
                        ->orWhere('notes', 'like', '%borrowed%');
                })
                ->groupBy('rack')
                ->pluck('total', 'rack')
            : collect();

        $rackStats = [];
        foreach ($racks as $rack) {
            $code = $rack['code'];
            $total = (int) ($totalByRack[$code] ?? 0);
            $unavailable = (int) ($unavailableByRack[$code] ?? 0);
            $rackStats[] = [
                'id' => $rack['id'],
                'code' => $code,
                'name' => $rack['name'],
                'description' => $rack['description'],
                'total' => $total,
                'available' => max(0, $total - $unavailable),
                'unavailable' => $unavailable,
                'status' => $rack['status'],
            ];
        }

        $users = User::query()->orderBy('id')->get();
        $userStatuses = $this->getUserStatuses();
        $documentTypes = DocumentController::getDistinctDocumentTypes();
        $documentSettings = $this->getDocumentSettings();
        $systemPreferences = $this->getSystemPreferences();

        return view('settings.index', [
            'user' => $request->user(),
            'totalRacks' => count($rackCodes),
            'rackStats' => $rackStats,
            'users' => $users,
            'userStatuses' => $userStatuses,
            'documentTypes' => $documentTypes,
            'documentSettings' => $documentSettings,
            'systemPreferences' => $systemPreferences,
            'maskedSpreadsheetId' => $this->maskSpreadsheetId($spreadsheetId),
            'isSpreadsheetConfigured' => $isSpreadsheetConfigured,
            'libraryTab' => $libraryTab,
            'serviceAccountExists' => $serviceAccountExists,
            'isSheetsConnected' => $isSheetsConnected,
            'lastSyncedAt' => $lastSyncedAt,
            'totalDocuments' => Document::count(),
            'storedFilesCount' => $storageUsage['count'],
            'storedFilesSize' => $storageUsage['formatted'],
        ]);
    }

    /**
     * Update the authenticated user's profile information.
     */
    public function updateProfile(Request $request): RedirectResponse
    {
        $user = $request->user();

        $phpAvatarError = $_FILES['avatar']['error'] ?? null;
        if ($phpAvatarError === UPLOAD_ERR_INI_SIZE || $phpAvatarError === UPLOAD_ERR_FORM_SIZE) {
            throw ValidationException::withMessages([
                'avatar' => sprintf(
                    'Profile photo exceeds server PHP upload limit (%s).',
                    ini_get('upload_max_filesize') ?: '2M'
                ),
            ]);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'lowercase',
                'max:255',
                Rule::unique(User::class)->ignore($user->id),
            ],
            'avatar' => ['nullable', 'file', 'extensions:jpg,jpeg,png', 'max:2048'],
        ]);

        $user->name = $validated['name'];
        $user->email = $validated['email'];

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        $uploadedAvatar = false;
        if ($request->hasFile('avatar')) {
            $avatarFile = $request->file('avatar');
            if (!$avatarFile->isValid()) {
                throw ValidationException::withMessages([
                    'avatar' => $avatarFile->getErrorMessage() ?: 'Uploaded profile photo is invalid.',
                ]);
            }

            Storage::disk('public')->makeDirectory('avatars');

            $existingAvatarPath = $user->avatar_path;
            if ($existingAvatarPath && Storage::disk('public')->exists($existingAvatarPath)) {
                Storage::disk('public')->delete($existingAvatarPath);
            }

            $storedAvatarPath = $avatarFile->store('avatars', 'public');
            if ($storedAvatarPath === false || $storedAvatarPath === '') {
                throw ValidationException::withMessages([
                    'avatar' => 'Failed to save profile photo to storage.',
                ]);
            }

            if (Schema::hasColumn('users', 'avatar')) {
                $user->avatar = $storedAvatarPath;
            }

            $avatars = $this->getUserAvatars();
            $avatars[(string) $user->id] = $storedAvatarPath;
            $this->persistUserAvatars($avatars);
            $uploadedAvatar = true;
        }

        $user->save();

        return redirect()
            ->route('settings.index')
            ->with('active_tab', 'profile')
            ->with(
                'success',
                $uploadedAvatar
                    ? 'Administrator profile and photo updated successfully.'
                    : 'Administrator profile updated successfully.'
            );
    }

    /**
     * Serve the user's saved profile photo from public storage.
     */
    public function showAvatar(User $user)
    {
        $path = $user->avatar_path;
        if (!$path || !Storage::disk('public')->exists($path)) {
            abort(404);
        }

        return response()->file(Storage::disk('public')->path($path), [
            'Cache-Control' => 'no-cache, must-revalidate',
        ]);
    }

    /**
     * Delete the authenticated user's saved profile photo.
     */
    public function destroyAvatar(Request $request): RedirectResponse
    {
        $user = $request->user();
        $userIdKey = (string) $user->id;

        $existingPath = $user->avatar_path;
        if ($existingPath && Storage::disk('public')->exists($existingPath)) {
            Storage::disk('public')->delete($existingPath);
        }

        if (Schema::hasColumn('users', 'avatar')) {
            $user->avatar = null;
            $user->save();
        }

        $avatars = $this->getUserAvatars();
        if (array_key_exists($userIdKey, $avatars)) {
            if (Storage::disk('public')->exists($avatars[$userIdKey])) {
                Storage::disk('public')->delete($avatars[$userIdKey]);
            }
            unset($avatars[$userIdKey]);
            $this->persistUserAvatars($avatars);
        }

        return redirect()
            ->route('settings.index')
            ->with('active_tab', 'profile')
            ->with('success', 'Profile photo removed successfully.');
    }

    /**
     * Update the authenticated user's password.
     */
    public function updatePassword(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', Password::defaults(), 'confirmed'],
        ]);

        $request->user()->update([
            'password' => Hash::make($validated['password']),
        ]);

        return redirect()
            ->route('settings.index')
            ->with('active_tab', 'profile')
            ->with('success', 'Administrator password updated successfully.');
    }

    /**
     * Save document upload & classification preferences.
     */
    public function updateDocumentSettings(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'default_document_type' => ['required', 'string', Rule::in(['Drawing', 'Electrical Doc', 'Parts List', 'Manual'])],
            'max_upload_size' => ['required', 'integer', Rule::in([10, 25, 50])],
            'default_status' => ['required', 'string', Rule::in(['available', 'unavailable'])],
            'allowed_formats' => ['required', 'array', 'min:1'],
            'allowed_formats.*' => ['string', Rule::in(['PDF', 'DOCX', 'XLSX'])],
        ]);

        $payload = [
            'default_document_type' => $validated['default_document_type'],
            'max_upload_size' => (int) $validated['max_upload_size'],
            'default_status' => $validated['default_status'],
            'allowed_formats' => array_values(array_unique($validated['allowed_formats'])),
        ];

        Storage::disk('local')->put(
            'settings/document.json',
            json_encode($payload, JSON_PRETTY_PRINT)
        );

        return redirect()
            ->route('settings.index')
            ->with('active_tab', 'documents')
            ->with('success', 'Document settings saved successfully.');
    }

    /**
     * Add a new rack to the workshop storage configuration.
     */
    public function storeRack(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'rack_number' => ['required', 'string', 'max:20'],
            'rack_name' => ['required', 'string', 'max:100'],
            'rack_description' => ['nullable', 'string', 'max:255'],
            'rack_status' => ['required', 'string', Rule::in(['Active', 'Maintenance'])],
        ]);

        $racks = $this->getRacks();
        $normalizedCode = strtoupper(trim($validated['rack_number']));

        foreach ($racks as $existing) {
            if (strtoupper($existing['code']) === $normalizedCode) {
                return redirect()
                    ->route('settings.index')
                    ->withInput()
                    ->with('active_tab', 'racks')
                    ->withErrors(['rack_number' => "Rack {$normalizedCode} already exists."]);
            }
        }

        $maxId = 0;
        foreach ($racks as $existing) {
            $maxId = max($maxId, (int) ($existing['id'] ?? 0));
        }

        $racks[] = [
            'id' => (string) ($maxId + 1),
            'code' => $normalizedCode,
            'name' => trim($validated['rack_name']),
            'description' => trim((string) ($validated['rack_description'] ?? '')) ?: '-',
            'status' => $validated['rack_status'],
        ];

        $this->persistRacks($racks);

        return redirect()
            ->route('settings.index')
            ->with('active_tab', 'racks')
            ->with('success', "Rack {$normalizedCode} added successfully.");
    }

    /**
     * Confirm and save current rack configuration.
     */
    public function saveRacks(): RedirectResponse
    {
        $this->persistRacks($this->getRacks());

        return redirect()
            ->route('settings.index')
            ->with('active_tab', 'racks')
            ->with('success', 'Rack configuration saved successfully.');
    }

    /**
     * Delete a rack from the workshop storage configuration.
     */
    public function destroyRack(string $id): RedirectResponse
    {
        $racks = $this->getRacks();
        $deletedCode = null;
        $remaining = [];

        foreach ($racks as $rack) {
            if ((string) ($rack['id'] ?? '') === $id) {
                $deletedCode = $rack['code'];
                continue;
            }
            $remaining[] = $rack;
        }

        if ($deletedCode === null) {
            return redirect()
                ->route('settings.index')
                ->with('active_tab', 'racks')
                ->with('error', 'Rack not found.');
        }

        $this->persistRacks($remaining);

        return redirect()
            ->route('settings.index')
            ->with('active_tab', 'racks')
            ->with('success', "Rack {$deletedCode} deleted successfully.");
    }

    /**
     * Create a new user account from the User Management tab.
     */
    public function storeUser(Request $request): RedirectResponse
    {
        if (strtolower((string) ($request->user()?->role ?? '')) !== 'admin') {
            abort(403, 'Anda tidak memiliki akses.');
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique(User::class, 'email')],
            'password' => ['required', 'string', 'min:6'],
            'role' => ['required', 'string', Rule::in([
                'Admin',
                'Administrator',
                'Viewer',
                'admin',
                'viewer',
            ])],
            'status' => ['required', 'string', Rule::in(['Active', 'Inactive'])],
        ]);

        $normalizedRole = in_array(strtolower($validated['role']), ['admin', 'administrator'], true)
            ? 'admin'
            : 'viewer';

        $attributes = [
            'name' => trim($validated['name']),
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
        ];

        if (Schema::hasColumn('users', 'role')) {
            $attributes['role'] = $normalizedRole;
        }

        if (Schema::hasColumn('users', 'status')) {
            $attributes['status'] = $validated['status'];
        }

        $createdUser = User::create($attributes);

        $statuses = $this->getUserStatuses();
        $statuses[(string) $createdUser->id] = $validated['status'];
        $this->persistUserStatuses($statuses);

        return redirect()
            ->route('settings.index')
            ->with('active_tab', 'users')
            ->with('success', "User {$createdUser->name} created successfully.");
    }

    /**
     * Update an existing user account from the User Management tab.
     */
    public function updateUser(Request $request, User $user): RedirectResponse
    {
        if (strtolower((string) ($request->user()?->role ?? '')) !== 'admin') {
            abort(403, 'Anda tidak memiliki akses.');
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:255',
                Rule::unique(User::class, 'email')->ignore($user->id),
            ],
            'password' => ['nullable', 'string', 'min:6'],
            'role' => ['required', 'string', Rule::in([
                'Admin',
                'Administrator',
                'Viewer',
                'admin',
                'viewer',
            ])],
            'status' => ['required', 'string', Rule::in(['Active', 'Inactive'])],
        ]);

        $normalizedRole = in_array(strtolower($validated['role']), ['admin', 'administrator'], true)
            ? 'admin'
            : 'viewer';

        $user->name = trim($validated['name']);
        $user->email = $validated['email'];

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        if ($request->filled('password')) {
            $user->password = Hash::make((string) $validated['password']);
        }

        if (Schema::hasColumn('users', 'role')) {
            $user->role = $normalizedRole;
        }

        if (Schema::hasColumn('users', 'status')) {
            $user->status = $validated['status'];
        }

        $user->save();

        $statuses = $this->getUserStatuses();
        $statuses[(string) $user->id] = $validated['status'];
        $this->persistUserStatuses($statuses);

        return redirect()
            ->route('settings.index')
            ->with('active_tab', 'users')
            ->with('success', "User {$user->name} updated successfully.");
    }

    /**
     * Confirm user management configuration changes.
     */
    public function saveUsers(Request $request): RedirectResponse
    {
        if (strtolower((string) ($request->user()?->role ?? '')) !== 'admin') {
            abort(403, 'Anda tidak memiliki akses.');
        }

        return redirect()
            ->route('settings.index')
            ->with('active_tab', 'users')
            ->with('success', 'User management settings saved successfully.');
    }

    /**
     * Delete a user account (preventing self-deletion).
     */
    public function destroyUser(Request $request, User $user): RedirectResponse
    {
        if (strtolower((string) ($request->user()?->role ?? '')) !== 'admin') {
            abort(403, 'Anda tidak memiliki akses.');
        }

        if ((int) $request->user()->id === (int) $user->id) {
            return redirect()
                ->route('settings.index')
                ->with('active_tab', 'users')
                ->with('error', 'You cannot delete your own active account.');
        }

        $deletedName = $user->name;
        $deletedId = (string) $user->id;
        $user->delete();

        $statuses = $this->getUserStatuses();
        if (array_key_exists($deletedId, $statuses)) {
            unset($statuses[$deletedId]);
            $this->persistUserStatuses($statuses);
        }

        $avatars = $this->getUserAvatars();
        if (array_key_exists($deletedId, $avatars)) {
            if (Storage::disk('public')->exists($avatars[$deletedId])) {
                Storage::disk('public')->delete($avatars[$deletedId]);
            }
            unset($avatars[$deletedId]);
            $this->persistUserAvatars($avatars);
        }

        return redirect()
            ->route('settings.index')
            ->with('active_tab', 'users')
            ->with('success', "User {$deletedName} deleted successfully.");
    }

    private function getUserStatuses(): array
    {
        if (!Storage::disk('local')->exists('settings/user_statuses.json')) {
            return [];
        }

        $decoded = json_decode((string) Storage::disk('local')->get('settings/user_statuses.json'), true);

        return is_array($decoded) ? $decoded : [];
    }

    private function persistUserStatuses(array $statuses): void
    {
        Storage::disk('local')->put(
            'settings/user_statuses.json',
            json_encode($statuses, JSON_PRETTY_PRINT)
        );
    }

    private function getUserAvatars(): array
    {
        if (!Storage::disk('local')->exists('settings/user_avatars.json')) {
            return [];
        }

        $decoded = json_decode((string) Storage::disk('local')->get('settings/user_avatars.json'), true);

        return is_array($decoded) ? $decoded : [];
    }

    private function persistUserAvatars(array $avatars): void
    {
        Storage::disk('local')->put(
            'settings/user_avatars.json',
            json_encode($avatars, JSON_PRETTY_PRINT)
        );
    }

    /**
     * Read persisted racks or seed R-01 through R-12 by default.
     */
    private function getRacks(): array
    {
        if (!Storage::disk('local')->exists('settings/racks.json')) {
            $defaults = $this->defaultRacks();
            $this->persistRacks($defaults);

            return $defaults;
        }

        $decoded = json_decode((string) Storage::disk('local')->get('settings/racks.json'), true);
        if (!is_array($decoded)) {
            $defaults = $this->defaultRacks();
            $this->persistRacks($defaults);

            return $defaults;
        }

        return array_values($decoded);
    }

    private function persistRacks(array $racks): void
    {
        Storage::disk('local')->put(
            'settings/racks.json',
            json_encode(array_values($racks), JSON_PRETTY_PRINT)
        );
    }

    private function defaultRacks(): array
    {
        $seed = [
            ['R-01', 'Turbine Drawings', 'Turbine & rotating equipment drawings'],
            ['R-02', 'Control Systems', 'PLC, DCS & control cabinet schematics'],
            ['R-03', 'Process Manuals', 'Kiln & raw mill process operating manuals'],
            ['R-04', 'Electrical Drives', 'VFD, soft-starter & motor drive manuals'],
            ['R-05', 'Switchgear & MCC', 'Medium & low voltage switchgear diagrams'],
            ['R-06', 'Instrumentation', 'Field sensors, transmitters & loop diagrams'],
            ['R-07', 'Power Distribution', 'Transformer, substation & single-line drawings'],
            ['R-08', 'Parts & Spare Lists', 'OEM spare part catalogs & BOM lists'],
            ['R-09', 'As-Built Archives', 'Commissioning & plant as-built documentation'],
            ['R-10', 'Crusher & Conveyor', 'Material handling electrical & drive docs'],
            ['R-11', 'Packer & Silo', 'Cement dispatch & packing plant schematics'],
            ['R-12', 'General Reference', 'Standards, datasheets & calibration records'],
        ];

        $racks = [];
        foreach ($seed as $index => [$code, $name, $description]) {
            $racks[] = [
                'id' => (string) ($index + 1),
                'code' => $code,
                'name' => $name,
                'description' => $description,
                'status' => 'Active',
            ];
        }

        return $racks;
    }

    /**
     * Read persisted document preferences with workshop defaults.
     */
    private function getDocumentSettings(): array
    {
        $defaults = [
            'default_document_type' => 'Drawing',
            'max_upload_size' => 50,
            'default_status' => 'available',
            'allowed_formats' => ['PDF', 'DOCX', 'XLSX'],
        ];

        if (!Storage::disk('local')->exists('settings/document.json')) {
            return $defaults;
        }

        $decoded = json_decode((string) Storage::disk('local')->get('settings/document.json'), true);
        if (!is_array($decoded)) {
            return $defaults;
        }

        $allowedFormats = array_values(array_intersect(
            ['PDF', 'DOCX', 'XLSX'],
            is_array($decoded['allowed_formats'] ?? null) ? $decoded['allowed_formats'] : $defaults['allowed_formats']
        ));

        return [
            'default_document_type' => in_array($decoded['default_document_type'] ?? '', ['Drawing', 'Electrical Doc', 'Parts List', 'Manual'], true)
                ? $decoded['default_document_type']
                : $defaults['default_document_type'],
            'max_upload_size' => in_array((int) ($decoded['max_upload_size'] ?? 0), [10, 25, 50], true)
                ? (int) $decoded['max_upload_size']
                : $defaults['max_upload_size'],
            'default_status' => in_array($decoded['default_status'] ?? '', ['available', 'unavailable'], true)
                ? $decoded['default_status']
                : $defaults['default_status'],
            'allowed_formats' => $allowedFormats !== [] ? $allowedFormats : $defaults['allowed_formats'],
        ];
    }

    /**
     * Save localization and notification preferences.
     */
    public function updatePreferences(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'date_format' => ['required', 'string', Rule::in(['DD MMM YYYY', 'YYYY-MM-DD', 'DD/MM/YYYY', 'MM/DD/YYYY'])],
            'language' => ['required', 'string', Rule::in(['English', 'Bahasa Indonesia'])],
        ]);

        $payload = [
            'date_format' => $validated['date_format'],
            'language' => $validated['language'],
            'email_notifications' => $request->boolean('email_notifications'),
            'document_activity_alerts' => $request->boolean('document_activity_alerts'),
            'rack_status_alerts' => $request->boolean('rack_status_alerts'),
        ];

        Storage::disk('local')->put(
            'settings/preferences.json',
            json_encode($payload, JSON_PRETTY_PRINT)
        );

        return redirect()
            ->route('settings.index')
            ->with('active_tab', 'preferences')
            ->with('success', 'System preferences saved successfully.');
    }

    /**
     * Read persisted localization and notification preferences with defaults.
     */
    private function getSystemPreferences(): array
    {
        $defaults = [
            'date_format' => 'DD MMM YYYY',
            'language' => 'English',
            'email_notifications' => true,
            'document_activity_alerts' => true,
            'rack_status_alerts' => false,
        ];

        if (!Storage::disk('local')->exists('settings/preferences.json')) {
            return $defaults;
        }

        $decoded = json_decode((string) Storage::disk('local')->get('settings/preferences.json'), true);
        if (!is_array($decoded)) {
            return $defaults;
        }

        return [
            'date_format' => in_array($decoded['date_format'] ?? '', ['DD MMM YYYY', 'YYYY-MM-DD', 'DD/MM/YYYY', 'MM/DD/YYYY'], true)
                ? $decoded['date_format']
                : $defaults['date_format'],
            'language' => in_array($decoded['language'] ?? '', ['English', 'Bahasa Indonesia'], true)
                ? $decoded['language']
                : $defaults['language'],
            'email_notifications' => array_key_exists('email_notifications', $decoded)
                ? (bool) $decoded['email_notifications']
                : $defaults['email_notifications'],
            'document_activity_alerts' => array_key_exists('document_activity_alerts', $decoded)
                ? (bool) $decoded['document_activity_alerts']
                : $defaults['document_activity_alerts'],
            'rack_status_alerts' => array_key_exists('rack_status_alerts', $decoded)
                ? (bool) $decoded['rack_status_alerts']
                : $defaults['rack_status_alerts'],
        ];
    }

    /**
     * Trigger a manual synchronization with Google Sheets.
     */
    public function syncNow(Request $request): RedirectResponse
    {
        $returnTab = in_array($request->input('return_tab'), ['documents', 'preferences', 'system'], true)
            ? ($request->input('return_tab') === 'system' ? 'preferences' : $request->input('return_tab'))
            : 'documents';

        try {
            $googleSheets = app(GoogleSheetsService::class);
            $syncService = app(LibrarySheetSyncService::class);

            $googleSheets->clearCache();
            $result = $syncService->sync();

            return redirect()
                ->route('settings.index')
                ->with('active_tab', $returnTab)
                ->with(
                    'success',
                    sprintf(
                        'Google Sheets synchronized successfully! Total: %d documents (Inserted: %d, Updated: %d, Unchanged: %d, Deleted: %d).',
                        $result['total_rows'],
                        $result['inserted'],
                        $result['updated'],
                        $result['unchanged'],
                        $result['deleted']
                    )
                );
        } catch (Throwable $e) {
            return redirect()
                ->route('settings.index')
                ->with('active_tab', $returnTab)
                ->with('error', 'Failed to synchronize Google Sheets: ' . $e->getMessage());
        }
    }

    /**
     * Clear compiled application, route, config, and view caches.
     */
    public function clearCache(): RedirectResponse
    {
        try {
            Artisan::call('optimize:clear');

            return redirect()
                ->route('settings.index')
                ->with('active_tab', 'preferences')
                ->with('success', 'Application, route, config, and view caches cleared successfully.');
        } catch (Throwable $e) {
            return redirect()
                ->route('settings.index')
                ->with('active_tab', 'preferences')
                ->with('error', 'Failed to clear application cache: ' . $e->getMessage());
        }
    }

    private function maskSpreadsheetId(string $spreadsheetId): string
    {
        if ($spreadsheetId === '') {
            return 'Not Configured';
        }

        $length = strlen($spreadsheetId);
        if ($length <= 10) {
            return str_repeat('•', max(0, $length - 4)) . substr($spreadsheetId, -4);
        }

        return substr($spreadsheetId, 0, 6) . str_repeat('•', 8) . substr($spreadsheetId, -4);
    }

    /**
     * Calculate file count and human-readable disk usage inside a directory.
     */
    private function getStorageUsage(string $directory): array
    {
        if (!File::isDirectory($directory)) {
            return [
                'count' => 0,
                'bytes' => 0,
                'formatted' => '0 B',
            ];
        }

        $files = File::allFiles($directory);
        $totalBytes = 0;

        foreach ($files as $file) {
            $totalBytes += $file->getSize();
        }

        return [
            'count' => count($files),
            'bytes' => $totalBytes,
            'formatted' => $this->formatBytes($totalBytes),
        ];
    }

    private function formatBytes(int $bytes): string
    {
        if ($bytes <= 0) {
            return '0 B';
        }

        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $power = (int) floor(log($bytes, 1024));
        $power = min($power, count($units) - 1);

        if ($power === 0) {
            return $bytes . ' B';
        }

        return number_format($bytes / (1024 ** $power), 2) . ' ' . $units[$power];
    }
}
