<?php

namespace App\Services;

use App\Models\Document;
use Illuminate\Support\Facades\DB;

class LibrarySheetSyncService
{
    public function __construct(
        private GoogleSheetsService $googleSheets
    ) {
    }

    private function getLibraryTabName(): string
    {
        $tabName = trim((string) config('services.google_sheets.library_tab', 'library'));

        return $tabName !== '' ? $tabName : 'library';
    }

    /**
     * Sinkronisasi data dokumen dari tab 'library' Google Sheets ke tabel documents di MySQL.
     *
     * Struktur Kolom Google Sheets (Mulai Baris 3 / A3:G):
     * A (0) = No
     * B (1) = Document No
     * C (2) = Vendor
     * D (3) = Tittle
     * E (4) = Content
     * F (5) = Rack
     * G (6) = Notes
     */
    public function sync(): array
    {
        $tabName = $this->getLibraryTabName();

        $range = sprintf("'%s'!A3:G", $tabName);
        $rows = $this->googleSheets->readRange($range);

        $inserted = 0;
        $updated = 0;
        $unchanged = 0;
        $deleted = 0;
        $activeRowNumbers = [];

        DB::transaction(function () use (
            $rows,
            &$inserted,
            &$updated,
            &$unchanged,
            &$deleted,
            &$activeRowNumbers
        ) {
            foreach ($rows as $index => $row) {
                $sheetRowNumber = $index + 3; // Karena pembacaan dimulai dari baris ke-3 (A3:G)

                $no = trim((string) ($row[0] ?? ''));
                $documentNo = trim((string) ($row[1] ?? ''));
                $vendor = trim((string) ($row[2] ?? ''));
                $title = trim((string) ($row[3] ?? ''));
                $content = trim((string) ($row[4] ?? ''));
                $rack = trim((string) ($row[5] ?? ''));
                $notes = trim((string) ($row[6] ?? ''));

                // Lewati baris yang benar-benar kosong (tidak ada Document No dan tidak ada Title).
                if ($documentNo === '' && $title === '') {
                    continue;
                }

                $activeRowNumbers[] = $sheetRowNumber;

                $values = [
                    'no' => $no !== '' ? $no : (string) ($index + 1),
                    'document_no' => $documentNo !== '' ? $documentNo : '-',
                    'vendor' => $vendor !== '' ? $vendor : null,
                    'title' => $title !== '' ? $title : null,
                    'content' => $content !== '' ? $content : null,
                    'rack' => $rack !== '' ? $rack : null,
                    'notes' => $notes !== '' ? $notes : null,
                ];

                $document = Document::where('sheet_row_number', $sheetRowNumber)->first();

                if (!$document) {
                    Document::create([
                        'sheet_row_number' => $sheetRowNumber,
                        ...$values,
                    ]);
                    $inserted++;
                    continue;
                }

                $changes = [];
                foreach ($values as $field => $newValue) {
                    $currentValue = $document->{$field};
                    if ((string) ($currentValue ?? '') !== (string) ($newValue ?? '')) {
                        $changes[$field] = $newValue;
                    }
                }

                if ($changes === []) {
                    $unchanged++;
                    continue;
                }

                $document->fill($changes);
                $document->save();
                $updated++;
            }

            // Hapus baris dokumen di MySQL jika baris tersebut sudah dihapus di Google Sheets
            if ($activeRowNumbers !== []) {
                $deleted = Document::whereNotNull('sheet_row_number')
                    ->whereNotIn('sheet_row_number', $activeRowNumbers)
                    ->delete();
            }
        });

        return [
            'total_rows' => count($activeRowNumbers),
            'inserted' => $inserted,
            'updated' => $updated,
            'unchanged' => $unchanged,
            'deleted' => $deleted,
        ];
    }

    /**
     * Format a Document model into the 7-column A:G row layout for the 'library' tab.
     */
    private function formatRowValues(Document $document, string $no): array
    {
        return [
            $no,
            (string) ($document->document_no ?? ''),
            (string) ($document->vendor ?? ''),
            (string) ($document->title ?? ''),
            (string) ($document->content ?? ''),
            (string) ($document->rack ?? ''),
            (string) ($document->notes ?? ''),
        ];
    }

    /**
     * Locate the 1-based row number in the 'library' tab for a Document.
     */
    private function resolveSheetRowNumber(
        Document $document,
        ?string $originalDocumentNo = null,
        ?string $originalTitle = null
    ): ?int {
        $tabName = $this->getLibraryTabName();
        $this->googleSheets->clearCache();
        $rows = $this->googleSheets->readRange(sprintf("'%s'!A3:G", $tabName));

        $targetDocNo = trim((string) ($originalDocumentNo ?? $document->document_no ?? ''));
        $targetTitle = trim((string) ($originalTitle ?? $document->title ?? ''));

        if ($document->sheet_row_number !== null) {
            $idx = (int) $document->sheet_row_number - 3;
            if (isset($rows[$idx])) {
                $rowDocNo = trim((string) ($rows[$idx][1] ?? ''));
                if ($rowDocNo === $targetDocNo) {
                    return (int) $document->sheet_row_number;
                }
            }
        }

        foreach ($rows as $index => $row) {
            $rowDocNo = trim((string) ($row[1] ?? ''));
            $rowTitle = trim((string) ($row[3] ?? ''));

            if ($targetDocNo !== '' && $rowDocNo === $targetDocNo) {
                if ($targetTitle === '' || $rowTitle === $targetTitle) {
                    return $index + 3;
                }
            }
        }

        // Fallback: match by document_no alone if title also changed
        if ($targetDocNo !== '') {
            foreach ($rows as $index => $row) {
                if (trim((string) ($row[1] ?? '')) === $targetDocNo) {
                    return $index + 3;
                }
            }
        }

        return null;
    }

    /**
     * Append a newly created Document record as a new row in the 'library' Google Sheet tab.
     */
    public function appendDocument(Document $document): void
    {
        $tabName = $this->getLibraryTabName();
        $range = sprintf("'%s'!A3:G", $tabName);

        $no = trim((string) ($document->no ?? ''));
        if ($no === '') {
            $no = (string) Document::count();
        }

        $result = $this->googleSheets->appendRow($range, $this->formatRowValues($document, $no));

        // Save the assigned sheet row number so future sync() calls update this record instead of duplicating it
        $updatedRange = (string) ($result['updated_range'] ?? '');
        if (preg_match('/![A-Z]+(\d+)/', $updatedRange, $matches)) {
            $document->sheet_row_number = (int) $matches[1];
            $document->no = $no;
            $document->save();
        }
    }

    /**
     * Update an existing Document row in the 'library' Google Sheet tab.
     */
    public function updateDocument(
        Document $document,
        ?string $originalDocumentNo = null,
        ?string $originalTitle = null
    ): void {
        $rowNumber = $this->resolveSheetRowNumber($document, $originalDocumentNo, $originalTitle);

        if ($rowNumber === null) {
            $this->appendDocument($document);
            return;
        }

        $tabName = $this->getLibraryTabName();
        $no = trim((string) ($document->no ?? ''));
        if ($no === '') {
            $no = (string) ($rowNumber - 2);
        }

        $range = sprintf("'%s'!A%d:G%d", $tabName, $rowNumber, $rowNumber);
        $this->googleSheets->writeRange($range, [$this->formatRowValues($document, $no)]);

        if ($document->sheet_row_number !== $rowNumber) {
            $document->sheet_row_number = $rowNumber;
            $document->save();
        }
    }

    /**
     * Delete a Document's matching row from the 'library' Google Sheet tab.
     */
    public function deleteDocument(Document $document): void
    {
        $rowNumber = $this->resolveSheetRowNumber($document);
        if ($rowNumber === null) {
            return;
        }

        $tabName = $this->getLibraryTabName();
        $this->googleSheets->deleteRow($tabName, $rowNumber);

        // Shift stored sheet_row_number for subsequent rows in MySQL to stay aligned with the sheet
        Document::whereNotNull('sheet_row_number')
            ->where('sheet_row_number', '>', $rowNumber)
            ->decrement('sheet_row_number');
    }
}
