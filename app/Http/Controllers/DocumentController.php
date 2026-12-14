<?php

namespace App\Http\Controllers;

use App\Models\Document;
use App\Services\LibrarySheetSyncService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Throwable;

class DocumentController extends Controller
{
    private function getDistinctVendors()
    {
        return Document::whereNotNull('vendor')
            ->where('vendor', '!=', '')
            ->distinct()
            ->orderBy('vendor')
            ->pluck('vendor');
    }

    /**
     * Build dynamic list of distinct non-empty Content values from the database.
     */
    public static function getDistinctDocumentTypes(): array
    {
        $dbContents = Document::query()
            ->whereNotNull('content')
            ->where('content', '!=', '')
            ->distinct()
            ->orderBy('content')
            ->pluck('content')
            ->all();

        $merged = [];
        $seen = [];

        foreach ($dbContents as $raw) {
            $value = trim((string) $raw);
            if ($value === '') {
                continue;
            }
            $lower = strtolower($value);
            if (isset($seen[$lower])) {
                continue;
            }
            $seen[$lower] = true;
            $merged[] = $value;
        }

        return $merged;
    }

    /**
     * Browse documents grouped by physical rack location.
     */
    public function browseByRack(Request $request)
    {
        $configuredRacks = SettingController::getConfiguredRacks();
        $rackStatusMap = [];
        $rackCodes = [];

        foreach ($configuredRacks as $rack) {
            $code = strtoupper(trim((string) ($rack['code'] ?? '')));
            if ($code === '' || isset($rackStatusMap[$code])) {
                continue;
            }
            $rackStatusMap[$code] = strtolower((string) ($rack['status'] ?? 'Active')) === 'maintenance'
                ? 'Maintenance'
                : 'Active';
            $rackCodes[] = $code;
        }

        // Keep any historical rack codes that still have documents in the database
        $existingDocRacks = Document::query()
            ->whereNotNull('rack')
            ->where('rack', '!=', '')
            ->distinct()
            ->orderBy('rack')
            ->pluck('rack');

        foreach ($existingDocRacks as $docRack) {
            $code = strtoupper(trim((string) $docRack));
            if ($code !== '' && !isset($rackStatusMap[$code])) {
                $rackStatusMap[$code] = 'Maintenance';
                $rackCodes[] = $code;
            }
        }

        if ($rackCodes === []) {
            $rackCodes = array_map(fn ($i) => sprintf('R-%02d', $i), range(1, 12));
            foreach ($rackCodes as $code) {
                $rackStatusMap[$code] = 'Active';
            }
        }

        natsort($rackCodes);
        $rackCodes = array_values($rackCodes);

        $requestedRack = strtoupper(trim((string) $request->input('rack', $rackCodes[0] ?? 'R-01')));
        $selectedRack = in_array($requestedRack, $rackCodes, true) ? $requestedRack : ($rackCodes[0] ?? 'R-01');

        $totalByRack = Document::query()
            ->selectRaw('rack, COUNT(*) as total')
            ->whereIn('rack', $rackCodes)
            ->groupBy('rack')
            ->pluck('total', 'rack');

        $unavailableByRack = Document::query()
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
            ->pluck('total', 'rack');

        $rackStats = [];
        foreach ($rackCodes as $code) {
            $total = (int) ($totalByRack[$code] ?? 0);
            $unavailable = (int) ($unavailableByRack[$code] ?? 0);
            $status = $rackStatusMap[$code] ?? 'Active';
            $rackStats[] = [
                'code' => $code,
                'status' => $status,
                'is_active' => $status === 'Active',
                'total_documents' => $total,
                'unavailable_documents' => $unavailable,
                'available_documents' => max(0, $total - $unavailable),
                'needs_attention' => $unavailable > 0,
            ];
        }

        $selectedRackInfo = collect($rackStats)->firstWhere('code', $selectedRack);

        $search = trim((string) $request->input('search', ''));
        $vendorFilter = trim((string) $request->input('vendor', ''));

        $query = Document::query()
            ->where('rack', $selectedRack)
            ->orderByRaw('LENGTH(document_no) ASC, document_no ASC, id ASC');

        if ($vendorFilter !== '') {
            $query->where('vendor', $vendorFilter);
        }

        if ($search !== '') {
            $like = '%' . $search . '%';
            $query->where(function (Builder $q) use ($like) {
                $q->where('document_no', 'like', $like)
                    ->orWhere('title', 'like', $like)
                    ->orWhere('vendor', 'like', $like)
                    ->orWhere('content', 'like', $like)
                    ->orWhere('notes', 'like', $like);
            });
        }

        $documents = $query->paginate(15)->withQueryString();
        $vendors = $this->getDistinctVendors();

        return view('documents.racks', [
            'rackStats' => $rackStats,
            'selectedRack' => $selectedRack,
            'selectedRackInfo' => $selectedRackInfo,
            'documents' => $documents,
            'vendors' => $vendors,
            'search' => $search,
            'vendorFilter' => $vendorFilter,
        ]);
    }

    /**
     * Build the filtered base query for Analytics & Reports exports.
     */
    private function buildReportQuery(Request $request): array
    {
        $dateRange = trim((string) $request->input('date_range', 'all'));
        $vendorFilter = trim((string) $request->input('vendor', ''));
        $rackFilter = trim((string) $request->input('rack', ''));

        $query = Document::query();

        if ($dateRange === '7_days') {
            $query->where('created_at', '>=', now()->subDays(7));
        } elseif ($dateRange === '30_days') {
            $query->where('created_at', '>=', now()->subDays(30));
        } elseif ($dateRange === 'this_month') {
            $query->whereYear('created_at', now()->year)
                ->whereMonth('created_at', now()->month);
        } elseif ($dateRange === 'this_year') {
            $query->whereYear('created_at', now()->year);
        } else {
            $dateRange = 'all';
        }

        if ($vendorFilter !== '') {
            $query->where('vendor', $vendorFilter);
        }

        if ($rackFilter !== '') {
            $query->where('rack', $rackFilter);
        }

        return [
            'query' => $query,
            'dateRange' => $dateRange,
            'vendorFilter' => $vendorFilter,
            'rackFilter' => $rackFilter,
        ];
    }

    private function applyUnavailableScope(Builder $query): Builder
    {
        return $query->whereNotNull('notes')
            ->where(function (Builder $q) {
                $q->where('notes', 'like', '%rusak%')
                    ->orWhere('notes', 'like', '%hilang%')
                    ->orWhere('notes', 'like', '%damaged%')
                    ->orWhere('notes', 'like', '%missing%')
                    ->orWhere('notes', 'like', '%tidak tersedia%')
                    ->orWhere('notes', 'like', '%dipinjam%')
                    ->orWhere('notes', 'like', '%borrowed%');
            });
    }

    private function isDocumentUnavailable(Document $doc): bool
    {
        $notes = strtolower((string) ($doc->notes ?? ''));
        if ($notes === '') {
            return false;
        }

        foreach (['rusak', 'hilang', 'damaged', 'missing', 'tidak tersedia', 'dipinjam', 'borrowed'] as $keyword) {
            if (str_contains($notes, $keyword)) {
                return true;
            }
        }

        return false;
    }

    private function buildFilterSummary(array $filters): string
    {
        $parts = [];
        $dateLabels = [
            '7_days' => 'Last 7 Days',
            '30_days' => 'Last 30 Days',
            'this_month' => 'This Month',
            'this_year' => 'This Year',
        ];
        if (isset($dateLabels[$filters['dateRange']])) {
            $parts[] = 'Date: ' . $dateLabels[$filters['dateRange']];
        }
        if ($filters['vendorFilter'] !== '') {
            $parts[] = 'Vendor: ' . $filters['vendorFilter'];
        }
        if ($filters['rackFilter'] !== '') {
            $parts[] = 'Rack: ' . $filters['rackFilter'];
        }

        return count($parts) > 0 ? implode(' • ', $parts) : 'All documents - Unfiltered';
    }

    /**
     * Display the Reports & Analytics Overview dashboard.
     */
    public function reports(Request $request)
    {
        $this->ensureAdminRole();

        $filterData = $this->buildReportQuery($request);
        /** @var Builder $baseQuery */
        $baseQuery = $filterData['query'];

        $totalDocuments = (clone $baseQuery)->count();
        $unavailableDocuments = $this->applyUnavailableScope((clone $baseQuery))->count();
        $availableDocuments = max(0, $totalDocuments - $unavailableDocuments);

        $availablePercent = $totalDocuments > 0 ? round(($availableDocuments / $totalDocuments) * 100, 1) : 0;
        $unavailablePercent = $totalDocuments > 0 ? round(($unavailableDocuments / $totalDocuments) * 100, 1) : 0;

        $totalRacks = (clone $baseQuery)
            ->whereNotNull('rack')
            ->where('rack', '!=', '')
            ->distinct('rack')
            ->count('rack');

        $documentsWithFile = (clone $baseQuery)
            ->whereNotNull('file_path')
            ->where('file_path', '!=', '')
            ->count();

        // Top vendors
        $vendorRows = (clone $baseQuery)
            ->selectRaw('vendor, COUNT(*) as total')
            ->whereNotNull('vendor')
            ->where('vendor', '!=', '')
            ->groupBy('vendor')
            ->orderByDesc('total')
            ->get();

        $totalVendorsCount = $vendorRows->count();
        $byVendor = $vendorRows->take(6)->map(fn ($row) => [
            'vendor' => $row->vendor,
            'count' => (int) $row->total,
        ])->values()->all();

        // Availability stats
        $availabilityStats = [
            'available' => ['count' => $availableDocuments, 'percent' => $availablePercent],
            'unavailable' => ['count' => $unavailableDocuments, 'percent' => $unavailablePercent],
        ];

        $rackCodes = SettingController::getAllRackCodes();
        $rackCountsRaw = (clone $baseQuery)
            ->selectRaw('rack, COUNT(*) as total')
            ->whereIn('rack', $rackCodes)
            ->groupBy('rack')
            ->pluck('total', 'rack');

        $byRack = [];
        foreach ($rackCodes as $code) {
            $byRack[] = [
                'code' => $code,
                'count' => (int) ($rackCountsRaw[$code] ?? 0),
            ];
        }

        $recentDocuments = (clone $baseQuery)
            ->latest('id')
            ->take(6)
            ->get()
            ->map(function (Document $doc) {
                $doc->is_unavailable = $this->isDocumentUnavailable($doc);
                return $doc;
            });

        $vendors = $this->getDistinctVendors();
        $activeFilterSummary = $this->buildFilterSummary($filterData);

        return view('documents.reports', [
            'dateRange' => $filterData['dateRange'],
            'vendorFilter' => $filterData['vendorFilter'],
            'rackFilter' => $filterData['rackFilter'],
            'activeFilterSummary' => $activeFilterSummary,
            'totalDocuments' => $totalDocuments,
            'availableDocuments' => $availableDocuments,
            'unavailableDocuments' => $unavailableDocuments,
            'availablePercent' => $availablePercent,
            'totalRacks' => $totalRacks,
            'documentsWithFile' => $documentsWithFile,
            'byVendor' => $byVendor,
            'totalVendorsCount' => $totalVendorsCount,
            'availabilityStats' => $availabilityStats,
            'byRack' => $byRack,
            'recentDocuments' => $recentDocuments,
            'vendors' => $vendors,
            'racks' => $rackCodes,
        ]);
    }

    /**
     * Render a clean print-ready PDF report reflecting current filters.
     */
    public function exportReportsPdf(Request $request)
    {
        $this->ensureAdminRole();

        $filterData = $this->buildReportQuery($request);
        /** @var Builder $baseQuery */
        $baseQuery = $filterData['query'];

        $documents = (clone $baseQuery)
            ->orderByRaw('LENGTH(document_no) ASC, document_no ASC, id ASC')
            ->get()
            ->map(function (Document $doc) {
                $doc->is_unavailable = $this->isDocumentUnavailable($doc);
                return $doc;
            });

        $totalDocuments = $documents->count();
        $unavailableDocuments = $documents->where('is_unavailable', true)->count();
        $availableDocuments = max(0, $totalDocuments - $unavailableDocuments);

        return view('documents.reports-print', [
            'documents' => $documents,
            'totalDocuments' => $totalDocuments,
            'availableDocuments' => $availableDocuments,
            'unavailableDocuments' => $unavailableDocuments,
            'activeFilterSummary' => $this->buildFilterSummary($filterData),
        ]);
    }

    /**
     * Download a CSV spreadsheet of the filtered report records.
     */
    public function exportReportsExcel(Request $request)
    {
        $this->ensureAdminRole();

        $filterData = $this->buildReportQuery($request);
        $documents = (clone $filterData['query'])
            ->orderByRaw('LENGTH(document_no) ASC, document_no ASC, id ASC')
            ->get();

        $filename = 'library-reports-' . now()->format('Y-m-d') . '.csv';

        return response()->streamDownload(function () use ($documents) {
            $handle = fopen('php://output', 'w');
            // UTF-8 BOM for clean Excel opening
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, [
                'Document Number',
                'Document Title',
                'Vendor',
                'Rack Location',
                'Date Added',
                'Status',
            ]);

            foreach ($documents as $doc) {
                $status = $this->isDocumentUnavailable($doc) ? 'Unavailable' : 'Available';
                $dateAdded = $doc->created_at ? $doc->created_at->format('Y-m-d') : ($doc->date ?? '-');

                fputcsv($handle, [
                    $this->sanitizeCsvCell((string) $doc->document_no),
                    $this->sanitizeCsvCell((string) ($doc->title ?: '-')),
                    $this->sanitizeCsvCell((string) ($doc->vendor ?: '-')),
                    $this->sanitizeCsvCell((string) ($doc->rack ?: '-')),
                    $this->sanitizeCsvCell((string) $dateAdded),
                    $status,
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Show the form for creating a new document.
     */
    public function create()
    {
        $this->ensureAdminRole();

        $vendors = $this->getDistinctVendors();
        $documentTypes = self::getDistinctDocumentTypes();
        $racks = SettingController::getActiveRackCodes();

        return view('documents.create', compact('vendors', 'documentTypes', 'racks'));
    }

    /**
     * Show the form for editing an existing document.
     */
    public function edit(Document $document)
    {
        $this->ensureAdminRole();

        $vendors = $this->getDistinctVendors();
        $documentTypes = self::getDistinctDocumentTypes();
        $rackOptions = [];
        foreach (SettingController::getConfiguredRacks() as $rack) {
            $code = (string) ($rack['code'] ?? '');
            $status = (string) ($rack['status'] ?? 'Active');
            $isActive = strtolower($status) === 'active';
            if ($code !== '' && ($isActive || strcasecmp($code, (string) $document->rack) === 0)) {
                $rackOptions[] = [
                    'code' => $code,
                    'status' => $status,
                    'is_active' => $isActive,
                ];
            }
        }

        return view('documents.edit', compact('document', 'vendors', 'documentTypes', 'rackOptions'));
    }

    /**
     * Store a newly created document in storage.
     */
    public function store(Request $request, LibrarySheetSyncService $syncService): RedirectResponse
    {
        $this->ensureAdminRole();
        $this->ensureNoPhpUploadLimitError($request);

        $validated = $request->validate([
            'document_no'       => 'required|string|max:255',
            'title'             => 'required|string|max:255',
            'vendor'            => 'required|string|max:255',
            'document_type'     => 'nullable|string|max:100',
            'type'              => 'nullable|string|max:100',
            'date'              => 'required|date',
            'rack'              => ['required', 'string', 'max:100', Rule::in(SettingController::getActiveRackCodes())],
            'physical_location' => 'nullable|string|max:255',
            'revision'          => 'nullable|string|max:255',
            'content'           => 'nullable|string|max:255',
            'notes'             => 'nullable|string|max:500',
            'file'              => 'nullable|file|extensions:pdf,docx,xlsx|mimes:pdf,docx,xlsx|max:51200', // 50 MB
        ]);

        $docType = trim((string) ($validated['document_type'] ?? $validated['type'] ?? ''));
        $contentValue = trim((string) ($validated['content'] ?? ''));

        $filePath = $this->storeUploadedDocumentFile($request);
        $originalFilename = $request->hasFile('file')
            ? $this->extractSafeOriginalFilename($request->file('file')->getClientOriginalName())
            : null;

        $document = Document::create([
            'document_no'       => $validated['document_no'],
            'title'             => $validated['title'],
            'type'              => $docType !== '' ? $docType : null,
            'date'              => $validated['date'],
            'vendor'            => $validated['vendor'],
            'content'           => $contentValue !== '' ? $contentValue : null,
            'rack'              => $validated['rack'],
            'physical_location' => ($validated['physical_location'] ?? null) ?: null,
            'revision'          => ($validated['revision'] ?? null) ?: null,
            'notes'             => ($validated['notes'] ?? null) ?: null,
            'file_path'         => $filePath,
            'original_filename' => $originalFilename,
        ]);

        try {
            $syncService->appendDocument($document);
        } catch (Throwable $e) {
            return redirect()->route('library.index')
                ->with('warning', 'Saved to database, but failed to sync to Google Sheets: ' . $e->getMessage());
        }

        return redirect()->route('library.index')
            ->with('success', 'Document successfully saved to the library!');
    }

    /**
     * Update an existing document in storage and sync to Google Sheets.
     */
    public function update(Request $request, Document $document, LibrarySheetSyncService $syncService): RedirectResponse
    {
        $this->ensureAdminRole();
        $this->ensureNoPhpUploadLimitError($request);

        $allowedRacksForUpdate = array_values(array_unique(array_merge(
            SettingController::getActiveRackCodes(),
            array_filter([(string) $document->rack])
        )));

        $validated = $request->validate([
            'document_no'       => 'required|string|max:255',
            'title'             => 'required|string|max:255',
            'vendor'            => 'required|string|max:255',
            'document_type'     => 'nullable|string|max:100',
            'type'              => 'nullable|string|max:100',
            'revision'          => 'nullable|string|max:255',
            'document_date'     => 'nullable|date',
            'date'              => 'nullable|date',
            'rack'              => ['required', 'string', 'max:100', Rule::in($allowedRacksForUpdate)],
            'physical_location' => 'nullable|string|max:255',
            'content'           => 'nullable|string|max:255',
            'notes'             => 'nullable|string|max:500',
            'file'              => 'nullable|file|extensions:pdf,docx,xlsx|mimes:pdf,docx,xlsx|max:51200',
        ]);

        $originalDocumentNo = $document->document_no;
        $originalTitle = $document->title;

        $docType = trim((string) ($validated['document_type'] ?? $validated['type'] ?? $document->type ?? ''));
        $docDate = $validated['document_date'] ?? $validated['date'] ?? $document->date;

        $filePath = $this->storeUploadedDocumentFile($request, $document->file_path);
        $originalFilename = $request->hasFile('file')
            ? $this->extractSafeOriginalFilename($request->file('file')->getClientOriginalName())
            : $document->original_filename;

        $document->update([
            'document_no'       => $validated['document_no'],
            'title'             => $validated['title'],
            'vendor'            => $validated['vendor'],
            'type'              => $docType !== '' ? $docType : null,
            'revision'          => ($validated['revision'] ?? null) ?: null,
            'date'              => $docDate ?: null,
            'content'           => ($validated['content'] ?? null) ?: null,
            'rack'              => $validated['rack'],
            'physical_location' => ($validated['physical_location'] ?? null) ?: null,
            'notes'             => ($validated['notes'] ?? null) ?: null,
            'file_path'         => $filePath,
            'original_filename' => $originalFilename,
        ]);

        try {
            $syncService->updateDocument($document, $originalDocumentNo, $originalTitle);
        } catch (Throwable $e) {
            return redirect()->route('library.index')
                ->with('warning', 'Updated in database, but failed to sync to Google Sheets: ' . $e->getMessage());
        }

        return redirect()->route('library.index')
            ->with('success', 'Document successfully updated in the library!');
    }

    /**
     * Remove a document from Google Sheets and MySQL storage.
     */
    public function destroy(Document $document, LibrarySheetSyncService $syncService): RedirectResponse
    {
        $this->ensureAdminRole();
        $sheetsWarning = null;

        try {
            $syncService->deleteDocument($document);
        } catch (Throwable $e) {
            $sheetsWarning = 'Deleted from database, but failed to delete from Google Sheets: ' . $e->getMessage();
        }

        $document->delete();

        if ($sheetsWarning !== null) {
            return redirect()->route('library.index')->with('warning', $sheetsWarning);
        }

        return redirect()->route('library.index')
            ->with('success', 'Document successfully deleted from the library!');
    }

    /**
     * Serve the attached document file inline in the browser (e.g. PDF viewer).
     */
    public function viewFile(Document $document)
    {
        $fullPath = $this->resolveSafePublicFilePath($document->file_path);
        $extension = strtolower(pathinfo($fullPath, PATHINFO_EXTENSION));
        $preferredName = $this->extractSafeOriginalFilename($document->original_filename);
        $fileName = $preferredName ?? preg_replace('/[^A-Za-z0-9._-]+/', '-', basename($fullPath));
        $asciiHeaderName = str_replace(['"', '\\', "\r", "\n"], '', (string) preg_replace('/[^\x20-\x7E]/', '_', $fileName));

        $headers = [
            'Content-Disposition' => 'inline; filename="' . ($asciiHeaderName !== '' ? $asciiHeaderName : basename($fullPath)) . '"',
            'X-Content-Type-Options' => 'nosniff',
        ];

        if ($extension === 'pdf') {
            $headers['Content-Type'] = 'application/pdf';
        }

        return response()->file($fullPath, $headers);
    }

    /**
     * Download the attached document file.
     */
    public function downloadFile(Document $document)
    {
        $fullPath = $this->resolveSafePublicFilePath($document->file_path);

        $preferredName = $this->extractSafeOriginalFilename($document->original_filename);
        if ($preferredName !== null) {
            $asciiDownloadName = trim((string) preg_replace('/[^\x20-\x7E]/', '_', str_replace(['/', '\\', '%'], '_', $preferredName)));
            $downloadName = $asciiDownloadName !== '' ? $asciiDownloadName : basename($fullPath);
        } else {
            $extension = pathinfo($fullPath, PATHINFO_EXTENSION);
            $safeBase = preg_replace('/[^A-Za-z0-9._-]+/', '-', (string) $document->document_no);
            $downloadName = trim($safeBase, '-') !== ''
                ? trim($safeBase, '-') . ($extension ? '.' . $extension : '')
                : basename($fullPath);
        }

        return Storage::disk('public')->download($document->file_path, $downloadName, [
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /**
     * Normalize a client-supplied original filename, stripping any directory components or control chars.
     */
    private function extractSafeOriginalFilename(?string $rawName): ?string
    {
        $trimmed = trim(str_replace('\\', '/', (string) $rawName));
        if ($trimmed === '') {
            return null;
        }

        $base = trim((string) preg_replace('/[\x00-\x1F\x7F]+/', '', basename($trimmed)));

        return $base !== '' && $base !== '.' && $base !== '..' ? mb_substr($base, 0, 255) : null;
    }

    /**
     * Validate that a stored relative path stays strictly inside the public storage disk.
     */
    private function resolveSafePublicFilePath(?string $relativePath): string
    {
        $clean = trim((string) $relativePath);
        if ($clean === '' || str_contains($clean, '..') || str_contains($clean, "\0")) {
            abort(404, 'Document file not found.');
        }

        if (!Storage::disk('public')->exists($clean)) {
            abort(404, 'Document file not found.');
        }

        $diskRoot = realpath(Storage::disk('public')->path(''));
        $resolved = realpath(Storage::disk('public')->path($clean));

        if ($diskRoot === false || $resolved === false || !str_starts_with($resolved, $diskRoot . DIRECTORY_SEPARATOR)) {
            abort(404, 'Document file not found.');
        }

        return $resolved;
    }

    /**
     * Neutralize spreadsheet formula triggers in exported CSV cells.
     */
    private function sanitizeCsvCell(string $value): string
    {
        if ($value !== '-' && preg_match('/^[=+\@\t\r]/', $value)) {
            return "'" . $value;
        }

        return $value;
    }

    /**
     * Ensure only admin users can create, modify, or delete documents and attachments.
     */
    private function ensureAdminRole(): void
    {
        if (strtolower((string) (auth()->user()?->role ?? '')) !== 'admin') {
            abort(403, 'Unauthorized');
        }
    }

    /**
     * Surface a clear validation message when PHP's upload_max_filesize / post_max_size rejects the file.
     */
    private function ensureNoPhpUploadLimitError(Request $request): void
    {
        $phpError = $_FILES['file']['error'] ?? null;
        if ($phpError === UPLOAD_ERR_INI_SIZE || $phpError === UPLOAD_ERR_FORM_SIZE) {
            throw ValidationException::withMessages([
                'file' => sprintf(
                    'File upload exceeds server PHP upload_max_filesize limit (%s). Please increase upload_max_filesize/post_max_size in php.ini or upload a smaller file.',
                    ini_get('upload_max_filesize') ?: '2M'
                ),
            ]);
        }

        if ($phpError !== null && $phpError !== UPLOAD_ERR_OK && $phpError !== UPLOAD_ERR_NO_FILE) {
            throw ValidationException::withMessages([
                'file' => 'Failed to upload file (PHP upload error code ' . (int) $phpError . ').',
            ]);
        }
    }

    /**
     * Store a newly uploaded document file on the public disk, replacing any previous file if provided.
     */
    private function storeUploadedDocumentFile(Request $request, ?string $existingPath = null): ?string
    {
        if (!$request->hasFile('file')) {
            return $existingPath;
        }

        $uploadedFile = $request->file('file');
        if (!$uploadedFile->isValid()) {
            throw ValidationException::withMessages([
                'file' => $uploadedFile->getErrorMessage() ?: 'Uploaded file is invalid.',
            ]);
        }

        // Defense-in-depth: block executable / script headers disguised with allowed extensions
        $realPath = $uploadedFile->getRealPath();
        if ($realPath && is_readable($realPath)) {
            $head = (string) file_get_contents($realPath, false, null, 0, 512);
            if (
                str_starts_with($head, "MZ")
                || str_starts_with($head, "\x7FELF")
                || stripos($head, '<script') !== false
                || stripos($head, '<!doctype html') !== false
            ) {
                throw ValidationException::withMessages([
                    'file' => 'Uploaded file content does not match an allowed document format.',
                ]);
            }
        }

        Storage::disk('public')->makeDirectory('documents');

        if ($existingPath && Storage::disk('public')->exists($existingPath)) {
            Storage::disk('public')->delete($existingPath);
        }

        $storedPath = $uploadedFile->store('documents', 'public');
        if ($storedPath === false || $storedPath === '') {
            throw ValidationException::withMessages([
                'file' => 'Failed to save uploaded file to storage/app/public/documents.',
            ]);
        }

        return $storedPath;
    }

    /**
     * Upload or replace a PDF attachment directly from the Document Detail modal.
     */
    public function uploadPdf(Request $request, Document $document): RedirectResponse
    {
        $this->ensureAdminRole();
        $this->ensureNoPhpUploadLimitError($request);

        $request->validate([
            'file' => ['required', 'file', 'extensions:pdf', 'mimes:pdf', 'max:20480'],
        ]);

        $document->file_path = $this->storeUploadedDocumentFile($request, $document->file_path);
        $document->original_filename = $this->extractSafeOriginalFilename($request->file('file')->getClientOriginalName());
        $document->save();

        return redirect()
            ->back()
            ->with('status', sprintf('PDF file for %s saved successfully.', $document->document_no));
    }

    /**
     * Delete the attached PDF file from a document.
     */
    public function deletePdf(Document $document): RedirectResponse
    {
        $this->ensureAdminRole();

        if ($document->file_path && Storage::disk('public')->exists($document->file_path)) {
            Storage::disk('public')->delete($document->file_path);
        }

        $document->file_path = null;
        $document->original_filename = null;
        $document->save();

        return redirect()
            ->back()
            ->with('status', sprintf('PDF file for %s removed successfully.', $document->document_no));
    }
}
