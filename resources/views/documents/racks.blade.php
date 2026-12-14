@extends('layouts.app')

@section('title', 'Browse by Rack')

@section('content')
<div class="flex-1 min-w-0">
    <!-- Hero Header -->
    <div class="relative overflow-hidden bg-[#F4F7FB]">
        <div
            class="absolute top-0 right-0 w-full md:w-[58%] lg:w-[55%] h-full pointer-events-none overflow-hidden"
            style="-webkit-mask-image: linear-gradient(to right, transparent 0%, rgba(0, 0, 0, 0.45) 28%, black 58%, black 100%); mask-image: linear-gradient(to right, transparent 0%, rgba(0, 0, 0, 0.45) 28%, black 58%, black 100%);"
        >
            <img
                src="{{ asset('images/hero-banner-p611.jpg') }}?v=3"
                alt="Indocement Workshop P611"
                class="w-full h-full object-cover object-center opacity-85 block"
            >
        </div>
        <div
            class="absolute inset-0 pointer-events-none z-[1]"
            style="background: linear-gradient(to top, #f4f7fb 0%, rgba(244, 247, 251, 0.35) 22%, transparent 48%);"
        ></div>

        <div class="relative z-10 max-w-7xl mx-auto px-6 py-8 flex flex-col lg:flex-row justify-between items-start lg:items-center gap-4">
            <div>
                <div class="flex items-center space-x-2 mb-2">
                    <div class="w-8 h-0.5 bg-blue-600"></div>
                    <span class="text-xs font-semibold tracking-wider text-blue-600 uppercase">PHYSICAL DOCUMENT INDEX</span>
                </div>
                <h1 class="text-2xl sm:text-3xl font-extrabold text-[#0D2E57] tracking-tight">Browse Documents by Rack</h1>
                <p class="mt-1 text-sm text-slate-600">Find technical documents based on their physical storage locations.</p>
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                <div class="flex items-center gap-2.5 bg-white/90 backdrop-blur-sm rounded-xl border border-slate-200/80 shadow-sm px-3.5 py-2">
                    <div class="w-7 h-7 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center text-xs">
                        <i class="far fa-calendar-alt"></i>
                    </div>
                    <div class="leading-tight">
                        <div class="text-[10px] font-semibold text-slate-400">Today</div>
                        <div class="text-xs font-bold text-slate-800">{{ now()->format('d M Y • H:i') }}</div>
                    </div>
                </div>

                <div class="flex items-center gap-2.5 bg-white/90 backdrop-blur-sm rounded-xl border border-slate-200/80 shadow-sm px-3.5 py-2">
                    <div class="w-7 h-7 rounded-full bg-[#113D73] text-white text-[11px] font-extrabold flex items-center justify-center overflow-hidden shrink-0">
                        @if (auth()->check() && auth()->user()->avatar_url)
                            <img src="{{ auth()->user()->avatar_url }}" alt="{{ auth()->user()->name }}" class="w-full h-full object-cover">
                        @else
                            {{ auth()->check() ? strtoupper(substr(auth()->user()->name, 0, 2)) : 'AD' }}
                        @endif
                    </div>
                    <div class="leading-tight">
                        <div class="text-xs font-bold text-slate-800">{{ auth()->check() ? auth()->user()->name : 'Admin' }}</div>
                        <div class="text-[10px] font-semibold text-slate-400 capitalize">{{ auth()->check() ? (auth()->user()->role ?? 'Document Controller') : 'Document Controller' }}</div>
                    </div>
                    @auth
                        <form method="POST" action="{{ route('logout') }}" class="ml-1">
                            @csrf
                            <button
                                type="submit"
                                title="Log Out"
                                class="w-6 h-6 rounded-md bg-red-50 border border-red-200 text-red-600 hover:bg-red-100 inline-flex items-center justify-center text-[10px]"
                            >
                                <i class="fas fa-sign-out-alt"></i>
                            </button>
                        </form>
                    @endauth
                </div>
            </div>
        </div>
    </div>

    <div class="max-w-7xl mx-auto px-6 py-6 space-y-6">
        <!-- Section 1: Workshop Rack Directory Card -->
        <section class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-6 mb-6">
            <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4">
                <div>
                    <div class="flex items-center gap-2 text-xs font-bold text-blue-600 uppercase tracking-wider">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 text-blue-600 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 9.5L12 4l9 5.5V20a1 1 0 01-1 1h-3v-7H7v7H4a1 1 0 01-1-1V9.5z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M10 17h4" />
                        </svg>
                        <span>PHYSICAL STORAGE OVERVIEW</span>
                    </div>
                    <h2 class="text-lg font-bold text-slate-900 mt-1">Workshop Rack Directory</h2>
                    <p class="text-xs text-slate-500 mt-0.5">Select a rack to view its stored technical documents.</p>
                </div>

                <div class="flex items-center gap-4 text-xs font-semibold text-slate-600">
                    <span class="inline-flex items-center gap-1.5">
                        <span class="w-2.5 h-2.5 rounded-full bg-emerald-500 inline-block"></span>
                        Available
                    </span>
                    <span class="inline-flex items-center gap-1.5">
                        <span class="w-2.5 h-2.5 rounded-full bg-amber-500 inline-block"></span>
                        Needs attention
                    </span>
                </div>
            </div>

            @php
                $racksPerPage = 8;
                $totalRacksCount = count($rackStats);
                $totalRackPages = max(1, (int) ceil($totalRacksCount / $racksPerPage));
                $selectedRackIndex = 0;
                foreach ($rackStats as $idx => $rackItem) {
                    if (($rackItem['code'] ?? '') === $selectedRack) {
                        $selectedRackIndex = $idx;
                        break;
                    }
                }
                $initialRackPage = intdiv($selectedRackIndex, $racksPerPage) + 1;

                $rackPageSummaries = [];
                for ($p = 1; $p <= $totalRackPages; $p++) {
                    $slice = array_slice($rackStats, ($p - 1) * $racksPerPage, $racksPerPage);
                    $firstCode = $slice[0]['code'] ?? '';
                    $lastCode = $slice[count($slice) - 1]['code'] ?? $firstCode;
                    $rackPageSummaries[$p] = $firstCode !== ''
                        ? sprintf('Showing %s – %s of %d racks', $firstCode, $lastCode, $totalRacksCount)
                        : sprintf('Showing 0 of %d racks', $totalRacksCount);
                }
            @endphp

            <!-- Dynamic Rack Grid (8 per page: 2 rows x 4 columns) -->
            <div id="rackDirectoryGrid" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mt-4">
                @foreach ($rackStats as $rack)
                    @php
                        $isSelected = $selectedRack === $rack['code'];
                        $totalDocs = $rack['total_documents'];
                        $availDocs = $rack['available_documents'];
                        $needsAttention = $rack['needs_attention'];
                        $rackPage = intdiv($loop->index, $racksPerPage) + 1;
                    @endphp
                    <a
                        href="{{ route('documents.racks', ['rack' => $rack['code']]) }}"
                        data-rack-page="{{ $rackPage }}"
                        class="rack-dir-card {{ $rackPage !== $initialRackPage ? 'hidden' : 'block' }} {{ $isSelected ? "relative overflow-hidden rounded-2xl border-2 border-blue-500 bg-gradient-to-b from-blue-50/70 to-blue-50/30 p-4 before:content-[''] before:absolute before:left-0 before:top-0 before:bottom-0 before:w-1 before:bg-blue-600" : 'relative overflow-hidden rounded-2xl border border-slate-200/90 bg-white hover:border-blue-300 p-4 transition' }}"
                    >
                        <div class="w-12 h-12 border-[8px] border-slate-100/80 rounded-tl-2xl absolute -bottom-3 -right-3 pointer-events-none"></div>

                        <div class="relative z-10 flex items-center justify-between gap-2">
                            <span class="w-9 h-9 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center shrink-0">
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-1-3H5L4 7m16 0v11a2 2 0 01-2 2H6a2 2 0 01-2-2V7m16 0H4m6 4h4" />
                                </svg>
                            </span>

                            @if (!($rack['is_active'] ?? true))
                                <span class="bg-amber-50 text-amber-700 border border-amber-200/80 rounded-md px-2 py-0.5 text-[11px] font-medium inline-flex items-center gap-1 whitespace-nowrap shrink-0">
                                    <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                                    <span>Maintenance</span>
                                </span>
                            @elseif ($needsAttention)
                                <span class="bg-amber-50 text-amber-700 border border-amber-200/70 rounded-md px-2 py-0.5 text-[11px] font-medium inline-flex items-center gap-1 whitespace-nowrap shrink-0">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="w-3 h-3 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m0 3.75h.008v.008H12v-.008zM10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z" />
                                    </svg>
                                    <span>Needs attention</span>
                                </span>
                            @elseif ($totalDocs > 0)
                                <span class="bg-emerald-50 text-emerald-700 border border-emerald-200/70 rounded-md px-2 py-0.5 text-[11px] font-medium inline-flex items-center gap-1 whitespace-nowrap shrink-0">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="w-3 h-3 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                    <span>Available</span>
                                </span>
                            @else
                                <span class="bg-slate-100 text-slate-500 border border-slate-200/70 rounded-md px-2 py-0.5 text-[11px] font-medium inline-flex items-center gap-1 whitespace-nowrap shrink-0">
                                    <span>Empty</span>
                                </span>
                            @endif
                        </div>

                        <div class="relative z-10 mt-3 flex items-baseline gap-1.5">
                            <span class="text-base font-bold text-slate-900 whitespace-nowrap">{{ $rack['code'] }}</span>
                            <span class="text-[11px] text-slate-400 truncate">Rack Number</span>
                        </div>

                        <div class="relative z-10 border-t border-slate-200/70 my-3"></div>

                        <div class="relative z-10 grid grid-cols-2 divide-x divide-slate-200/80">
                            <div class="pr-2.5">
                                <div class="text-sm font-bold text-slate-800 leading-tight">{{ number_format($totalDocs) }}</div>
                                <div class="text-[11px] text-slate-400 leading-tight whitespace-nowrap mt-0.5">Total Documents</div>
                            </div>
                            <div class="pl-2.5">
                                <div class="text-sm font-bold text-slate-800 leading-tight">{{ number_format($availDocs) }}</div>
                                <div class="text-[11px] text-slate-400 leading-tight whitespace-nowrap mt-0.5">Available</div>
                            </div>
                        </div>
                    </a>
                @endforeach
            </div>

            <!-- Rack Directory Pagination Bar -->
            <div class="mt-4 pt-3.5 border-t border-slate-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div id="rackPageIndicator" class="text-xs text-slate-500 font-medium">
                    {{ $rackPageSummaries[$initialRackPage] ?? '' }}
                </div>

                <div class="flex items-center gap-1.5">
                    <button
                        id="rackPrevBtn"
                        type="button"
                        onclick="setRackPage(currentRackPage - 1)"
                        class="px-3 py-1.5 text-xs font-medium rounded-lg border border-slate-200 text-slate-700 hover:bg-slate-50 disabled:opacity-45 disabled:cursor-not-allowed inline-flex items-center gap-1"
                        {{ $initialRackPage <= 1 ? 'disabled' : '' }}
                    >
                        <span>&lt; Prev</span>
                    </button>

                    @for ($p = 1; $p <= $totalRackPages; $p++)
                        <button
                            type="button"
                            data-rack-page-btn="{{ $p }}"
                            onclick="setRackPage({{ $p }})"
                            class="rack-page-btn px-3 py-1.5 text-xs font-medium rounded-lg border {{ $initialRackPage === $p ? 'bg-blue-600 text-white border-blue-600' : 'border-slate-200 text-slate-700 hover:bg-slate-50' }}"
                        >
                            {{ $p }}
                        </button>
                    @endfor

                    <button
                        id="rackNextBtn"
                        type="button"
                        onclick="setRackPage(currentRackPage + 1)"
                        class="px-3 py-1.5 text-xs font-medium rounded-lg border border-slate-200 text-slate-700 hover:bg-slate-50 disabled:opacity-45 disabled:cursor-not-allowed inline-flex items-center gap-1"
                        {{ $initialRackPage >= $totalRackPages ? 'disabled' : '' }}
                    >
                        <span>Next &gt;</span>
                    </button>
                </div>
            </div>
        </section>

        <!-- Section 2: Selected Rack Document List & Filter Table -->
        <section class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
            <!-- Selected Rack Summary Header -->
            <div class="p-6 border-b border-slate-100 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                <div class="flex items-center gap-4">
                    <div class="w-12 h-12 rounded-xl bg-blue-600 text-white flex items-center justify-center shrink-0 shadow-sm">
                        <i class="fas fa-server text-lg"></i>
                    </div>
                    <div>
                        <span class="text-[11px] font-bold text-blue-600 uppercase tracking-wider">SELECTED RACK</span>
                        <div class="flex items-center gap-2.5">
                            <h2 class="text-xl font-extrabold text-slate-900">{{ $selectedRack }}</h2>
                            @if (!($selectedRackInfo['is_active'] ?? true))
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-amber-50 text-amber-700 border border-amber-200/80">
                                    <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                                    Maintenance
                                </span>
                            @endif
                        </div>
                        <p class="text-xs text-slate-500 mt-0.5">Workshop Storage Rack {{ $selectedRack }} &mdash; Electrical Department Technical Archive</p>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-5">
                    <div class="text-right">
                        <div class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">TOTAL DOCUMENTS</div>
                        <div class="text-lg font-extrabold text-slate-900">{{ number_format($selectedRackInfo['total_documents'] ?? 0) }}</div>
                    </div>
                    <div class="h-8 w-px bg-slate-200 hidden sm:block"></div>
                    <div class="text-right">
                        <div class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">AVAILABLE DOCUMENTS</div>
                        <div class="text-lg font-extrabold text-emerald-600">{{ number_format($selectedRackInfo['available_documents'] ?? 0) }}</div>
                    </div>
                    @if (($selectedRackInfo['needs_attention'] ?? false))
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-amber-50 text-amber-700 border border-amber-200">
                            <span class="w-2 h-2 rounded-full bg-amber-500"></span>
                            Needs attention
                        </span>
                    @elseif (($selectedRackInfo['total_documents'] ?? 0) > 0)
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                            <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                            Available
                        </span>
                    @else
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-slate-100 text-slate-600 border border-slate-200">
                            <span class="w-2 h-2 rounded-full bg-slate-400"></span>
                            Empty
                        </span>
                    @endif
                </div>
            </div>

            <!-- Filter Bar -->
            <div class="px-6 py-4 bg-slate-50/70 border-b border-slate-100">
                <form method="GET" action="{{ route('documents.racks') }}" class="grid grid-cols-1 md:grid-cols-12 gap-3 items-center">
                    <input type="hidden" name="rack" value="{{ $selectedRack }}">

                    <div class="md:col-span-7 relative">
                        <i class="fas fa-search text-slate-400 text-xs absolute left-3.5 top-1/2 -translate-y-1/2"></i>
                        <input
                            type="text"
                            name="search"
                            value="{{ $search }}"
                            placeholder="Search by Document No, Title, or Vendor..."
                            class="w-full pl-9 pr-3 py-2 text-xs rounded-lg border border-slate-300 bg-white focus:border-blue-500 focus:ring-blue-500"
                        >
                    </div>

                    <div class="md:col-span-3">
                        <select
                            name="vendor"
                            onchange="this.form.submit()"
                            class="w-full py-2 px-3 text-xs rounded-lg border border-slate-300 bg-white focus:border-blue-500 focus:ring-blue-500"
                        >
                            <option value="">All vendors</option>
                            @foreach ($vendors as $v)
                                <option value="{{ $v }}" {{ $vendorFilter === $v ? 'selected' : '' }}>{{ $v }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="md:col-span-2">
                        <button
                            type="submit"
                            class="w-full inline-flex items-center justify-center gap-1.5 px-3 py-2 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold shadow-sm"
                        >
                            <i class="fas fa-search text-[11px]"></i>
                            <span>Search</span>
                        </button>
                    </div>
                </form>
            </div>

            <!-- Sub-header bar -->
            <div class="px-6 py-3 bg-white border-b border-slate-100 flex flex-wrap items-center justify-between gap-2 text-xs">
                <div class="font-semibold text-slate-700">
                    Documents stored in <span class="text-blue-600 font-bold">{{ $selectedRack }}</span>
                    @if ($search !== '' || $vendorFilter !== '')
                        <span class="mx-1.5 text-slate-300">&bull;</span>
                        <a href="{{ route('documents.racks', ['rack' => $selectedRack]) }}" class="text-blue-600 hover:underline font-semibold">Reset Filter</a>
                    @endif
                </div>
                <div class="text-slate-500 font-medium">
                    {{ number_format($documents->total()) }} records displayed
                </div>
            </div>

            <!-- Table -->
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
                        @forelse ($documents as $doc)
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
                                    @if ($doc->vendor)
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
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                            {{ $doc->rack }}
                                        </span>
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
                                            onclick="openDocModalFromButton(this)"
                                            class="w-7 h-7 rounded-lg border border-slate-200 bg-white text-blue-600 hover:bg-blue-50 inline-flex items-center justify-center"
                                        >
                                            <i class="far fa-eye text-[11px]"></i>
                                        </button>
                                        @if ($doc->file_path)
                                            <a
                                                href="{{ route('documents.download', $doc->id) }}"
                                                title="Download File"
                                                class="w-7 h-7 rounded-lg border border-slate-200 bg-white text-slate-600 hover:bg-slate-50 inline-flex items-center justify-center"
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
                                                class="w-7 h-7 rounded-lg border border-slate-200 bg-white text-slate-600 hover:bg-slate-50 inline-flex items-center justify-center"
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
                                    <div class="font-semibold text-slate-700">No documents found in {{ $selectedRack }}.</div>
                                    <div class="text-xs text-slate-400 mt-1">Try selecting another rack above or adjusting your search filters.</div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- Pagination Footer -->
            <div class="px-6 py-4 bg-white border-t border-slate-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 text-xs">
                <div class="text-slate-500">
                    Showing
                    <strong class="text-slate-800">{{ $documents->firstItem() ?? 0 }}–{{ $documents->lastItem() ?? 0 }}</strong>
                    of <strong class="text-slate-800">{{ number_format($documents->total()) }}</strong> documents in <strong class="text-slate-800">{{ $selectedRack }}</strong>
                </div>

                @if ($documents->hasPages())
                    <div class="flex items-center gap-1.5 flex-wrap">
                        @if ($documents->onFirstPage())
                            <span class="px-3 py-1.5 rounded-lg border border-slate-200 text-slate-400 cursor-not-allowed inline-flex items-center gap-1">
                                <i class="fas fa-chevron-left text-[10px]"></i>
                                <span>Previous</span>
                            </span>
                        @else
                            <a href="{{ $documents->previousPageUrl() }}" class="px-3 py-1.5 rounded-lg border border-slate-200 bg-white text-slate-700 hover:bg-slate-50 inline-flex items-center gap-1 font-medium">
                                <i class="fas fa-chevron-left text-[10px]"></i>
                                <span>Previous</span>
                            </a>
                        @endif

                        @foreach ($documents->getUrlRange(max(1, $documents->currentPage() - 2), min($documents->lastPage(), $documents->currentPage() + 2)) as $page => $url)
                            <a
                                href="{{ $url }}"
                                class="px-3 py-1.5 rounded-lg border font-semibold {{ $page === $documents->currentPage() ? 'bg-blue-600 border-blue-600 text-white' : 'bg-white border-slate-200 text-slate-700 hover:bg-slate-50' }}"
                            >
                                {{ $page }}
                            </a>
                        @endforeach

                        @if ($documents->hasMorePages())
                            <a href="{{ $documents->nextPageUrl() }}" class="px-3 py-1.5 rounded-lg border border-slate-200 bg-white text-slate-700 hover:bg-slate-50 inline-flex items-center gap-1 font-medium">
                                <span>Next</span>
                                <i class="fas fa-chevron-right text-[10px]"></i>
                            </a>
                        @else
                            <span class="px-3 py-1.5 rounded-lg border border-slate-200 text-slate-400 cursor-not-allowed inline-flex items-center gap-1">
                                <span>Next</span>
                                <i class="fas fa-chevron-right text-[10px]"></i>
                            </span>
                        @endif
                    </div>
                @endif
            </div>
        </section>
    </div>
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

            <!-- Document File / Attachment -->
            <div style="background:#F8FAFC;padding:12px 14px;border-radius:12px;border:1px solid #E2E8F0;">
                <div style="font-size:11px;font-weight:700;color:#64748B;text-transform:uppercase;margin-bottom:6px;">Document File / Attachment</div>
                <div id="modalFileAttached" style="display:none;align-items:center;justify-content:space-between;gap:10px;">
                    <div style="display:flex;align-items:center;gap:8px;min-width:0;">
                        <span style="width:28px;height:28px;border-radius:8px;background:#EFF6FF;color:#1D68C4;display:inline-flex;align-items:center;justify-content:center;flex-shrink:0;">
                            <i class="far fa-file-pdf" style="font-size:13px;"></i>
                        </span>
                        <span id="modalFileName" style="font-weight:700;color:#0F294A;font-size:12.5px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"></span>
                    </div>
                    <span style="padding:3px 8px;border-radius:999px;background:#ECFDF5;color:#047857;border:1px solid #A7F3D0;font-size:11px;font-weight:700;flex-shrink:0;">Attached</span>
                </div>
                <div id="modalFileEmpty" style="display:flex;align-items:center;justify-content:space-between;gap:10px;">
                    <span style="color:#64748B;font-size:12.5px;">No digital file attached yet</span>
                    @if (auth()->check() && strtolower((string) auth()->user()->role) === 'admin')
                        <a id="modalAttachFileLink" href="#" style="color:#2563EB;font-weight:700;font-size:12px;text-decoration:none;white-space:nowrap;">
                            <i class="fas fa-paperclip" style="margin-right:4px;"></i>Upload / Attach File
                        </a>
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
        const attachLink = document.getElementById('modalAttachFileLink');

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
            if (attachLink) {
                attachLink.href = d.editUrl || '#';
            }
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

    document.addEventListener('click', function () {
        closeFloatingActionMenu();
    });

    window.addEventListener('scroll', closeFloatingActionMenu, true);

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
            closeFloatingActionMenu();
            closeDeleteModal();
            closeDocModal();
        }
    });

    const totalRackPages = {{ $totalRackPages }};
    const rackPageSummaries = @json($rackPageSummaries);
    let currentRackPage = {{ $initialRackPage }};

    function setRackPage(page) {
        const targetPage = Math.max(1, Math.min(totalRackPages, page));
        currentRackPage = targetPage;

        document.querySelectorAll('.rack-dir-card').forEach(function (card) {
            const cardPage = parseInt(card.getAttribute('data-rack-page'), 10);
            if (cardPage === targetPage) {
                card.classList.remove('hidden');
                card.classList.add('block');
            } else {
                card.classList.add('hidden');
                card.classList.remove('block');
            }
        });

        const indicator = document.getElementById('rackPageIndicator');
        if (indicator) {
            indicator.textContent = rackPageSummaries[targetPage] || '';
        }

        const prevBtn = document.getElementById('rackPrevBtn');
        const nextBtn = document.getElementById('rackNextBtn');
        if (prevBtn) prevBtn.disabled = targetPage <= 1;
        if (nextBtn) nextBtn.disabled = targetPage >= totalRackPages;

        const activeClasses = ['bg-blue-600', 'text-white', 'border-blue-600'];
        const inactiveClasses = ['border-slate-200', 'text-slate-700', 'hover:bg-slate-50'];

        document.querySelectorAll('.rack-page-btn').forEach(function (btn) {
            const btnPage = parseInt(btn.getAttribute('data-rack-page-btn'), 10);
            const isActive = btnPage === targetPage;
            btn.classList.remove(...activeClasses, ...inactiveClasses);
            btn.classList.add(...(isActive ? activeClasses : inactiveClasses));
        });
    }
</script>
@endsection
