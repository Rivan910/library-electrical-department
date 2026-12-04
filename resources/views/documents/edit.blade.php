@extends('layouts.app')

@section('title', 'Edit Document')

@section('content')
<div class="wtl-page flex-1 min-w-0">
    <div class="bg-slate-50/95">
        <!-- Hero Header -->
        <div class="relative overflow-hidden bg-[#F4F7FB]">
            <div class="absolute top-0 right-0 w-full md:w-[58%] lg:w-[55%] h-full pointer-events-none overflow-hidden" style="-webkit-mask-image: linear-gradient(to right, transparent 0%, rgba(0, 0, 0, 0.45) 28%, black 58%, black 100%); mask-image: linear-gradient(to right, transparent 0%, rgba(0, 0, 0, 0.45) 28%, black 58%, black 100%);">
                <img src="{{ asset('images/hero-banner-p611.jpg') }}?v=3" alt="Indocement Workshop P611" class="w-full h-full object-cover object-center opacity-85 block">
            </div>
            <div class="absolute inset-0 pointer-events-none z-[1]" style="background: linear-gradient(to top, #f4f7fb 0%, rgba(244, 247, 251, 0.35) 22%, transparent 48%);"></div>
            <div class="relative z-10 max-w-7xl mx-auto px-6 py-8 flex flex-col lg:flex-row justify-between items-start lg:items-center gap-4">
                <div>
                    <div class="flex items-center space-x-2 mb-2">
                        <div class="w-8 h-0.5 bg-blue-600"></div>
                        <span class="text-xs font-semibold tracking-wider text-blue-600 uppercase">DOCUMENT CONTROL</span>
                    </div>
                    <h1 class="text-2xl sm:text-3xl font-extrabold text-[#0D2E57] tracking-tight">Edit Document</h1>
                    <p class="mt-1 text-sm text-slate-600">Update technical document details and sync changes to Google Sheets.</p>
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

        <!-- Feedback Alerts -->
        @if (session('success'))
            <div class="max-w-7xl mx-auto px-6 mt-6">
                <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-5 py-4 text-sm text-emerald-800 shadow-sm flex items-center justify-between">
                    <div class="flex items-center space-x-3">
                        <i class="fas fa-check-circle text-emerald-600 text-base"></i>
                        <span class="font-medium">{{ session('success') }}</span>
                    </div>
                </div>
            </div>
        @endif

        @if ($errors->any())
            <div class="max-w-7xl mx-auto px-6 mt-6">
                <div class="rounded-xl border border-red-200 bg-red-50 px-5 py-4 text-sm text-red-800 shadow-sm">
                    <div class="flex items-center space-x-2 font-semibold text-red-700 mb-2">
                        <i class="fas fa-exclamation-circle"></i>
                        <span>Please fix the following errors before saving:</span>
                    </div>
                    <ul class="list-disc list-inside space-y-1 text-xs text-red-700">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
        @endif

        @php
            $prefillType = old('document_type', $document->type ?: ($document->display_content !== '-' ? $document->display_content : ''));
            $prefillDate = old(
                'document_date',
                $document->date
                    ? \Illuminate\Support\Carbon::parse($document->date)->format('Y-m-d')
                    : ($document->created_at ? $document->created_at->format('Y-m-d') : '')
            );
        @endphp

        <!-- Main Content Grid -->
        <form action="{{ route('documents.update', $document->id) }}" method="POST" enctype="multipart/form-data">
            @csrf
            @method('PUT')
            <div class="max-w-7xl mx-auto px-6 mt-8 grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
                <!-- Left Column -->
                <div class="lg:col-span-8 space-y-6">
                    <!-- Card 01 – Document Information -->
                    <div class="bg-white rounded-xl border border-slate-200/80 shadow-sm p-6">
                        <div class="flex items-center space-x-3 mb-4">
                            <span class="bg-blue-50 text-blue-600 text-xs font-semibold px-2.5 py-1.5 rounded-lg">01</span>
                            <div>
                                <h2 class="text-lg font-semibold text-slate-900">Document Information</h2>
                                <p class="text-sm text-slate-500">Update the document identity and classification details.</p>
                            </div>
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mt-5">
                            <div>
                                <label class="block text-sm font-medium text-slate-700">Document Number <span class="text-red-600">*</span></label>
                                <input type="text" name="document_no" placeholder="e.g. ASB-001-2025" value="{{ old('document_no', $document->document_no) }}" required class="mt-1 block w-full rounded border-slate-300 focus:border-blue-500 focus:ring-blue-500" />
                                @error('document_no')<p class="text-red-600 text-xs mt-1">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-slate-700">Document Title <span class="text-red-600">*</span></label>
                                <input type="text" name="title" placeholder="Enter a descriptive document title" value="{{ old('title', $document->title) }}" required class="mt-1 block w-full rounded border-slate-300 focus:border-blue-500 focus:ring-blue-500" />
                                @error('title')<p class="text-red-600 text-xs mt-1">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-slate-700">Vendor <span class="text-red-600">*</span></label>
                                <input type="text" name="vendor" id="vendor" list="vendor-list" value="{{ old('vendor', $document->vendor) }}" placeholder="e.g. F.LSMIDTH & CO. A/S DENMARK" required class="mt-1 block w-full rounded border-slate-300 focus:border-blue-500 focus:ring-blue-500" />
                                <datalist id="vendor-list">
                                    @foreach($vendors ?? [] as $vendor)
                                        <option value="{{ $vendor }}"></option>
                                    @endforeach
                                </datalist>
                                @error('vendor')<p class="text-red-600 text-xs mt-1">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-slate-700">Document Type <span class="text-red-600">*</span></label>
                                <input type="text" name="document_type" id="document_type" list="document_type_options" value="{{ $prefillType }}" placeholder="e.g. Drawing, Electrical Doc, Parts List" required class="mt-1 block w-full rounded border-slate-300 focus:border-blue-500 focus:ring-blue-500" />
                                <datalist id="document_type_options">
                                    @foreach($documentTypes ?? ['Drawing', 'Electrical Doc', 'Parts List'] as $docType)
                                        <option value="{{ $docType }}"></option>
                                    @endforeach
                                </datalist>
                                @error('document_type')<p class="text-red-600 text-xs mt-1">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-slate-700">Revision Number</label>
                                <input type="text" name="revision" placeholder="e.g. Rev. 03" value="{{ old('revision', $document->revision) }}" class="mt-1 block w-full rounded border-slate-300 focus:border-blue-500 focus:ring-blue-500" />
                                @error('revision')<p class="text-red-600 text-xs mt-1">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-slate-700">Document Date <span class="text-red-600">*</span></label>
                                <input type="date" name="document_date" value="{{ $prefillDate }}" required class="mt-1 block w-full rounded border-slate-300 focus:border-blue-500 focus:ring-blue-500" />
                                @error('document_date')<p class="text-red-600 text-xs mt-1">{{ $message }}</p>@enderror
                            </div>
                        </div>
                    </div>

                    <!-- Card 02 – Document Storage -->
                    <div class="bg-white rounded-xl border border-slate-200/80 shadow-sm p-6">
                        <div class="flex items-center space-x-3 mb-4">
                            <span class="bg-blue-50 text-blue-600 text-xs font-semibold px-2.5 py-1.5 rounded-lg">02</span>
                            <div>
                                <h2 class="text-lg font-semibold text-slate-900">Document Storage</h2>
                                <p class="text-sm text-slate-500">Define the physical location and supporting information.</p>
                            </div>
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mt-5">
                            <div>
                                <label class="block text-sm font-medium text-slate-700">Rack Location <span class="text-red-600">*</span></label>
                                <select name="rack" required class="mt-1 block w-full rounded border-slate-300 focus:border-blue-500 focus:ring-blue-500">
                                    <option value="" disabled {{ old('rack', $document->rack) ? '' : 'selected' }}>Select rack</option>
                                    @for ($i = 1; $i <= 12; $i++)
                                        @php $rackCode = 'R-' . str_pad($i, 2, '0', STR_PAD_LEFT); @endphp
                                        <option value="{{ $rackCode }}" {{ old('rack', $document->rack) == $rackCode ? 'selected' : '' }}>{{ $rackCode }}</option>
                                    @endfor
                                </select>
                                @error('rack')<p class="text-red-600 text-xs mt-1">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-slate-700">Physical Location / Description</label>
                                <input type="text" name="physical_location" placeholder="e.g. Cabinet A, shelf 03" value="{{ old('physical_location', $document->physical_location) }}" class="mt-1 block w-full rounded border-slate-300 focus:border-blue-500 focus:ring-blue-500" />
                                @error('physical_location')<p class="text-red-600 text-xs mt-1">{{ $message }}</p>@enderror
                            </div>
                            <div class="md:col-span-2">
                                <label class="block text-sm font-medium text-slate-700">Content</label>
                                <input type="text" name="content" placeholder="e.g. Manual Book, Wiring Diagram, Sparepart List" value="{{ old('content', $document->content) }}" class="mt-1 block w-full rounded border-slate-300 focus:border-blue-500 focus:ring-blue-500" />
                                @error('content')<p class="text-red-600 text-xs mt-1">{{ $message }}</p>@enderror
                            </div>
                            <div class="lg:col-span-2">
                                <label class="block text-sm font-medium text-slate-700">Notes</label>
                                <textarea name="notes" rows="3" maxlength="500" placeholder="Add equipment reference, area, or other relevant notes..." class="mt-1 block w-full rounded border-slate-300 focus:border-blue-500 focus:ring-blue-500">{{ old('notes', $document->notes) }}</textarea>
                                <p class="mt-1 text-xs text-slate-500 text-right">Optional • Maximum 500 characters</p>
                                @error('notes')<p class="text-red-600 text-xs mt-1">{{ $message }}</p>@enderror
                            </div>
                        </div>
                    </div>

                    <!-- Card 03 – Upload Document -->
                    <div class="bg-white rounded-xl border border-slate-200/80 shadow-sm p-6">
                        <div class="flex items-center justify-between gap-3 mb-4 flex-wrap">
                            <div class="flex items-center space-x-3">
                                <span class="bg-blue-50 text-blue-600 text-xs font-semibold px-2.5 py-1.5 rounded-lg">03</span>
                                <div>
                                    <h2 class="text-lg font-semibold text-slate-900">Upload Document</h2>
                                    <p class="text-sm text-slate-500">Optionally replace or attach the controlled digital file for this record.</p>
                                </div>
                            </div>

                            @if($document->file_path)
                                <a href="{{ route('documents.view', $document->id) }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 text-xs font-semibold hover:bg-emerald-100 transition">
                                    <i class="far fa-file-pdf"></i>
                                    <span>Current: {{ basename($document->file_path) }}</span>
                                </a>
                            @endif
                        </div>

                        <div id="dropzone" class="mt-5 border-2 border-dashed border-blue-200 hover:border-blue-400 bg-slate-50/50 rounded-xl p-8 text-center transition cursor-pointer" onclick="document.getElementById('document_file').click();" ondragenter="handleDragEnter(event)" ondragover="handleDragOver(event)" ondragleave="handleDragLeave(event)" ondrop="handleDrop(event)">
                            <div id="dropzone-empty" class="flex flex-col items-center">
                                <div class="w-12 h-12 mx-auto mb-3 flex items-center justify-center rounded-full bg-blue-50 text-blue-600">
                                    <i class="fas fa-cloud-upload-alt"></i>
                                </div>
                                <p class="font-semibold text-slate-800 text-sm">Drag and drop your document here</p>
                                <p class="text-xs text-slate-400 mt-1">or select a file from your computer</p>
                                <button type="button" class="mt-4 inline-flex items-center gap-2 px-4 py-2 bg-white border border-slate-300 rounded-lg text-xs font-semibold text-blue-600 shadow-sm hover:bg-slate-50" onclick="event.stopPropagation(); document.getElementById('document_file').click();">
                                    <i class="fas fa-paperclip"></i> Browse Files
                                </button>
                                <p class="text-[11px] text-slate-400 mt-3">PDF, DOCX, or XLSX (Max. 50MB)</p>
                            </div>
                            <div id="dropzone-selected" class="hidden flex flex-col items-center space-y-3">
                                <div class="flex items-center space-x-2 bg-green-100 text-green-800 px-3 py-1 rounded">
                                    <i class="fas fa-check-circle"></i>
                                    <span id="fileBadge" class="font-medium"></span>
                                </div>
                                <p id="fileName" class="font-medium text-slate-800"></p>
                                <p id="fileSize" class="text-sm text-slate-600"></p>
                                <div class="flex space-x-2">
                                    <button type="button" class="px-3 py-1 bg-white border border-slate-300 rounded text-xs text-blue-600 hover:bg-slate-50" onclick="event.stopPropagation(); document.getElementById('document_file').click();">Change File</button>
                                    <button type="button" class="px-3 py-1 bg-white border border-slate-300 rounded text-xs text-red-600 hover:bg-slate-50" onclick="event.stopPropagation(); removeSelectedFile();">Remove</button>
                                </div>
                            </div>
                            <p id="dropzoneError" class="text-red-600 text-sm mt-2 hidden"></p>
                        </div>
                        <input type="file" name="file" id="document_file" accept=".pdf,.docx,.xlsx,application/pdf,application/vnd.openxmlformats-officedocument.wordprocessingml.document,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet" class="hidden" />
                        @error('file')<p class="text-red-600 text-xs mt-2">{{ $message }}</p>@enderror
                    </div>
                </div>

                <!-- Right Column -->
                <div class="lg:col-span-4 space-y-4">
                    <!-- Upload Guidelines Card -->
                    <div class="bg-white rounded-xl border border-slate-200/80 shadow-sm p-6 border-t-4 border-t-blue-600">
                        <div class="mb-4">
                            <div class="w-11 h-11 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center mb-4">
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6 stroke-current" fill="none" viewBox="0 0 24 24" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4"/><path stroke-linecap="round" stroke-linejoin="round" d="M12 22c-5.523 0-10-4.477-10-10V8l10-5 10 5v4c0 5.523-4.477 10-10 10z"/></svg>
                            </div>
                            <h3 class="font-semibold text-slate-900">Upload Guidelines</h3>
                        </div>
                        <p class="text-xs text-slate-500 mb-2">Changes saved here will automatically update the corresponding row in Google Sheets.</p>
                        <ul class="list-disc list-inside space-y-1 text-xs text-slate-600">
                            <li class="flex items-center"><i class="fas fa-check text-blue-600 mr-1"></i> Use the official document number.</li>
                            <li class="flex items-center"><i class="fas fa-check text-blue-600 mr-1"></i> Upload the latest approved revision.</li>
                            <li class="flex items-center"><i class="fas fa-check text-blue-600 mr-1"></i> Confirm vendor and rack information.</li>
                            <li class="flex items-center"><i class="fas fa-check text-blue-600 mr-1"></i> Do not upload password‑protected files.</li>
                        </ul>
                        <div class="mt-5 bg-slate-50 border border-slate-200/70 rounded-lg p-3.5">
                            <strong class="block text-xs font-semibold text-slate-700 mb-2">Supported formats</strong>
                            <div class="flex flex-wrap gap-2">
                                <span class="px-2.5 py-1 bg-white border border-slate-200 rounded text-[11px] font-semibold text-slate-600">PDF</span>
                                <span class="px-2.5 py-1 bg-white border border-slate-200 rounded text-[11px] font-semibold text-slate-600">DOCX</span>
                                <span class="px-2.5 py-1 bg-white border border-slate-200 rounded text-[11px] font-semibold text-slate-600">XLSX</span>
                            </div>
                            <p class="mt-2 text-[11px] text-slate-400">Maximum upload size: 50 MB</p>
                        </div>
                    </div>
                    <!-- Required Fields Card -->
                    <div class="bg-white rounded-xl border border-slate-200/80 shadow-sm p-5">
                        <h3 class="text-xs font-semibold text-slate-800">Required fields</h3>
                        <p class="mt-1 text-xs text-slate-500">Fields marked with * must be completed before saving changes.</p>
                    </div>
                </div>

                <!-- Bottom Action Bar -->
                <div class="lg:col-span-12">
                    <div class="bg-white rounded-xl border border-slate-200/80 shadow-sm px-6 py-4 flex items-center justify-between">
                        <a href="{{ route('library.index') }}" class="text-sm font-medium text-slate-500 hover:text-slate-800">Cancel</a>
                        <div class="flex items-center space-x-3">
                            <button type="submit" class="inline-flex items-center gap-2 px-5 py-2.5 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-xs font-semibold shadow-sm">
                                <i class="fas fa-save"></i> Update Document
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const dropzone = document.getElementById('dropzone');
    const fileInput = document.getElementById('document_file');
    const defaultView = document.getElementById('dropzone-empty');
    const selectedView = document.getElementById('dropzone-selected');
    const errorMsg = document.getElementById('dropzoneError');

    const allowed = ['pdf', 'docx', 'xlsx'];
    const maxSize = 50 * 1024 * 1024;

    function reset(keepError = false) {
        defaultView.classList.remove('hidden');
        selectedView.classList.add('hidden');
        if (!keepError) {
            errorMsg.classList.add('hidden');
        }
        dropzone.classList.remove('border-blue-600', 'bg-blue-50/70');
        fileInput.value = '';
    }

    function show(file) {
        const ext = file.name.split('.').pop().toLowerCase();
        document.getElementById('fileBadge').textContent = ext.toUpperCase();
        document.getElementById('fileName').textContent = file.name;
        document.getElementById('fileSize').textContent = (file.size / 1024 / 1024).toFixed(2) + ' MB';
        defaultView.classList.add('hidden');
        selectedView.classList.remove('hidden');
    }

    function validate(file) {
        const ext = file.name.split('.').pop().toLowerCase();
        if (!allowed.includes(ext)) {
            errorMsg.textContent = `Unsupported file type: ${ext.toUpperCase()}. Allowed: ${allowed.map(e => e.toUpperCase()).join(', ')}`;
            errorMsg.classList.remove('hidden');
            reset(true);
            return false;
        }
        if (file.size > maxSize) {
            errorMsg.textContent = `File exceeds 50 MB (${(file.size / 1024 / 1024).toFixed(2)} MB)`;
            errorMsg.classList.remove('hidden');
            reset(true);
            return false;
        }
        errorMsg.classList.add('hidden');
        return true;
    }

    fileInput.addEventListener('change', function () {
        if (!fileInput.files.length) { reset(); return; }
        const file = fileInput.files[0];
        if (validate(file)) show(file);
    });

    ['dragenter', 'dragover', 'dragleave', 'drop'].forEach(ev => {
        window.addEventListener(ev, e => { e.preventDefault(); e.stopPropagation(); });
    });

    window.handleDragEnter = function (e) { e.preventDefault(); e.stopPropagation(); dropzone.classList.add('border-blue-600', 'bg-blue-50/70'); };
    window.handleDragOver = function (e) { e.preventDefault(); e.stopPropagation(); };
    window.handleDragLeave = function (e) { e.preventDefault(); e.stopPropagation(); dropzone.classList.remove('border-blue-600', 'bg-blue-50/70'); };
    window.handleDrop = function (e) {
        e.preventDefault(); e.stopPropagation();
        dropzone.classList.remove('border-blue-600', 'bg-blue-50/70');
        if (e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files[0]) {
            const file = e.dataTransfer.files[0];
            const dt = new DataTransfer();
            dt.items.add(file);
            fileInput.files = dt.files;
            if (validate(file)) show(file);
        }
    };

    window.removeSelectedFile = function () { reset(); };
});
</script>
@endsection
