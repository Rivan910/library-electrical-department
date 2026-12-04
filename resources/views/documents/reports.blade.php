@extends('layouts.app')

@section('title', 'Reports & Analytics')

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
                    <span class="text-xs font-semibold tracking-wider text-blue-600 uppercase">BUSINESS INTELLIGENCE</span>
                </div>
                <h1 class="text-2xl sm:text-3xl font-extrabold text-[#0D2E57] tracking-tight">Analytics Overview</h1>
                <p class="mt-1 text-sm text-slate-600">Monitor document inventory, availability, and storage distribution.</p>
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
                        <div class="text-xs font-bold text-slate-800">{{ auth()->check() ? auth()->user()->name : 'admin' }}</div>
                        <div class="text-[10px] font-semibold text-slate-400 capitalize">{{ auth()->check() ? (auth()->user()->role ?? 'Admin') : 'Admin' }}</div>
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
        <!-- Section 1: Unified Reporting Filter Bar & KPI Summary Cards -->
        <section class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-6 mb-6">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center shrink-0">
                        <i class="far fa-chart-bar text-base"></i>
                    </div>
                    <div>
                        <span class="text-xs font-bold text-blue-600 uppercase tracking-wider">UNIFIED REPORTING DASHBOARD</span>
                        <h2 class="text-lg font-bold text-slate-900">Analytics Overview</h2>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2.5">
                    <a
                        href="{{ route('documents.reports.exportPdf', request()->query()) }}"
                        target="_blank"
                        rel="noopener"
                        class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-700 shadow-sm transition"
                    >
                        <i class="far fa-file-pdf text-blue-600"></i>
                        <span>Export Report</span>
                        <span class="bg-blue-50 text-blue-600 text-[10px] font-bold px-1.5 py-0.5 rounded">PDF</span>
                    </a>

                    <a
                        href="{{ route('documents.reports.exportExcel', request()->query()) }}"
                        class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-700 shadow-sm transition"
                    >
                        <i class="far fa-file-excel text-emerald-600"></i>
                        <span>Export Data</span>
                        <span class="bg-emerald-50 text-emerald-600 text-[10px] font-bold px-1.5 py-0.5 rounded">XLSX</span>
                    </a>
                </div>
            </div>

            <!-- Filter Controls Box -->
            <form method="GET" action="{{ route('documents.reports') }}" class="bg-slate-50/70 border border-slate-200/80 rounded-2xl p-4 mt-4">
                <div class="flex flex-wrap lg:flex-nowrap items-end gap-3 w-full">
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 flex-1 min-w-0">
                        <div class="min-w-0">
                            <label class="block text-[11px] font-semibold tracking-wider text-slate-500 uppercase mb-1.5">DATE RANGE</label>
                            <select name="date_range" class="w-full h-10 px-3 bg-white border border-slate-200/90 rounded-xl text-xs font-medium text-slate-700 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/10 truncate">
                                <option value="all" {{ $dateRange === 'all' ? 'selected' : '' }}>All Time</option>
                                <option value="7_days" {{ $dateRange === '7_days' ? 'selected' : '' }}>Last 7 Days</option>
                                <option value="30_days" {{ $dateRange === '30_days' ? 'selected' : '' }}>Last 30 Days</option>
                                <option value="this_month" {{ $dateRange === 'this_month' ? 'selected' : '' }}>This Month</option>
                                <option value="this_year" {{ $dateRange === 'this_year' ? 'selected' : '' }}>This Year</option>
                            </select>
                        </div>

                        <div class="min-w-0">
                            <label class="block text-[11px] font-semibold tracking-wider text-slate-500 uppercase mb-1.5">VENDOR</label>
                            <select name="vendor" class="w-full h-10 px-3 bg-white border border-slate-200/90 rounded-xl text-xs font-medium text-slate-700 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/10 truncate">
                                <option value="">All Vendors</option>
                                @foreach ($vendors as $v)
                                    <option value="{{ $v }}" {{ $vendorFilter === $v ? 'selected' : '' }}>{{ $v }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="min-w-0">
                            <label class="block text-[11px] font-semibold tracking-wider text-slate-500 uppercase mb-1.5">DOCUMENT TYPE</label>
                            <select name="document_type" class="w-full h-10 px-3 bg-white border border-slate-200/90 rounded-xl text-xs font-medium text-slate-700 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/10 truncate">
                                <option value="">All Types</option>
                                @foreach ($documentTypes as $dt)
                                    <option value="{{ $dt }}" {{ $typeFilter === $dt ? 'selected' : '' }}>{{ $dt }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="min-w-0">
                            <label class="block text-[11px] font-semibold tracking-wider text-slate-500 uppercase mb-1.5">RACK LOCATION</label>
                            <select name="rack" class="w-full h-10 px-3 bg-white border border-slate-200/90 rounded-xl text-xs font-medium text-slate-700 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/10 truncate">
                                <option value="">All Racks</option>
                                @foreach ($racks as $r)
                                    <option value="{{ $r }}" {{ $rackFilter === $r ? 'selected' : '' }}>Rack {{ $r }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="flex items-center gap-2 shrink-0">
                        <a
                            href="{{ route('documents.reports') }}"
                            class="h-10 px-3.5 bg-white border border-slate-200/90 rounded-xl text-xs font-semibold text-slate-700 hover:bg-slate-50 inline-flex items-center gap-1.5 whitespace-nowrap shrink-0"
                        >
                            <i class="fas fa-undo-alt text-[11px] text-slate-400"></i>
                            <span>Reset</span>
                        </a>

                        <button
                            type="submit"
                            class="h-10 px-4 bg-blue-600 hover:bg-blue-700 text-white rounded-xl text-xs font-semibold inline-flex items-center gap-1.5 whitespace-nowrap shrink-0 shadow-sm"
                        >
                            <i class="fas fa-filter text-[11px]"></i>
                            <span>Apply Filter</span>
                        </button>
                    </div>
                </div>
            </form>

            <!-- Active Filter Status Strip -->
            <div class="mt-3 flex flex-wrap items-center justify-between gap-2 text-xs">
                <div class="flex items-center gap-2">
                    <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">CURRENTLY APPLIED</span>
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full bg-blue-50 text-blue-700 border border-blue-200/70 font-semibold">
                        {{ $activeFilterSummary }}
                    </span>
                </div>
                <div class="text-slate-500 font-semibold">
                    {{ number_format($totalDocuments) }} matching records
                </div>
            </div>

            <!-- 4 KPI Summary Cards -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mt-4">
                <div class="bg-blue-50/60 border border-blue-100 rounded-2xl p-4 flex items-center gap-3.5">
                    <div class="w-11 h-11 rounded-xl bg-blue-600 text-white flex items-center justify-center shrink-0 shadow-sm">
                        <i class="far fa-folder-open text-base"></i>
                    </div>
                    <div>
                        <div class="text-xs font-semibold text-slate-600">Total Documents</div>
                        <div class="text-2xl font-extrabold text-slate-900 leading-tight mt-0.5">{{ number_format($totalDocuments) }}</div>
                        <div class="text-[11px] text-slate-500 mt-0.5">Matching current report scope</div>
                    </div>
                </div>

                <div class="bg-emerald-50/60 border border-emerald-100 rounded-2xl p-4 flex items-center gap-3.5">
                    <div class="w-11 h-11 rounded-xl bg-emerald-500 text-white flex items-center justify-center shrink-0 shadow-sm">
                        <i class="fas fa-check text-base"></i>
                    </div>
                    <div>
                        <div class="text-xs font-semibold text-slate-600">Available Documents</div>
                        <div class="text-2xl font-extrabold text-slate-900 leading-tight mt-0.5">{{ number_format($availableDocuments) }}</div>
                        <div class="text-[11px] text-slate-500 mt-0.5">Ready to view or download</div>
                    </div>
                </div>

                <div class="bg-amber-50/60 border border-amber-100 rounded-2xl p-4 flex items-center gap-3.5">
                    <div class="w-11 h-11 rounded-xl bg-amber-500 text-white flex items-center justify-center shrink-0 shadow-sm">
                        <i class="fas fa-server text-base"></i>
                    </div>
                    <div>
                        <div class="text-xs font-semibold text-slate-600">Total Racks</div>
                        <div class="text-2xl font-extrabold text-slate-900 leading-tight mt-0.5">{{ number_format($totalRacks) }}</div>
                        <div class="text-[11px] text-slate-500 mt-0.5">Racks represented in results</div>
                    </div>
                </div>

                <div class="bg-indigo-50/60 border border-indigo-100 rounded-2xl p-4 flex items-center gap-3.5">
                    <div class="w-11 h-11 rounded-xl bg-indigo-600 text-white flex items-center justify-center shrink-0 shadow-sm">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13" />
                        </svg>
                    </div>
                    <div>
                        <div class="text-xs font-semibold text-slate-600">Documents with File</div>
                        <div class="text-2xl font-extrabold text-slate-900 leading-tight mt-0.5">{{ number_format($documentsWithFile) }}</div>
                        <div class="text-[11px] text-slate-500 mt-0.5">PDF, DOCX, or XLSX attached</div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Section 2: 2x2 Analytics Charts Grid -->
        @php
            $typeColors = ['#2563EB', '#4F46E5', '#10B981', '#F59E0B', '#06B6D4', '#8B5CF6', '#EC4899'];
            $vendorBarColors = ['bg-blue-600', 'bg-indigo-600', 'bg-emerald-500', 'bg-sky-500', 'bg-violet-500', 'bg-amber-500'];
            $maxVendorCount = collect($byVendor)->max('count') ?: 1;
        @endphp

        <section class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
            <!-- Top-Left: Documents by Type -->
            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-6">
                <div class="flex items-center justify-between gap-2 mb-5">
                    <div class="flex items-center gap-2.5">
                        <span class="w-9 h-9 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center">
                            <i class="fas fa-chart-pie text-sm"></i>
                        </span>
                        <div>
                            <h3 class="text-sm font-bold text-slate-900">Documents by Type</h3>
                            <p class="text-[11px] text-slate-400">Category distribution</p>
                        </div>
                    </div>
                    <span class="text-xs font-semibold text-slate-500 bg-slate-100 px-2.5 py-1 rounded-full">
                        {{ number_format($totalDocuments) }} total
                    </span>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-12 gap-5 items-center">
                    <div class="sm:col-span-5 flex justify-center">
                        <div class="relative w-44 h-44">
                            <canvas id="chartByType"></canvas>
                        </div>
                    </div>

                    <div class="sm:col-span-7 space-y-2.5">
                        @forelse ($byType as $idx => $item)
                            @php $color = $typeColors[$idx % count($typeColors)]; @endphp
                            <div class="flex items-center justify-between text-xs py-1 border-b border-slate-100 last:border-0">
                                <div class="flex items-center gap-2 min-w-0">
                                    <span class="w-2.5 h-2.5 rounded-full shrink-0" style="background-color: {{ $color }};"></span>
                                    <span class="font-semibold text-slate-700 truncate">{{ $item['label'] }}</span>
                                </div>
                                <div class="flex items-center gap-2 shrink-0">
                                    <span class="font-bold text-slate-900">{{ number_format($item['count']) }}</span>
                                    <span class="text-[11px] text-slate-400 w-11 text-right">{{ $item['percent'] }}%</span>
                                </div>
                            </div>
                        @empty
                            <div class="text-xs text-slate-400 py-6 text-center">No records match the current filters.</div>
                        @endforelse
                    </div>
                </div>
            </div>

            <!-- Top-Right: Documents by Vendor -->
            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-6">
                <div class="flex items-center justify-between gap-2 mb-5">
                    <div class="flex items-center gap-2.5">
                        <span class="w-9 h-9 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center">
                            <i class="far fa-building text-sm"></i>
                        </span>
                        <div>
                            <h3 class="text-sm font-bold text-slate-900">Documents by Vendor</h3>
                            <p class="text-[11px] text-slate-400">Top equipment &amp; doc suppliers</p>
                        </div>
                    </div>
                    <span class="text-xs font-semibold text-slate-500 bg-slate-100 px-2.5 py-1 rounded-full">
                        {{ number_format($totalVendorsCount) }} vendors
                    </span>
                </div>

                <div class="space-y-3.5">
                    @forelse ($byVendor as $idx => $vItem)
                        @php
                            $barPct = max(4, round(($vItem['count'] / $maxVendorCount) * 100));
                            $barClass = $vendorBarColors[$idx % count($vendorBarColors)];
                        @endphp
                        <div>
                            <div class="flex items-center justify-between text-xs mb-1 gap-2">
                                <span class="font-semibold text-slate-700 truncate">{{ $vItem['vendor'] }}</span>
                                <span class="font-bold text-slate-900 shrink-0">{{ number_format($vItem['count']) }}</span>
                            </div>
                            <div class="w-full bg-slate-100 h-2.5 rounded-full overflow-hidden">
                                <div class="{{ $barClass }} h-2.5 rounded-full" style="width: {{ $barPct }}%;"></div>
                            </div>
                        </div>
                    @empty
                        <div class="text-xs text-slate-400 py-10 text-center">No vendor records match the current filters.</div>
                    @endforelse
                </div>
            </div>

            <!-- Bottom-Left: Document Availability -->
            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-6">
                <div class="flex items-center justify-between gap-2 mb-5">
                    <div class="flex items-center gap-2.5">
                        <span class="w-9 h-9 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
                            <i class="fas fa-shield-alt text-sm"></i>
                        </span>
                        <div>
                            <h3 class="text-sm font-bold text-slate-900">Document Availability</h3>
                            <p class="text-[11px] text-slate-400">Physical &amp; digital readiness</p>
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-12 gap-5 items-center">
                    <div class="sm:col-span-5 flex justify-center">
                        <div class="relative w-44 h-44">
                            <canvas id="chartAvailability"></canvas>
                        </div>
                    </div>

                    <div class="sm:col-span-7 space-y-3">
                        <div class="px-4 py-3 rounded-xl bg-emerald-50/60 border border-emerald-100 flex items-center justify-between gap-3">
                            <div class="flex items-center gap-3 min-w-0 flex-1">
                                <span class="w-3 h-3 rounded-full bg-emerald-500 shrink-0"></span>
                                <div class="min-w-0">
                                    <div class="text-xs font-bold text-slate-800">Available</div>
                                    <div class="text-xs text-slate-500 leading-snug">Ready in storage</div>
                                </div>
                            </div>
                            <div class="text-right shrink-0 pl-2">
                                <div class="text-sm font-extrabold text-emerald-700">{{ number_format($availabilityStats['available']['count']) }}</div>
                                <div class="text-[11px] font-semibold text-emerald-600">{{ $availabilityStats['available']['percent'] }}%</div>
                            </div>
                        </div>

                        <div class="px-4 py-3 rounded-xl bg-amber-50/60 border border-amber-100 flex items-center justify-between gap-3">
                            <div class="flex items-center gap-3 min-w-0 flex-1">
                                <span class="w-3 h-3 rounded-full bg-amber-500 shrink-0"></span>
                                <div class="min-w-0">
                                    <div class="text-xs font-bold text-slate-800">Unavailable</div>
                                    <div class="text-xs text-slate-500 leading-snug">Missing or borrowed</div>
                                </div>
                            </div>
                            <div class="text-right shrink-0 pl-2">
                                <div class="text-sm font-extrabold text-amber-700">{{ number_format($availabilityStats['unavailable']['count']) }}</div>
                                <div class="text-[11px] font-semibold text-amber-600">{{ $availabilityStats['unavailable']['percent'] }}%</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Bottom-Right: Documents by Rack -->
            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-6">
                <div class="flex items-center justify-between gap-2 mb-5">
                    <div class="flex items-center gap-2.5">
                        <span class="w-9 h-9 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center">
                            <i class="fas fa-server text-sm"></i>
                        </span>
                        <div>
                            <h3 class="text-sm font-bold text-slate-900">Documents by Rack</h3>
                            <p class="text-[11px] text-slate-400">Distribution across R-01 to R-12</p>
                        </div>
                    </div>
                    <span class="text-xs font-semibold text-slate-500 bg-slate-100 px-2.5 py-1 rounded-full">
                        12 active racks
                    </span>
                </div>

                <div class="h-48">
                    <canvas id="chartByRack"></canvas>
                </div>
            </div>
        </section>

        <!-- Section 3: Document Activity Table (Recently Added or Updated) -->
        <section class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
            <div class="p-6 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div class="flex items-start gap-3">
                    <div class="w-10 h-10 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center shrink-0">
                        <i class="fas fa-history text-sm"></i>
                    </div>
                    <div>
                        <span class="text-xs font-bold text-blue-600 uppercase tracking-wider">DOCUMENT ACTIVITY</span>
                        <h3 class="text-base font-bold text-slate-900 mt-0.5">Recently Added or Updated</h3>
                        <p class="text-xs text-slate-500 mt-0.5">Latest records matching the currently applied filters.</p>
                    </div>
                </div>

                <span class="inline-flex items-center px-3 py-1 rounded-full bg-slate-100 text-slate-600 text-xs font-semibold self-start sm:self-center">
                    Showing latest {{ $recentDocuments->count() }}
                </span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead class="bg-[#103766] text-white text-[11px] uppercase tracking-wider">
                        <tr>
                            <th class="py-3 px-5 font-semibold">Document Number</th>
                            <th class="py-3 px-5 font-semibold">Document Title</th>
                            <th class="py-3 px-5 font-semibold">Vendor</th>
                            <th class="py-3 px-5 font-semibold">Date Added</th>
                            <th class="py-3 px-5 font-semibold">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-xs text-slate-700">
                        @forelse ($recentDocuments as $doc)
                            <tr class="hover:bg-slate-50/80 transition">
                                <td class="py-3.5 px-5 font-bold text-[#0F294A] whitespace-nowrap">
                                    {{ $doc->document_no }}
                                </td>
                                <td class="py-3.5 px-5 font-medium text-slate-800 max-w-md">
                                    {{ $doc->title ?: '-' }}
                                </td>
                                <td class="py-3.5 px-5">
                                    @if ($doc->vendor)
                                        <div class="flex items-center gap-2.5">
                                            <span class="w-7 h-7 rounded-lg bg-blue-50 text-blue-700 border border-blue-200/70 text-[10px] font-extrabold flex items-center justify-center shrink-0">
                                                {{ $doc->vendor_code }}
                                            </span>
                                            <span class="font-medium text-slate-700">{{ $doc->vendor }}</span>
                                        </div>
                                    @else
                                        <span class="text-slate-400">-</span>
                                    @endif
                                </td>
                                <td class="py-3.5 px-5 whitespace-nowrap text-slate-600">
                                    <span class="inline-flex items-center gap-1.5">
                                        <i class="far fa-calendar-alt text-slate-400 text-[11px]"></i>
                                        <span>{{ $doc->created_at ? $doc->created_at->format('d M Y') : ($doc->date ? \Illuminate\Support\Carbon::parse($doc->date)->format('d M Y') : '-') }}</span>
                                    </span>
                                </td>
                                <td class="py-3.5 px-5 whitespace-nowrap">
                                    @if ($doc->is_unavailable)
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-amber-50 text-amber-700 border border-amber-200">
                                            <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                                            Unavailable
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                            Available
                                        </span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-10 px-6 text-center text-slate-400">
                                    No documents match the current report filters.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const centerTextPlugin = {
        id: 'centerTextPlugin',
        afterDraw(chart) {
            const opts = chart.config.options.plugins.centerText;
            if (!opts) return;
            const { ctx, chartArea } = chart;
            if (!chartArea) return;
            const centerX = (chartArea.left + chartArea.right) / 2;
            const centerY = (chartArea.top + chartArea.bottom) / 2;

            ctx.save();
            ctx.textAlign = 'center';
            ctx.textBaseline = 'middle';

            ctx.font = '800 20px "Plus Jakarta Sans", sans-serif';
            ctx.fillStyle = '#0F294A';
            ctx.fillText(opts.value, centerX, centerY - 8);

            ctx.font = '600 11px "Plus Jakarta Sans", sans-serif';
            ctx.fillStyle = '#64748B';
            ctx.fillText(opts.label, centerX, centerY + 12);
            ctx.restore();
        }
    };

    const typeData = @json($byType);
    const typePalette = ['#2563EB', '#4F46E5', '#10B981', '#F59E0B', '#06B6D4', '#8B5CF6', '#EC4899'];
    const totalDocs = {{ (int) $totalDocuments }};

    const typeCanvas = document.getElementById('chartByType');
    if (typeCanvas) {
        new Chart(typeCanvas, {
            type: 'doughnut',
            data: {
                labels: typeData.length ? typeData.map(i => i.label) : ['No Data'],
                datasets: [{
                    data: typeData.length ? typeData.map(i => i.count) : [1],
                    backgroundColor: typeData.length ? typeData.map((_, i) => typePalette[i % typePalette.length]) : ['#E2E8F0'],
                    borderWidth: 2,
                    borderColor: '#FFFFFF',
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: true,
                cutout: '70%',
                plugins: {
                    legend: { display: false },
                    tooltip: { enabled: typeData.length > 0 },
                    centerText: {
                        value: totalDocs.toLocaleString(),
                        label: 'Documents',
                    }
                }
            },
            plugins: [centerTextPlugin]
        });
    }

    const availCount = {{ (int) $availableDocuments }};
    const unavailCount = {{ (int) $unavailableDocuments }};
    const availPct = '{{ $availablePercent }}%';

    const availCanvas = document.getElementById('chartAvailability');
    if (availCanvas) {
        const hasAvailData = (availCount + unavailCount) > 0;
        new Chart(availCanvas, {
            type: 'doughnut',
            data: {
                labels: hasAvailData ? ['Available', 'Unavailable'] : ['No Data'],
                datasets: [{
                    data: hasAvailData ? [availCount, unavailCount] : [1],
                    backgroundColor: hasAvailData ? ['#10B981', '#F59E0B'] : ['#E2E8F0'],
                    borderWidth: 2,
                    borderColor: '#FFFFFF',
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: true,
                cutout: '70%',
                plugins: {
                    legend: { display: false },
                    tooltip: { enabled: hasAvailData },
                    centerText: {
                        value: availPct,
                        label: 'Available',
                    }
                }
            },
            plugins: [centerTextPlugin]
        });
    }

    const rackData = @json($byRack);
    const rackCanvas = document.getElementById('chartByRack');
    if (rackCanvas) {
        new Chart(rackCanvas, {
            type: 'bar',
            data: {
                labels: rackData.map(r => r.code),
                datasets: [{
                    label: 'Documents',
                    data: rackData.map(r => r.count),
                    backgroundColor: rackData.map((_, i) => i % 2 === 0 ? '#2563EB' : '#4F46E5'),
                    borderRadius: 6,
                    barThickness: 14,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false }
                },
                scales: {
                    x: {
                        grid: { display: false },
                        ticks: {
                            color: '#64748B',
                            font: { size: 10, weight: '600' }
                        }
                    },
                    y: {
                        beginAtZero: true,
                        ticks: {
                            precision: 0,
                            color: '#94A3B8',
                            font: { size: 10 }
                        },
                        grid: { color: '#F1F5F9' }
                    }
                }
            }
        });
    }
});
</script>
@endsection
