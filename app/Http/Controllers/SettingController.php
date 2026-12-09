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

        return view('settings.index', [
            'user' => $request->user(),
            'totalRacks' => count($rackCodes),
            'rackStats' => $rackStats,
            'users' => $users,
            'userStatuses' => $userStatuses,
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
            'username' => [
                'required',
                'string',
                'max:255',
                Rule::unique(User::class, 'username')->ignore($user->id),
            ],
            'avatar' => ['nullable', 'file', 'extensions:jpg,jpeg,png', 'mimes:jpg,jpeg,png', 'max:2048'],
        ]);

        $user->name = trim($validated['name']);
        $user->username = trim($validated['username']);
        if (!$user->email) {
            $user->email = $this->generateUniqueInternalEmail($user->username, $user->id);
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
        if (!$path || str_contains($path, '..') || str_contains($path, "\0") || !Storage::disk('public')->exists($path)) {
            abort(404);
        }

        $diskRoot = realpath(Storage::disk('public')->path(''));
        $fullPath = realpath(Storage::disk('public')->path($path));
        if ($diskRoot === false || $fullPath === false || !str_starts_with($fullPath, $diskRoot . DIRECTORY_SEPARATOR)) {
            abort(404);
        }

        return response()->file($fullPath, [
            'Cache-Control' => 'no-cache, must-revalidate',
            'X-Content-Type-Options' => 'nosniff',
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
     * Update an existing rack's details and status.
     */
    public function updateRack(Request $request, string $id): RedirectResponse
    {
        $validated = $request->validate([
            'rack_number' => ['required', 'string', 'max:20'],
            'rack_name' => ['required', 'string', 'max:100'],
            'rack_description' => ['nullable', 'string', 'max:255'],
            'rack_status' => ['required', 'string', Rule::in(['Active', 'Maintenance'])],
        ]);

        $racks = $this->getRacks();
        $normalizedCode = strtoupper(trim($validated['rack_number']));
        $targetIndex = null;
        $oldCode = null;

        foreach ($racks as $index => $existing) {
            if ((string) ($existing['id'] ?? '') === $id) {
                $targetIndex = $index;
                $oldCode = (string) ($existing['code'] ?? '');
                continue;
            }

            if (strtoupper((string) ($existing['code'] ?? '')) === $normalizedCode) {
                return redirect()
                    ->route('settings.index')
                    ->withInput()
                    ->with('active_tab', 'racks')
                    ->withErrors(['rack_number' => "Rack {$normalizedCode} already exists."]);
            }
        }

        if ($targetIndex === null) {
            return redirect()
                ->route('settings.index')
                ->with('active_tab', 'racks')
                ->with('error', 'Rack not found.');
        }

        $racks[$targetIndex]['code'] = $normalizedCode;
        $racks[$targetIndex]['name'] = trim($validated['rack_name']);
        $racks[$targetIndex]['description'] = trim((string) ($validated['rack_description'] ?? '')) ?: '-';
        $racks[$targetIndex]['status'] = $validated['rack_status'];

        $this->persistRacks($racks);

        if ($oldCode !== null && $oldCode !== '' && $oldCode !== $normalizedCode) {
            Document::where('rack', $oldCode)->update(['rack' => $normalizedCode]);
        }

        return redirect()
            ->route('settings.index')
            ->with('active_tab', 'racks')
            ->with('success', "Rack {$normalizedCode} updated successfully.");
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
            'username' => ['required', 'string', 'max:255', Rule::unique(User::class, 'username')],
            'password' => ['required', 'string', 'min:8'],
            'role' => ['required', 'string', Rule::in([
                'Admin',
                'Administrator',
                'Viewer',
                'admin',
                'viewer',
            ])],
        ]);

        $normalizedRole = in_array(strtolower($validated['role']), ['admin', 'administrator'], true)
            ? 'admin'
            : 'viewer';

        $username = trim($validated['username']);
        $attributes = [
            'name' => trim($validated['name']),
            'username' => $username,
            'email' => $this->generateUniqueInternalEmail($username),
            'password' => Hash::make($validated['password']),
        ];

        if (Schema::hasColumn('users', 'role')) {
            $attributes['role'] = $normalizedRole;
        }

        $createdUser = User::create($attributes);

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
            'username' => [
                'required',
                'string',
                'max:255',
                Rule::unique(User::class, 'username')->ignore($user->id),
            ],
            'password' => ['nullable', 'string', 'min:8'],
            'role' => ['required', 'string', Rule::in([
                'Admin',
                'Administrator',
                'Viewer',
                'admin',
                'viewer',
            ])],
        ]);

        $normalizedRole = in_array(strtolower($validated['role']), ['admin', 'administrator'], true)
            ? 'admin'
            : 'viewer';

        $username = trim($validated['username']);
        $user->name = trim($validated['name']);
        $user->username = $username;

        if (!$user->email || str_ends_with(strtolower((string) $user->email), '@p611.local')) {
            $user->email = $this->generateUniqueInternalEmail($username, $user->id);
        }

        if ($request->filled('password')) {
            $user->password = Hash::make((string) $validated['password']);
        }

        if (Schema::hasColumn('users', 'role')) {
            $user->role = $normalizedRole;
        }

        $user->save();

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

    private function generateUniqueInternalEmail(string $username, ?int $ignoreUserId = null): string
    {
        $localPart = strtolower((string) preg_replace('/[^a-zA-Z0-9._-]/', '', $username));
        if ($localPart === '') {
            $localPart = 'user';
        }

        $candidate = $localPart . '@p611.local';
        $counter = 1;

        while (
            User::query()
                ->where('email', $candidate)
                ->when($ignoreUserId !== null, fn (Builder $q) => $q->where('id', '!=', $ignoreUserId))
                ->exists()
        ) {
            $candidate = $localPart . $counter . '@p611.local';
            $counter++;
        }

        return $candidate;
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
    public static function getConfiguredRacks(): array
    {
        return (new self())->getRacks();
    }

    /**
     * Return rack codes that are currently Active.
     */
    public static function getActiveRackCodes(): array
    {
        $codes = array_values(array_map(
            fn (array $rack) => strtoupper(trim((string) ($rack['code'] ?? ''))),
            array_filter(
                self::getConfiguredRacks(),
                fn (array $rack) => strtolower((string) ($rack['status'] ?? 'Active')) === 'active'
            )
        ));

        $codes = array_values(array_filter(array_unique($codes), fn (string $code) => $code !== ''));
        natsort($codes);

        return array_values($codes);
    }

    /**
     * Return all known rack codes (configured racks merged with distinct document racks), naturally sorted.
     */
    public static function getAllRackCodes(): array
    {
        $configuredCodes = array_map(
            fn (array $rack) => strtoupper(trim((string) ($rack['code'] ?? ''))),
            self::getConfiguredRacks()
        );

        $documentCodes = Document::query()
            ->whereNotNull('rack')
            ->where('rack', '!=', '')
            ->distinct()
            ->pluck('rack')
            ->map(fn ($rack) => strtoupper(trim((string) $rack)))
            ->all();

        $merged = array_values(array_filter(
            array_unique(array_merge($configuredCodes, $documentCodes)),
            fn (string $code) => $code !== ''
        ));

        natsort($merged);

        return array_values($merged);
    }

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

        return array_values(array_map(function (array $rack): array {
            $status = strtolower((string) ($rack['status'] ?? 'Active'));
            $rack['status'] = $status === 'maintenance' ? 'Maintenance' : 'Active';

            return $rack;
        }, $decoded));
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
     * Trigger a manual synchronization with Google Sheets.
     */
    public function syncNow(Request $request): RedirectResponse
    {
        $returnTab = in_array($request->input('return_tab'), ['profile', 'racks', 'users'], true)
            ? $request->input('return_tab')
            : 'profile';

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
                ->with('active_tab', 'profile')
                ->with('success', 'Application, route, config, and view caches cleared successfully.');
        } catch (Throwable $e) {
            return redirect()
                ->route('settings.index')
                ->with('active_tab', 'profile')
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
