@extends('layouts.app')

@section('title', 'Library Electrical P611')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/dashboard.css') }}?v=6">
@endpush

@section('content')
<div class="wtl-page">
    <!-- HERO HEADER -->
    <header class="wtl-hero">
        <div class="wtl-hero-bg">
            <img src="{{ asset('images/hero-banner-p611.jpg') }}?v=3" alt="Indocement Workshop P611" class="w-full h-full object-cover object-center">
        </div>
        <div class="wtl-hero-overlay pointer-events-none"></div>

        <div class="wtl-hero-top">
            <div>
                <div class="wtl-eyebrow">ELECTRICAL DEPARTMENT P611</div>
                <h1 class="wtl-hero-title">Library Electrical P611</h1>
                <p class="wtl-hero-sub">Technical Document Archive &amp; Rack Location System &mdash; Workshop P611</p>
            </div>

            <div class="wtl-top-Widgets">
                <div class="wtl-pill-card">
                    <div class="wtl-pill-icon">
                        <i class="far fa-calendar-alt"></i>
                    </div>
                    <div>
                        <div class="wtl-pill-label">Today</div>
                        <div class="wtl-pill-value">{{ now()->format('d M Y • H:i') }}</div>
                    </div>
                </div>

                <div class="wtl-pill-card" style="position:relative;">
                    <div class="wtl-avatar" style="overflow:hidden;">
                        @if (auth()->check() && auth()->user()->avatar_url)
                            <img src="{{ auth()->user()->avatar_url }}" alt="{{ auth()->user()->name }}" style="width:100%;height:100%;object-fit:cover;">
                        @else
                            {{ auth()->check() ? strtoupper(substr(auth()->user()->name, 0, 2)) : 'AD' }}
                        @endif
                    </div>
                    <div>
                        <div class="wtl-pill-value">{{ auth()->check() ? auth()->user()->name : 'Admin' }}</div>
                        <div class="wtl-pill-label" style="text-transform:capitalize;">{{ auth()->check() ? (auth()->user()->role ?? 'Admin') : 'Document Controller' }}</div>
                    </div>
                    @auth
                        <form method="POST" action="{{ route('logout') }}" style="margin:0 0 0 4px;">
                            @csrf
                            <button
                                type="submit"
                                title="Log Out"
                                style="background:#FEE2E2;border:1px solid #FECACA;color:#DC2626;width:25px;height:25px;border-radius:7px;display:inline-flex;align-items:center;justify-content:center;cursor:pointer;"
                            >
                                <i class="fas fa-sign-out-alt" style="font-size:10.5px;"></i>
                            </button>
                        </form>
                    @endauth
                </div>
            </div>
        </div>
    </header>

    <!-- 3 SUMMARY KPI CARDS -->
    <section class="wtl-kpi-grid">
        <div class="wtl-kpi-card wtl-kpi-blue">
            <div class="wtl-kpi-head">
                <span class="wtl-kpi-dot"></span>
                <p class="wtl-kpi-title">Total Documents</p>
            </div>
            <div class="wtl-kpi-body">
                <span class="wtl-kpi-num">{{ number_format($stats['total_documents']) }}</span>
                <span class="wtl-kpi-unit">documents registered</span>
            </div>
        </div>

        <div class="wtl-kpi-card wtl-kpi-green">
            <div class="wtl-kpi-head">
                <span class="wtl-kpi-dot"></span>
                <p class="wtl-kpi-title">Available</p>
            </div>
            <div class="wtl-kpi-body">
                <span class="wtl-kpi-num">{{ number_format($stats['available']) }}</span>
                <span class="wtl-kpi-unit">ready in storage</span>
            </div>
        </div>

        <div class="wtl-kpi-card wtl-kpi-amber">
            <div class="wtl-kpi-head">
                <span class="wtl-kpi-dot"></span>
                <p class="wtl-kpi-title">Racks</p>
            </div>
            <div class="wtl-kpi-body">
                <span class="wtl-kpi-num">{{ $stats['racks'] }}</span>
                <span class="wtl-kpi-unit">active rack locations</span>
            </div>
        </div>
    </section>
    
    @if (session('success') || session('status'))
        <div class="auto-hide-alert" style="margin: 16px 0 0; padding: 12px 16px; border-radius: 12px; border: 1px solid #A7F3D0; background: #ECFDF5; color: #065F46; font-size: 13.5px; font-weight: 600; display: flex; align-items: center; gap: 10px; box-shadow: 0 1px 2px rgba(0,0,0,0.04);">
            <i class="fas fa-check-circle" style="color: #059669; font-size: 16px;"></i>
            <span>{{ session('success') ?? session('status') }}</span>
        </div>
    @endif

    @if (session('warning'))
        <div class="auto-hide-alert" style="margin: 16px 0 0; padding: 12px 16px; border-radius: 12px; border: 1px solid #FDE68A; background: #FFFBEB; color: #92400E; font-size: 13.5px; font-weight: 600; display: flex; align-items: center; gap: 10px; box-shadow: 0 1px 2px rgba(0,0,0,0.04);">
            <i class="fas fa-exclamation-triangle" style="color: #D97706; font-size: 16px;"></i>
            <span>{{ session('warning') }}</span>
        </div>
    @endif
    
    <script>
        setTimeout(() => {
            document.querySelectorAll('.auto-hide-alert').forEach(el => {
                el.style.transition = 'opacity 0.5s ease';
                el.style.opacity = '0';
                setTimeout(() => el.remove(), 500);
            });
        }, 4000);
    </script>

    <!-- DOCUMENT REPOSITORY CARD -->
    <section class="wtl-repo-card">
        <!-- SEARCH & FILTER FORM -->
        <form method="GET" action="{{ route('dashboard') }}" class="wtl-filter-bar">
            <div class="wtl-search-input-wrap">
                <i class="fas fa-search"></i>
                <input
                    type="text"
                    name="search"
                    value="{{ $search }}"
                    placeholder="Search by Document No, Title, Vendor, or Rack (e.g. R-02 / Rak 2)..."
                    class="wtl-input"
                >
            </div>

            <div class="wtl-select-wrap">
                <i class="far fa-building prefix-icon"></i>
                <select name="vendor" class="wtl-select" onchange="this.form.submit()">
                    <option value="">All vendors</option>
                    @foreach($vendors as $v)
                        <option value="{{ $v }}" {{ $vendorFilter === $v ? 'selected' : '' }}>{{ $v }}</option>
                    @endforeach
                </select>
            </div>

            <div class="wtl-select-wrap" id="rack-filter">
                <i class="fas fa-server prefix-icon"></i>
                <select name="rack" id="selectRack" class="wtl-select" onchange="this.form.submit()">
                    <option value="">All racks</option>
                    @foreach($racks as $r)
                        <option value="{{ $r }}" {{ $rackFilter === $r ? 'selected' : '' }}>Rack {{ $r }}</option>
                    @endforeach
                </select>
            </div>

            <button type="submit" class="wtl-search-submit">
                <i class="fas fa-search"></i>
                <span>Search</span>
            </button>
        </form>

        <!-- META ROW -->
        <div class="wtl-meta-row">
            <div>
                <i class="fas fa-sliders-h" style="margin-right:6px;color:#94A3B8;"></i>
                Showing
                <strong>{{ $documents->firstItem() ?? 0 }}–{{ $documents->lastItem() ?? 0 }}</strong>
                of <strong>{{ number_format($documents->total()) }}</strong> documents
                @if($rackFilter !== '')
                    in <span class="wtl-rack-pill" style="padding:2px 8px;font-size:11px;">{{ $rackFilter }}</span>
                @endif
                @if($search !== '' || $vendorFilter !== '' || $rackFilter !== '')
                    &bull; <a href="{{ route('dashboard') }}" style="color:#2563EB;text-decoration:none;font-weight:700;">Reset Filter</a>
                @endif
            </div>
            <div>
                @if($lastSyncedAt)
                    Last synced: {{ \Illuminate\Support\Carbon::parse($lastSyncedAt)->format('d M Y, H:i') }}
                @else
                    Connected to Google Sheets
                @endif
            </div>
        </div>

        <!-- TABLE -->
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead class="bg-[#103766] text-white text-[11px] uppercase tracking-wider">
                    <tr>
                        <th class="py-3 px-4 font-semibold w-[4%] text-center whitespace-nowrap">No</th>
                        <th class="py-3 px-4 font-semibold w-[11%] text-left whitespace-nowrap">Document Number</th>
                        <th class="py-3 px-4 font-semibold w-[27%] text-left">Document Title</th>
                        <th class="py-3 px-4 font-semibold w-[22%] text-left">Vendor</th>
                        <th class="py-3 px-4 font-semibold w-[9%] text-center whitespace-nowrap">Content</th>
                        <th class="py-3 px-4 font-semibold w-[10%] text-center whitespace-nowrap">Rack Location</th>
                        <th class="py-3 px-4 font-semibold w-[8%] text-center whitespace-nowrap">Notes</th>
                        <th class="py-3 px-4 font-semibold w-[9%] text-center whitespace-nowrap">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs text-slate-700">
                    @forelse($documents as $doc)
                        <tr class="hover:bg-slate-50/80 transition">
                            <td class="py-3.5 px-4 w-[4%] align-middle text-center font-semibold text-slate-400 whitespace-nowrap">
                                {{ str_pad(($documents->firstItem() ?? 1) + $loop->index, 2, '0', STR_PAD_LEFT) }}
                            </td>
                            <td class="py-3.5 px-4 w-[11%] align-middle text-left font-bold text-[#0F294A] whitespace-nowrap">
                                {{ $doc->document_no }}
                            </td>
                            <td class="py-3.5 px-4 w-[27%] align-middle text-left font-medium text-slate-800 leading-relaxed">
                                {{ $doc->title ?: '-' }}
                            </td>
                            <td class="py-3.5 px-4 w-[22%] align-middle text-left">
                                @if($doc->vendor)
                                    <div class="flex items-center gap-2.5">
                                        <span class="w-7 h-7 rounded-full bg-blue-50 text-blue-700 border border-blue-200/70 text-[10px] font-extrabold flex items-center justify-center shrink-0">
                                            {{ $doc->vendor_code }}
                                        </span>
                                        <span class="font-medium text-slate-700 leading-snug">{{ $doc->vendor }}</span>
                                    </div>
                                @else
                                    <span class="text-slate-400">-</span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 w-[9%] align-middle text-center text-slate-600">
                                {{ $doc->content ?: '-' }}
                            </td>
                            <td class="py-3.5 px-4 w-[10%] align-middle text-center whitespace-nowrap">
                                <div class="flex items-center justify-center">
                                    @if($doc->rack)
                                        <a
                                            href="{{ route('dashboard', array_filter(['search' => $search, 'vendor' => $vendorFilter, 'rack' => $doc->rack])) }}"
                                            class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200 hover:bg-emerald-100 transition"
                                            title="Filter hanya dokumen di {{ $doc->rack }}"
                                        >
                                            {{ $doc->rack }}
                                        </a>
                                    @else
                                        <span class="text-slate-400">-</span>
                                    @endif
                                </div>
                            </td>
                            <td class="py-3.5 px-4 w-[8%] align-middle text-center text-slate-500">
                                {{ $doc->notes ?: '-' }}
                            </td>
                            <td class="py-3.5 px-4 w-[9%] align-middle text-center whitespace-nowrap">
                                <div class="inline-flex items-center justify-center gap-2">
                                    <button
                                        type="button"
                                        title="View Document Details"
                                        data-doc-no="{{ $doc->document_no }}"
                                        data-vendor="{{ $doc->vendor ?? '-' }}"
                                        data-title="{{ $doc->title ?? '-' }}"
                                        data-content="{{ $doc->content ?: '-' }}"
                                        data-rack="{{ $doc->rack ?? '-' }}"
                                        data-notes="{{ $doc->notes ?? '-' }}"
                                        data-file-name="{{ $doc->file_path ? ($doc->original_filename ?: basename($doc->file_path)) : '' }}"
                                        data-view-url="{{ $doc->file_path ? route('documents.view', $doc->id) : '' }}"
                                        data-download-url="{{ $doc->file_path ? route('documents.download', $doc->id) : '' }}"
                                        data-edit-url="{{ route('documents.edit', $doc->id) }}"
                                        data-pdf-upload-url="{{ route('documents.pdf.upload', $doc->id) }}"
                                        data-pdf-delete-url="{{ route('documents.pdf.delete', $doc->id) }}"
                                        onclick="openDocModalFromButton(this)"
                                        class="w-7 h-7 rounded-lg border border-blue-200/70 bg-blue-50 text-blue-600 hover:bg-blue-100 inline-flex items-center justify-center transition"
                                    >
                                        <i class="far fa-eye text-[11px]"></i>
                                    </button>
                                    @if($doc->file_path)
                                        <a
                                            href="{{ route('documents.download', $doc->id) }}"
                                            title="Download File"
                                            class="w-7 h-7 rounded-lg border border-slate-200 bg-white text-slate-600 hover:bg-slate-50 inline-flex items-center justify-center transition"
                                        >
                                            <i class="fas fa-download text-[11px]"></i>
                                        </a>
                                    @else
                                        <button
                                            type="button"
                                            title="No file attached"
                                            disabled
                                            class="w-7 h-7 rounded-lg border border-slate-200 bg-white text-slate-400 opacity-45 cursor-not-allowed inline-flex items-center justify-center"
                                        >
                                            <i class="fas fa-download text-[11px]"></i>
                                        </button>
                                    @endif
                                    @if (auth()->check() && strtolower((string) auth()->user()->role) === 'admin')
                                        <button
                                            type="button"
                                            title="More options"
                                            data-edit-url="{{ route('documents.edit', $doc->id) }}"
                                            data-delete-url="{{ route('documents.destroy', $doc->id) }}"
                                            data-doc-no="{{ $doc->document_no }}"
                                            data-doc-title="{{ $doc->title ?? '-' }}"
                                            onclick="openFloatingActionMenu(event, this)"
                                            class="w-7 h-7 rounded-lg border border-slate-200 bg-white text-slate-600 hover:bg-slate-50 inline-flex items-center justify-center transition"
                                        >
                                            <i class="fas fa-ellipsis-h text-[11px]"></i>
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="py-12 px-6 text-center text-slate-500">
                                <i class="far fa-folder-open text-2xl text-slate-300 mb-2 block"></i>
                                <div class="font-semibold text-slate-700">No matching documents found.</div>
                                <div class="text-xs text-slate-400 mt-1">Try adjusting your search keywords or rack location filter.</div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- PAGINATION FOOTER -->
        <div class="wtl-footer">
            <div class="wtl-page-info">
                Showing
                <strong>{{ $documents->firstItem() ?? 0 }}–{{ $documents->lastItem() ?? 0 }}</strong>
                of <strong>{{ number_format($documents->total()) }}</strong> documents
            </div>

            @if($documents->hasPages())
                <div class="wtl-pagination">
                    @if($documents->onFirstPage())
                        <span class="wtl-page-btn" style="color:#94A3B8;cursor:not-allowed;">
                            <i class="fas fa-chevron-left" style="font-size:10px;"></i>
                            <span>Previous</span>
                        </span>
                    @else
                        <a href="{{ $documents->previousPageUrl() }}" class="wtl-page-btn">
                            <i class="fas fa-chevron-left" style="font-size:10px;"></i>
                            <span>Previous</span>
                        </a>
                    @endif

                    @foreach($documents->getUrlRange(max(1, $documents->currentPage() - 2), min($documents->lastPage(), $documents->currentPage() + 2)) as $page => $url)
                        <a
                            href="{{ $url }}"
                            class="wtl-page-btn {{ $page === $documents->currentPage() ? 'is-active' : '' }}"
                        >
                            {{ $page }}
                        </a>
                    @endforeach

                    @if($documents->hasMorePages())
                        <a href="{{ $documents->nextPageUrl() }}" class="wtl-page-btn">
                            <span>Next</span>
                            <i class="fas fa-chevron-right" style="font-size:10px;"></i>
                        </a>
                    @else
                        <span class="wtl-page-btn" style="color:#94A3B8;cursor:not-allowed;">
                            <span>Next</span>
                            <i class="fas fa-chevron-right" style="font-size:10px;"></i>
                        </span>
                    @endif
                </div>
            @endif
        </div>
    </section>
</div>

<!-- DOCUMENT PREVIEW MODAL -->
<div id="docDetailModal" style="display:none;position:fixed;inset:0;background:rgba(15,23,42,0.55);backdrop-filter:blur(4px);z-index:60;align-items:center;justify-content:center;padding:16px;">
    <div style="background:#FFFFFF;border-radius:18px;max-width:500px;width:100%;overflow:hidden;box-shadow:0 20px 50px rgba(15,23,42,0.25);border:1px solid #E2E8F0;">
        <div style="padding:18px 22px;background:#133B6E;color:#FFFFFF;display:flex;align-items:center;justify-content:space-between;">
            <div style="display:flex;align-items:center;gap:10px;">
                <i class="fas fa-book-open"></i>
                <strong style="font-size:15px;" id="modalDocNo">ASB-001-2023</strong>
            </div>
            <button type="button" onclick="closeDocModal()" style="background:rgba(255,255,255,0.15);border:0;color:#FFFFFF;width:30px;height:30px;border-radius:8px;cursor:pointer;">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div style="padding:22px;display:flex;flex-direction:column;gap:14px;font-size:13.5px;">
            <div>
                <div style="font-size:11px;font-weight:700;color:#64748B;text-transform:uppercase;">Document Title</div>
                <div style="font-size:16px;font-weight:800;color:#0F294A;margin-top:2px;" id="modalDocTitle"></div>
            </div>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
                <div style="background:#F8FAFC;padding:12px;border-radius:12px;border:1px solid #E2E8F0;">
                    <div style="font-size:11px;font-weight:700;color:#64748B;text-transform:uppercase;">Vendor</div>
                    <div style="font-weight:800;color:#1E293B;margin-top:3px;" id="modalDocVendor"></div>
                </div>
                <div style="background:#ECFDF5;padding:12px;border-radius:12px;border:1px solid #A7F3D0;">
                    <div style="font-size:11px;font-weight:700;color:#047857;text-transform:uppercase;">Rack Storage Location</div>
                    <div style="font-weight:800;color:#065F46;font-size:15px;margin-top:3px;" id="modalDocRack"></div>
                </div>
            </div>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
                <div style="background:#F8FAFC;padding:12px;border-radius:12px;border:1px solid #E2E8F0;">
                    <div style="font-size:11px;font-weight:700;color:#64748B;text-transform:uppercase;">Content</div>
                    <div style="font-weight:700;color:#1E293B;margin-top:3px;" id="modalDocContent"></div>
                </div>
                <div style="background:#F8FAFC;padding:12px;border-radius:12px;border:1px solid #E2E8F0;">
                    <div style="font-size:11px;font-weight:700;color:#64748B;text-transform:uppercase;">Area / Notes</div>
                    <div style="font-weight:700;color:#1E293B;margin-top:3px;" id="modalDocNotes"></div>
                </div>
            </div>

            <!-- Document File / Attachment (PDF) -->
            <div style="background:#F8FAFC;padding:12px 14px;border-radius:12px;border:1px solid #E2E8F0;">
                <div style="font-size:11px;font-weight:700;color:#64748B;text-transform:uppercase;margin-bottom:8px;">Document File (PDF)</div>

                @if (auth()->check() && strtolower((string) auth()->user()->role) === 'admin')
                    <form id="modalPdfUploadForm" method="POST" action="" enctype="multipart/form-data" style="display:none;">
                        @csrf
                        <input
                            type="file"
                            id="modalPdfInput"
                            name="file"
                            accept="application/pdf,.pdf"
                            onchange="if (this.files.length) document.getElementById('modalPdfUploadForm').submit();"
                        >
                    </form>
                @endif

                <div id="modalFileAttached" style="display:none;flex-direction:column;gap:10px;">
                    <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;">
                        <div style="display:flex;align-items:center;gap:8px;min-width:0;">
                            <span style="width:28px;height:28px;border-radius:8px;background:#EFF6FF;color:#1D68C4;display:inline-flex;align-items:center;justify-content:center;flex-shrink:0;">
                                <i class="far fa-file-pdf" style="font-size:13px;"></i>
                            </span>
                            <span id="modalFileName" style="font-weight:700;color:#0F294A;font-size:12.5px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"></span>
                        </div>
                        <span style="padding:3px 8px;border-radius:999px;background:#ECFDF5;color:#047857;border:1px solid #A7F3D0;font-size:11px;font-weight:700;flex-shrink:0;">Attached</span>
                    </div>

                    @if (auth()->check() && strtolower((string) auth()->user()->role) === 'admin')
                        <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;">
                            <button
                                type="button"
                                onclick="document.getElementById('modalPdfInput').click();"
                                style="padding:8px 12px;border-radius:9px;border:1px solid #BFDBFE;background:#FFFFFF;color:#1D4ED8;font-weight:700;font-size:12px;cursor:pointer;"
                            >
                                Replace PDF
                            </button>

                            <button
                                type="button"
                                onclick="openDeletePdfModal()"
                                style="width:100%;padding:8px 12px;border-radius:9px;border:1px solid #FECACA;background:#FFFFFF;color:#DC2626;font-weight:700;font-size:12px;cursor:pointer;"
                            >
                                Delete PDF
                            </button>
                        </div>
                    @endif
                </div>

                <div id="modalFileEmpty" style="display:flex;align-items:center;justify-content:space-between;gap:10px;">
                    <span style="color:#64748B;font-size:12.5px;">No PDF file attached</span>
                    @if (auth()->check() && strtolower((string) auth()->user()->role) === 'admin')
                        <button
                            type="button"
                            onclick="document.getElementById('modalPdfInput').click();"
                            style="padding:7px 14px;border-radius:9px;border:1px solid #BFDBFE;background:#FFFFFF;color:#1D4ED8;font-weight:700;font-size:12px;cursor:pointer;white-space:nowrap;"
                        >
                            <i class="fas fa-plus" style="margin-right:4px;"></i>Add PDF
                        </button>
                    @endif
                </div>
            </div>
        </div>
        <div style="padding:14px 22px;background:#F8FAFC;border-top:1px solid #E2E8F0;display:flex;align-items:center;justify-content:flex-end;gap:8px;flex-wrap:wrap;">
            <a id="modalViewPdfBtn" href="#" target="_blank" rel="noopener" style="display:none;align-items:center;gap:6px;padding:9px 15px;border-radius:10px;background:#2563EB;color:#FFFFFF;font-weight:700;font-size:12.5px;text-decoration:none;">
                <i class="fas fa-external-link-alt" style="font-size:11px;"></i>
                <span>Open / View PDF</span>
            </a>
            <a id="modalDownloadBtn" href="#" style="display:none;align-items:center;gap:6px;padding:9px 14px;border-radius:10px;border:1px solid #CBD5E1;background:#FFFFFF;color:#334155;font-weight:700;font-size:12.5px;text-decoration:none;">
                <i class="fas fa-download" style="font-size:11px;"></i>
                <span>Download File</span>
            </a>
            <button type="button" onclick="closeDocModal()" style="padding:9px 18px;border-radius:10px;border:0;background:#133B6E;color:#FFFFFF;font-weight:700;font-size:12.5px;cursor:pointer;">
                Close
            </button>
        </div>
    </div>
</div>

@if (auth()->check() && strtolower((string) auth()->user()->role) === 'admin')
<!-- SHARED FLOATING ACTION DROPDOWN -->
<div
    id="floatingActionMenu"
    class="hidden fixed bg-white rounded-xl shadow-lg border border-slate-200 w-44 py-1.5"
    style="z-index: 9999;"
>
    <a
        id="floatingEditLink"
        href="#"
        class="flex items-center gap-2.5 px-3.5 py-2 text-xs font-medium text-slate-700 hover:bg-slate-50"
    >
        <i class="fas fa-pen text-slate-400 w-3.5"></i>
        <span>Edit Document</span>
    </a>
    <div class="border-t border-slate-100 my-1"></div>
    <button
        id="floatingDeleteBtn"
        type="button"
        class="w-full text-left flex items-center gap-2.5 px-3.5 py-2 text-xs font-medium text-red-600 hover:bg-red-50"
    >
        <i class="fas fa-trash-alt w-3.5"></i>
        <span>Delete Document</span>
    </button>
</div>

<!-- DELETE CONFIRMATION MODAL -->
<div id="deleteDocModal" class="hidden fixed inset-0 bg-slate-900/50 backdrop-blur-sm z-50 flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-md w-full overflow-hidden shadow-2xl border border-slate-200">
        <div class="p-6">
            <div class="flex items-start gap-4">
                <div class="w-11 h-11 rounded-full bg-red-100 text-red-600 flex items-center justify-center shrink-0">
                    <i class="fas fa-exclamation-triangle text-lg"></i>
                </div>
                <div>
                    <h3 class="text-base font-bold text-slate-900">Delete Document?</h3>
                    <p class="mt-1.5 text-xs text-slate-600 leading-relaxed">
                        You are about to permanently delete
                        <strong id="deleteModalDocNo" class="text-slate-900"></strong>
                        (<span id="deleteModalDocTitle" class="text-slate-800"></span>).
                    </p>
                    <p class="mt-2 text-xs text-red-600 font-medium">
                        Warning: Deleting this record will also remove its row from Google Sheets.
                    </p>
                </div>
            </div>
        </div>
        <div class="px-6 py-3.5 bg-slate-50 border-t border-slate-200 flex items-center justify-end gap-2.5">
            <button
                type="button"
                onclick="closeDeleteModal()"
                class="px-4 py-2 rounded-lg border border-slate-300 bg-white text-xs font-semibold text-slate-700 hover:bg-slate-50"
            >
                Cancel
            </button>
            <form id="deleteDocForm" method="POST" action="">
                @csrf
                @method('DELETE')
                <button
                    type="submit"
                    class="px-4 py-2 rounded-lg bg-red-600 hover:bg-red-700 text-white text-xs font-semibold shadow-sm"
                >
                    Delete Document
                </button>
            </form>
        </div>
    </div>
</div>

<!-- DELETE PDF CONFIRMATION MODAL -->
<div id="deletePdfModal" class="hidden fixed inset-0 bg-slate-900/50 backdrop-blur-sm z-[60] flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-md w-full overflow-hidden shadow-2xl border border-slate-200">
        <div class="p-6">
            <div class="flex items-start gap-4">
                <div class="w-11 h-11 rounded-full bg-red-100 text-red-600 flex items-center justify-center shrink-0">
                    <i class="fas fa-file-pdf text-lg"></i>
                </div>
                <div>
                    <h3 class="text-base font-bold text-slate-900">Delete PDF?</h3>
                    <p class="mt-1.5 text-xs text-slate-600 leading-relaxed">
                        Are you sure you want to remove the attached PDF file from this document?
                    </p>
                    <p id="deletePdfModalFileName" class="mt-2 text-xs font-semibold text-slate-800 break-all"></p>
                </div>
            </div>
        </div>
        <div class="px-6 py-3.5 bg-slate-50 border-t border-slate-200 flex items-center justify-end gap-2.5">
            <button
                type="button"
                onclick="closeDeletePdfModal()"
                class="px-4 py-2 rounded-lg border border-slate-300 bg-white text-xs font-semibold text-slate-700 hover:bg-slate-50"
            >
                Cancel
            </button>
            <form id="modalPdfDeleteForm" method="POST" action="" class="m-0">
                @csrf
                @method('DELETE')
                <button
                    type="submit"
                    class="px-4 py-2 rounded-lg bg-red-600 hover:bg-red-700 text-white text-xs font-semibold shadow-sm"
                >
                    Delete PDF
                </button>
            </form>
        </div>
    </div>
</div>
@endif

<script>
    function openDocModalFromButton(btn) {
        const d = btn.dataset;
        document.getElementById('modalDocNo').textContent = d.docNo || '-';
        document.getElementById('modalDocTitle').textContent = d.title || '-';
        document.getElementById('modalDocVendor').textContent = d.vendor || '-';
        document.getElementById('modalDocContent').textContent = d.content || '-';
        document.getElementById('modalDocRack').textContent = 'Rack ' + (d.rack || '-');
        document.getElementById('modalDocNotes').textContent = d.notes || '-';

        const attachedBox = document.getElementById('modalFileAttached');
        const emptyBox = document.getElementById('modalFileEmpty');
        const viewBtn = document.getElementById('modalViewPdfBtn');
        const downloadBtn = document.getElementById('modalDownloadBtn');
        const uploadForm = document.getElementById('modalPdfUploadForm');
        const deleteForm = document.getElementById('modalPdfDeleteForm');
        const pdfInput = document.getElementById('modalPdfInput');

        if (uploadForm) {
            uploadForm.action = d.pdfUploadUrl || '';
        }
        if (deleteForm) {
            deleteForm.action = d.pdfDeleteUrl || '';
        }
        if (pdfInput) {
            pdfInput.value = '';
        }

        if (d.fileName && d.viewUrl) {
            document.getElementById('modalFileName').textContent = d.fileName;
            attachedBox.style.display = 'flex';
            emptyBox.style.display = 'none';
            viewBtn.href = d.viewUrl;
            viewBtn.style.display = 'inline-flex';
            downloadBtn.href = d.downloadUrl;
            downloadBtn.style.display = 'inline-flex';
        } else {
            attachedBox.style.display = 'none';
            emptyBox.style.display = 'flex';
            viewBtn.style.display = 'none';
            downloadBtn.style.display = 'none';
        }

        document.getElementById('docDetailModal').style.display = 'flex';
    }

    function closeDocModal() {
        document.getElementById('docDetailModal').style.display = 'none';
    }

    let activeActionTrigger = null;

    function closeFloatingActionMenu() {
        const menu = document.getElementById('floatingActionMenu');
        if (menu) {
            menu.classList.add('hidden');
        }
        activeActionTrigger = null;
    }

    function openFloatingActionMenu(event, buttonEl) {
        event.stopPropagation();
        const menu = document.getElementById('floatingActionMenu');
        if (!menu) return;
        const isOpenForSame = !menu.classList.contains('hidden') && activeActionTrigger === buttonEl;

        if (isOpenForSame) {
            closeFloatingActionMenu();
            return;
        }

        const editUrl = buttonEl.dataset.editUrl || '#';
        const deleteUrl = buttonEl.dataset.deleteUrl || '';
        const docNo = buttonEl.dataset.docNo || '-';
        const title = buttonEl.dataset.docTitle || '-';

        document.getElementById('floatingEditLink').href = editUrl;
        document.getElementById('floatingDeleteBtn').onclick = function () {
            openDeleteModal(deleteUrl, docNo, title);
        };

        menu.classList.remove('hidden');
        const rect = buttonEl.getBoundingClientRect();
        const menuWidth = menu.offsetWidth || 176;
        const menuHeight = menu.offsetHeight || 88;

        const left = Math.max(8, rect.right - menuWidth);
        const top = (window.innerHeight - rect.bottom < 120)
            ? Math.max(8, rect.top - menuHeight - 6)
            : rect.bottom + 6;

        menu.style.left = left + 'px';
        menu.style.top = top + 'px';
        activeActionTrigger = buttonEl;
    }

    function openDeleteModal(actionUrl, docNo, title) {
        closeFloatingActionMenu();
        document.getElementById('deleteDocForm').action = actionUrl;
        document.getElementById('deleteModalDocNo').textContent = docNo;
        document.getElementById('deleteModalDocTitle').textContent = title;
        document.getElementById('deleteDocModal').classList.remove('hidden');
    }

    function closeDeleteModal() {
        document.getElementById('deleteDocModal').classList.add('hidden');
    }

    function openDeletePdfModal() {
        const modal = document.getElementById('deletePdfModal');
        const fileNameLabel = document.getElementById('deletePdfModalFileName');
        const currentFileName = document.getElementById('modalFileName')?.textContent?.trim() || '';

        if (fileNameLabel) {
            fileNameLabel.textContent = currentFileName ? 'File: ' + currentFileName : '';
        }
        if (modal) {
            modal.classList.remove('hidden');
        }
    }

    function closeDeletePdfModal() {
        const modal = document.getElementById('deletePdfModal');
        if (modal) {
            modal.classList.add('hidden');
        }
    }

    document.addEventListener('click', function () {
        closeFloatingActionMenu();
    });

    window.addEventListener('scroll', closeFloatingActionMenu, true);

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
            closeFloatingActionMenu();
            closeDeleteModal();
            closeDeletePdfModal();
            closeDocModal();
        }
    });
</script>
@endsection
