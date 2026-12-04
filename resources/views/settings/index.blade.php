@extends('layouts.app')

@section('title', 'System Settings')

@section('content')
@php
    $activeTab = session('active_tab', request('tab', 'profile'));
    if ($activeTab === 'system') {
        $activeTab = 'preferences';
    }
    $oldTab = old('_settings_tab');
    if ($oldTab === 'system') {
        $oldTab = 'preferences';
    }
    if ($oldTab && in_array($oldTab, ['profile', 'documents', 'racks', 'users', 'preferences'], true)) {
        $activeTab = $oldTab;
    } elseif ($errors->hasAny(['default_document_type', 'max_upload_size', 'default_status', 'allowed_formats', 'allowed_formats.*'])) {
        $activeTab = 'documents';
    } elseif ($errors->hasAny(['rack_number', 'rack_name', 'rack_description', 'rack_status'])) {
        $activeTab = 'racks';
    } elseif ($errors->hasAny(['date_format', 'language'])) {
        $activeTab = 'preferences';
    } elseif ($errors->hasAny(['role', 'status'])) {
        $activeTab = 'users';
    } elseif ($errors->hasAny(['name', 'email', 'avatar', 'current_password', 'password', 'password_confirmation'])) {
        $activeTab = 'profile';
    }
    if (!in_array($activeTab, ['profile', 'documents', 'racks', 'users', 'preferences'], true)) {
        $activeTab = 'profile';
    }

    $isUsersError = $oldTab === 'users' || $errors->hasAny(['role', 'status']);
    $userFormMode = old('_user_form_mode', 'add');
    $editingUserId = old('_editing_user_id');
    $isCurrentUserAdmin = strtolower((string) ($user->role ?? 'viewer')) === 'admin';
    $hasProfileErrors = !$isUsersError && $errors->hasAny(['name', 'email', 'avatar']);
    $hasPasswordErrors = !$isUsersError && $errors->hasAny(['current_password', 'password', 'password_confirmation']);
    $hasRackErrors = $errors->hasAny(['rack_number', 'rack_name', 'rack_description', 'rack_status']);
    $hasUserErrors = $isUsersError && $errors->any();
    $hasAddUserErrors = $hasUserErrors && $userFormMode !== 'edit';
    $hasEditUserErrors = $hasUserErrors && $userFormMode === 'edit';
    $initials = strtoupper(substr(trim((string) $user->name), 0, 2) ?: 'AD');
    $avatarUrl = $user->avatar_url;
    $roleLabel = ucfirst($user->role ?? 'Admin') . ' / Document Controller';

    $docSettings = $documentSettings ?? [
        'default_document_type' => 'Drawing',
        'max_upload_size' => 50,
        'default_status' => 'available',
        'allowed_formats' => ['PDF', 'DOCX', 'XLSX'],
    ];
    $selectedDocType = old('default_document_type', $docSettings['default_document_type']);
    $selectedMaxUploadSize = (int) old('max_upload_size', $docSettings['max_upload_size']);
    $selectedDefaultStatus = old('default_status', $docSettings['default_status']);
    $selectedAllowedFormats = old('allowed_formats', $docSettings['allowed_formats']);
    if (!is_array($selectedAllowedFormats)) {
        $selectedAllowedFormats = $docSettings['allowed_formats'];
    }

    $sysPrefs = $systemPreferences ?? [
        'date_format' => 'DD MMM YYYY',
        'language' => 'English',
        'email_notifications' => true,
        'document_activity_alerts' => true,
        'rack_status_alerts' => false,
    ];
    $isPrefsSubmit = $oldTab === 'preferences';
    $selectedDateFormat = old('date_format', $sysPrefs['date_format']);
    $selectedLanguage = old('language', $sysPrefs['language']);
    $emailNotificationsOn = $isPrefsSubmit ? (bool) old('email_notifications') : (bool) $sysPrefs['email_notifications'];
    $docAlertsOn = $isPrefsSubmit ? (bool) old('document_activity_alerts') : (bool) $sysPrefs['document_activity_alerts'];
    $rackAlertsOn = $isPrefsSubmit ? (bool) old('rack_status_alerts') : (bool) $sysPrefs['rack_status_alerts'];
@endphp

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
                    <span class="text-xs font-semibold tracking-wider text-blue-600 uppercase">ADMINISTRATION</span>
                </div>
                <h1 class="text-2xl sm:text-3xl font-extrabold text-[#0D2E57] tracking-tight">System Settings</h1>
                <p class="mt-1 text-sm text-slate-600">Manage your profile, document preferences, and library configuration.</p>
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
                        @if ($avatarUrl)
                            <img src="{{ $avatarUrl }}" alt="{{ $user->name }}" class="w-full h-full object-cover">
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

    <!-- Main Workspace Container -->
    <div class="max-w-7xl mx-auto px-6 pt-6 pb-12 space-y-6">
        <!-- Flash Alert Banners -->
        @if (session('success'))
            <div id="settingsFlashSuccess" class="rounded-2xl border border-emerald-200 bg-emerald-50 px-5 py-4 text-sm text-emerald-800 shadow-sm flex items-center justify-between gap-3">
                <div class="flex items-center gap-3">
                    <div class="w-8 h-8 rounded-xl bg-emerald-100 text-emerald-600 flex items-center justify-center shrink-0">
                        <i class="fas fa-check-circle text-base"></i>
                    </div>
                    <span class="font-semibold">{{ session('success') }}</span>
                </div>
                <button type="button" onclick="document.getElementById('settingsFlashSuccess').remove()" class="text-emerald-600 hover:text-emerald-800 text-xs p-1" aria-label="Dismiss">
                    <i class="fas fa-times"></i>
                </button>
            </div>
        @endif

        @if (session('error'))
            <div id="settingsFlashError" class="rounded-2xl border border-red-200 bg-red-50 px-5 py-4 text-sm text-red-800 shadow-sm flex items-center justify-between gap-3">
                <div class="flex items-center gap-3">
                    <div class="w-8 h-8 rounded-xl bg-red-100 text-red-600 flex items-center justify-center shrink-0">
                        <i class="fas fa-exclamation-triangle text-base"></i>
                    </div>
                    <span class="font-semibold">{{ session('error') }}</span>
                </div>
                <button type="button" onclick="document.getElementById('settingsFlashError').remove()" class="text-red-600 hover:text-red-800 text-xs p-1" aria-label="Dismiss">
                    <i class="fas fa-times"></i>
                </button>
            </div>
        @endif

        @if ($errors->any())
            <div class="rounded-2xl border border-red-200 bg-red-50 px-5 py-4 text-sm text-red-800 shadow-sm">
                <div class="flex items-center gap-2 font-semibold text-red-700 mb-2">
                    <i class="fas fa-exclamation-circle"></i>
                    <span>Please check the following errors before saving:</span>
                </div>
                <ul class="list-disc list-inside space-y-1 text-xs text-red-700">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- Section Header: CONFIGURATION CENTER -->
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm px-6 py-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div class="flex items-center gap-3.5">
                <div class="w-10 h-10 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center shrink-0">
                    <i class="fas fa-cog text-base"></i>
                </div>
                <div>
                    <span class="text-[11px] font-bold text-blue-600 uppercase tracking-wider">CONFIGURATION CENTER</span>
                    <h2 class="text-lg font-bold text-slate-900 leading-tight">Settings &amp; Administration</h2>
                    <p class="text-xs text-slate-500 mt-0.5">Configure your workspace and technical library preferences.</p>
                </div>
            </div>

            <span class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200 self-start sm:self-center shrink-0">
                <i class="fas fa-check-circle text-emerald-600"></i>
                <span>Administrator access</span>
            </span>
        </div>

        <!-- 2-Column Interactive Tabbed Settings Layout -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            <!-- Left Navigation Card -->
            <aside class="lg:col-span-3 bg-white rounded-2xl border border-slate-200/80 p-4 shadow-sm flex flex-col justify-between">
                <div>
                    <div class="px-2 pb-3 mb-3 border-b border-slate-100">
                        <h3 class="text-sm font-bold text-slate-900">Settings</h3>
                        <p class="text-xs text-slate-400">Workspace configuration</p>
                    </div>

                    @php
                        $tabs = [
                            [
                                'id' => 'profile',
                                'title' => 'Profile Settings',
                                'subtitle' => 'Personal information',
                                'icon' => 'fas fa-user',
                            ],
                            [
                                'id' => 'documents',
                                'title' => 'Document Settings',
                                'subtitle' => 'Upload preferences',
                                'icon' => 'fas fa-file-alt',
                            ],
                            [
                                'id' => 'racks',
                                'title' => 'Rack Management',
                                'subtitle' => 'Storage configuration',
                                'icon' => 'fas fa-server',
                            ],
                            [
                                'id' => 'users',
                                'title' => 'User Management',
                                'subtitle' => 'Users and permissions',
                                'icon' => 'fas fa-users',
                            ],
                            [
                                'id' => 'preferences',
                                'title' => 'System Preferences',
                                'subtitle' => 'Language and alerts',
                                'icon' => 'fas fa-sliders-h',
                            ],
                        ];
                    @endphp

                    <nav class="space-y-1.5" aria-label="Settings Navigation">
                        @foreach ($tabs as $tab)
                            @php $isActive = $activeTab === $tab['id']; @endphp
                            <button
                                type="button"
                                data-tab-btn="{{ $tab['id'] }}"
                                class="w-full flex items-center justify-between gap-2.5 p-2.5 rounded-xl border text-left transition {{ $isActive ? 'bg-blue-50/80 border-blue-200 text-blue-700' : 'border-transparent text-slate-600 hover:bg-slate-50' }}"
                            >
                                <span class="flex items-center gap-3 min-w-0">
                                    <span
                                        data-tab-icon="{{ $tab['id'] }}"
                                        class="w-9 h-9 rounded-xl flex items-center justify-center text-xs shrink-0 transition {{ $isActive ? 'bg-blue-600 text-white shadow-sm' : 'bg-slate-100 text-slate-500' }}"
                                    >
                                        <i class="{{ $tab['icon'] }}"></i>
                                    </span>
                                    <span class="min-w-0">
                                        <span class="block text-xs font-bold truncate">{{ $tab['title'] }}</span>
                                        <span class="block text-[11px] text-slate-400 truncate">{{ $tab['subtitle'] }}</span>
                                    </span>
                                </span>
                                <i
                                    data-tab-chevron="{{ $tab['id'] }}"
                                    class="fas fa-chevron-right text-[10px] shrink-0 transition {{ $isActive ? 'text-blue-600' : 'text-slate-300' }}"
                                ></i>
                            </button>
                        @endforeach
                    </nav>
                </div>

                <!-- Bottom Audit Callout Box -->
                <div class="bg-slate-50 border border-slate-200/70 rounded-xl p-3 mt-6 flex items-start gap-2.5">
                    <div class="w-7 h-7 rounded-lg bg-emerald-50 text-emerald-600 border border-emerald-200/70 flex items-center justify-center shrink-0 text-xs mt-0.5">
                        <i class="fas fa-shield-alt"></i>
                    </div>
                    <div class="min-w-0">
                        <div class="text-xs font-bold text-slate-800">Secure configuration</div>
                        <div class="text-[11px] text-slate-500 leading-snug mt-0.5">Changes are logged for audit purposes.</div>
                    </div>
                </div>
            </aside>

            <!-- Right Content Card -->
            <div class="lg:col-span-9 bg-white rounded-2xl border border-slate-200/80 p-6 shadow-sm">
                <!-- TAB 1: Profile Settings -->
                <div data-tab-panel="profile" class="{{ $activeTab === 'profile' ? '' : 'hidden' }}">
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pb-5 border-b border-slate-100">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center shrink-0">
                                <i class="far fa-user text-base"></i>
                            </div>
                            <div>
                                <h3 class="text-base sm:text-lg font-bold text-slate-900">Profile Settings</h3>
                                <p class="text-xs sm:text-sm text-slate-500">Manage your personal information and account security</p>
                            </div>
                        </div>

                        <button
                            type="button"
                            id="toggleEditProfileBtn"
                            class="inline-flex items-center gap-2 border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 rounded-xl px-3.5 py-2 text-xs font-semibold shadow-sm transition self-start sm:self-center shrink-0"
                        >
                            <i class="far fa-edit text-blue-600"></i>
                            <span id="toggleEditProfileText">{{ $hasProfileErrors ? 'Editing Enabled' : 'Edit Profile' }}</span>
                        </button>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-12 gap-6 mt-6 items-start">
                        <!-- Left Avatar Box -->
                        <div class="md:col-span-4 bg-slate-50/80 border border-slate-200/70 rounded-2xl p-6 flex flex-col items-center justify-center text-center">
                            <div id="avatarBoxPreview" class="bg-[#0f2d5e] text-white text-3xl font-bold w-24 h-24 rounded-2xl flex items-center justify-center shadow-sm overflow-hidden select-none">
                                <span id="avatarInitials" class="{{ $avatarUrl ? 'hidden' : '' }}">{{ $initials }}</span>
                                <img id="avatarImagePreview" src="{{ $avatarUrl ?? '' }}" data-original-src="{{ $avatarUrl ?? '' }}" alt="Profile Photo" class="{{ $avatarUrl ? '' : 'hidden' }} w-full h-full object-cover">
                            </div>

                            <h4 class="mt-4 text-sm font-bold text-slate-900">{{ $user->name }}</h4>
                            <p class="text-xs font-medium text-slate-500 mt-0.5">{{ $roleLabel }}</p>

                            <input
                                type="file"
                                id="profilePhotoInput"
                                name="avatar"
                                form="profileSettingsForm"
                                accept="image/jpeg,image/png,image/jpg"
                                class="hidden"
                            >
                            <div class="mt-4 flex flex-wrap items-center justify-center gap-2">
                                <button
                                    type="button"
                                    id="changePhotoBtn"
                                    class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-white border border-slate-200 hover:bg-slate-50 rounded-xl text-xs font-semibold text-slate-700 shadow-sm transition"
                                >
                                    <i class="fas fa-camera text-blue-600"></i>
                                    <span>Change Photo</span>
                                </button>

                                @if ($avatarUrl)
                                    <form
                                        method="POST"
                                        action="{{ route('settings.profile.avatar.destroy') }}"
                                        class="inline-block"
                                        onsubmit="return confirm('Remove your profile photo?')"
                                    >
                                        @csrf
                                        @method('DELETE')
                                        <button
                                            type="submit"
                                            id="removePhotoBtn"
                                            class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-white border border-rose-200 hover:bg-rose-50 rounded-xl text-xs font-semibold text-rose-600 shadow-sm transition"
                                        >
                                            <i class="far fa-trash-alt"></i>
                                            <span>Remove Photo</span>
                                        </button>
                                    </form>
                                @endif
                            </div>
                            <p id="photoStatusMsg" class="mt-2 text-[11px] text-slate-400">JPG or PNG &bull; Maximum 2 MB</p>
                            @if (!$isUsersError)
                                @error('avatar')
                                    <p class="text-red-600 text-xs mt-1 font-medium">{{ $message }}</p>
                                @enderror
                            @endif
                        </div>

                        <!-- Right Form Fields & Password Card -->
                        <div class="md:col-span-8 space-y-5">
                            <form id="profileSettingsForm" method="POST" action="{{ route('settings.profile') }}" enctype="multipart/form-data">
                                @csrf
                                @method('PUT')

                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                    <div>
                                        <label for="profile_name" class="block text-xs font-semibold text-slate-700 mb-1.5">Full Name</label>
                                        <div class="relative">
                                            <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-slate-400 pointer-events-none">
                                                <i class="far fa-user text-xs"></i>
                                            </span>
                                            <input
                                                id="profile_name"
                                                type="text"
                                                name="name"
                                                value="{{ $hasProfileErrors ? old('name', $user->name) : $user->name }}"
                                                data-original="{{ $user->name }}"
                                                {{ $hasProfileErrors ? '' : 'readonly' }}
                                                required
                                                class="profile-editable-input w-full pl-9 pr-3 py-2.5 rounded-xl border border-slate-200 text-xs sm:text-sm text-slate-800 {{ $hasProfileErrors ? 'bg-white' : 'bg-slate-50/70' }} focus:bg-white focus:border-blue-500 focus:ring-blue-500 transition"
                                            >
                                        </div>
                                        @error('name')
                                            <p class="text-red-600 text-xs mt-1">{{ $message }}</p>
                                        @enderror
                                    </div>

                                    <div>
                                        <label for="profile_email" class="block text-xs font-semibold text-slate-700 mb-1.5">Email Address</label>
                                        <div class="relative">
                                            <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-slate-400 pointer-events-none">
                                                <i class="far fa-envelope text-xs"></i>
                                            </span>
                                            <input
                                                id="profile_email"
                                                type="text"
                                                name="email"
                                                value="{{ $hasProfileErrors ? old('email', $user->email) : $user->email }}"
                                                data-original="{{ $user->email }}"
                                                {{ $hasProfileErrors ? '' : 'readonly' }}
                                                required
                                                class="profile-editable-input w-full pl-9 pr-3 py-2.5 rounded-xl border border-slate-200 text-xs sm:text-sm text-slate-800 {{ $hasProfileErrors ? 'bg-white' : 'bg-slate-50/70' }} focus:bg-white focus:border-blue-500 focus:ring-blue-500 transition"
                                            >
                                        </div>
                                        @error('email')
                                            <p class="text-red-600 text-xs mt-1">{{ $message }}</p>
                                        @enderror
                                    </div>

                                    <div>
                                        <label for="profile_role" class="block text-xs font-semibold text-slate-700 mb-1.5">Role / Position</label>
                                        <div class="relative">
                                            <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-slate-400 pointer-events-none">
                                                <i class="fas fa-user-shield text-xs"></i>
                                            </span>
                                            <input
                                                id="profile_role"
                                                type="text"
                                                value="{{ $roleLabel }}"
                                                readonly
                                                class="w-full pl-9 pr-3 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-xs sm:text-sm text-slate-600 cursor-default focus:border-slate-200 focus:ring-0"
                                            >
                                        </div>
                                    </div>

                                    <div>
                                        <label for="profile_department" class="block text-xs font-semibold text-slate-700 mb-1.5">Department</label>
                                        <div class="relative">
                                            <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-slate-400 pointer-events-none">
                                                <i class="far fa-building text-xs"></i>
                                            </span>
                                            <input
                                                id="profile_department"
                                                type="text"
                                                value="Electrical Department P611"
                                                readonly
                                                class="w-full pl-9 pr-3 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-xs sm:text-sm text-slate-600 cursor-default focus:border-slate-200 focus:ring-0"
                                            >
                                        </div>
                                    </div>
                                </div>
                            </form>

                            <!-- Password & Security Card -->
                            <div class="border border-slate-200/80 rounded-xl p-4 bg-white">
                                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                    <div class="flex items-center gap-3">
                                        <div class="w-10 h-10 rounded-xl bg-purple-50 text-purple-600 flex items-center justify-center shrink-0">
                                            <i class="fas fa-lock text-sm"></i>
                                        </div>
                                        <div>
                                            <h4 class="text-sm font-bold text-slate-900">Password &amp; Security</h4>
                                            <p class="text-xs text-slate-500">Update your administrator password</p>
                                        </div>
                                    </div>

                                    <button
                                        type="button"
                                        id="togglePasswordFormBtn"
                                        class="inline-flex items-center gap-1.5 px-3.5 py-2 border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 rounded-xl text-xs font-semibold shadow-sm transition self-start sm:self-center shrink-0"
                                    >
                                        <i class="fas fa-key text-purple-600 text-[11px]"></i>
                                        <span>Change Password</span>
                                    </button>
                                </div>

                                <!-- Inline Password Change Form -->
                                <div id="passwordFormWrapper" class="{{ $hasPasswordErrors ? '' : 'hidden' }} mt-4 pt-4 border-t border-slate-100">
                                    <form method="POST" action="{{ route('settings.password') }}" class="space-y-4">
                                        @csrf
                                        @method('PUT')

                                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                            <div>
                                                <label for="current_password" class="block text-xs font-semibold text-slate-700 mb-1">Current Password</label>
                                                <input
                                                    id="current_password"
                                                    type="password"
                                                    name="current_password"
                                                    required
                                                    autocomplete="current-password"
                                                    placeholder="••••••••"
                                                    class="w-full rounded-xl border-slate-200 text-xs sm:text-sm text-slate-800 focus:border-blue-500 focus:ring-blue-500"
                                                >
                                                @error('current_password')
                                                    <p class="text-red-600 text-xs mt-1">{{ $message }}</p>
                                                @enderror
                                            </div>

                                            <div>
                                                <label for="new_password" class="block text-xs font-semibold text-slate-700 mb-1">New Password</label>
                                                <input
                                                    id="new_password"
                                                    type="password"
                                                    name="password"
                                                    required
                                                    autocomplete="new-password"
                                                    placeholder="Min. 8 characters"
                                                    class="w-full rounded-xl border-slate-200 text-xs sm:text-sm text-slate-800 focus:border-blue-500 focus:ring-blue-500"
                                                >
                                                @error('password')
                                                    <p class="text-red-600 text-xs mt-1">{{ $message }}</p>
                                                @enderror
                                            </div>

                                            <div>
                                                <label for="password_confirmation" class="block text-xs font-semibold text-slate-700 mb-1">Confirm Password</label>
                                                <input
                                                    id="password_confirmation"
                                                    type="password"
                                                    name="password_confirmation"
                                                    required
                                                    autocomplete="new-password"
                                                    placeholder="Repeat password"
                                                    class="w-full rounded-xl border-slate-200 text-xs sm:text-sm text-slate-800 focus:border-blue-500 focus:ring-blue-500"
                                                >
                                            </div>
                                        </div>

                                        <div class="flex justify-end gap-2">
                                            <button
                                                type="button"
                                                id="closePasswordFormBtn"
                                                class="px-3.5 py-2 border border-slate-200 rounded-xl text-xs font-semibold text-slate-600 hover:bg-slate-50 transition"
                                            >
                                                Cancel
                                            </button>
                                            <button
                                                type="submit"
                                                class="px-4 py-2 bg-purple-600 hover:bg-purple-700 text-white rounded-xl text-xs font-semibold shadow-sm transition inline-flex items-center gap-1.5"
                                            >
                                                <i class="fas fa-check"></i>
                                                <span>Update Password</span>
                                            </button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Card Footer -->
                    <div class="border-t border-slate-100 pt-4 mt-6 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <p class="text-xs text-slate-400">Changes are applied to the Workshop Technical Library workspace</p>
                        <div class="flex items-center gap-2.5 self-end sm:self-auto">
                            <button
                                type="button"
                                id="cancelProfileEditBtn"
                                class="px-4 py-2 border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 rounded-xl text-xs font-semibold transition"
                            >
                                Cancel
                            </button>
                            <button
                                type="submit"
                                form="profileSettingsForm"
                                class="inline-flex items-center gap-2 px-5 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-xl text-xs font-semibold shadow-sm transition"
                            >
                                <i class="fas fa-save"></i>
                                <span>Save Changes</span>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- TAB 2: Document Settings -->
                <div data-tab-panel="documents" class="{{ $activeTab === 'documents' ? '' : 'hidden' }}">
                    <!-- Tab Header -->
                    <div class="flex items-center gap-3 pb-5 border-b border-slate-100">
                        <div class="bg-blue-50 text-blue-600 w-10 h-10 rounded-xl flex items-center justify-center shrink-0">
                            <i class="far fa-file-alt text-base"></i>
                        </div>
                        <div>
                            <h3 class="text-lg font-bold text-slate-900">Document Settings</h3>
                            <p class="text-xs text-slate-400">Configure defaults and file upload restrictions.</p>
                        </div>
                    </div>

                    <form id="documentSettingsForm" method="POST" action="{{ route('settings.documents') }}">
                        @csrf
                        @method('PUT')

                        <!-- 3 Dropdown Configuration Fields (2-Column Grid) -->
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mt-6">
                            <!-- 1. Default Document Type (top-left) -->
                            <div>
                                <label for="default_document_type" class="block text-xs font-semibold text-slate-700 mb-1.5">Default Document Type</label>
                                <div class="relative">
                                    <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-slate-400 pointer-events-none">
                                        <i class="far fa-file-alt text-xs"></i>
                                    </span>
                                    <select
                                        id="default_document_type"
                                        name="default_document_type"
                                        data-original="{{ $docSettings['default_document_type'] }}"
                                        class="doc-setting-input w-full pl-9 pr-8 py-2.5 rounded-xl border border-slate-200 bg-white text-xs sm:text-sm font-medium text-slate-800 focus:border-blue-500 focus:ring-blue-500 transition"
                                    >
                                        @foreach (['Drawing', 'Electrical Doc', 'Parts List', 'Manual'] as $docTypeOption)
                                            <option value="{{ $docTypeOption }}" {{ $selectedDocType === $docTypeOption ? 'selected' : '' }}>
                                                {{ $docTypeOption }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <p class="text-[11px] text-slate-400 mt-1.5">Pre-selected when adding a new document.</p>
                                @error('default_document_type')
                                    <p class="text-red-600 text-xs mt-1">{{ $message }}</p>
                                @enderror
                            </div>

                            <!-- 2. Maximum Upload Size (top-right) -->
                            <div>
                                <label for="max_upload_size" class="block text-xs font-semibold text-slate-700 mb-1.5">Maximum Upload Size</label>
                                <div class="relative">
                                    <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-slate-400 pointer-events-none">
                                        <i class="fas fa-hdd text-xs"></i>
                                    </span>
                                    <select
                                        id="max_upload_size"
                                        name="max_upload_size"
                                        data-original="{{ $docSettings['max_upload_size'] }}"
                                        class="doc-setting-input w-full pl-9 pr-8 py-2.5 rounded-xl border border-slate-200 bg-white text-xs sm:text-sm font-medium text-slate-800 focus:border-blue-500 focus:ring-blue-500 transition"
                                    >
                                        @foreach ([10, 25, 50] as $sizeOption)
                                            <option value="{{ $sizeOption }}" {{ $selectedMaxUploadSize === $sizeOption ? 'selected' : '' }}>
                                                {{ $sizeOption }} MB
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <p class="text-[11px] text-slate-400 mt-1.5">Maximum size for a single uploaded file.</p>
                                @error('max_upload_size')
                                    <p class="text-red-600 text-xs mt-1">{{ $message }}</p>
                                @enderror
                            </div>

                            <!-- 3. Default Document Status (bottom-left) -->
                            <div>
                                <label for="default_status" class="block text-xs font-semibold text-slate-700 mb-1.5">Default Document Status</label>
                                <div class="relative">
                                    <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-slate-400 pointer-events-none">
                                        <i class="far fa-check-circle text-xs"></i>
                                    </span>
                                    <select
                                        id="default_status"
                                        name="default_status"
                                        data-original="{{ $docSettings['default_status'] }}"
                                        class="doc-setting-input w-full pl-9 pr-8 py-2.5 rounded-xl border border-slate-200 bg-white text-xs sm:text-sm font-medium text-slate-800 focus:border-blue-500 focus:ring-blue-500 transition"
                                    >
                                        <option value="available" {{ $selectedDefaultStatus === 'available' ? 'selected' : '' }}>Available</option>
                                        <option value="unavailable" {{ $selectedDefaultStatus === 'unavailable' ? 'selected' : '' }}>Unavailable</option>
                                    </select>
                                </div>
                                <p class="text-[11px] text-slate-400 mt-1.5">Initial status assigned to new records.</p>
                                @error('default_status')
                                    <p class="text-red-600 text-xs mt-1">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        <!-- Allowed File Formats Container (3 Cards: PDF, DOCX, XLSX) -->
                        <div class="mt-6 bg-slate-50/70 border border-slate-200/80 rounded-2xl p-5">
                            <h4 class="text-xs font-bold text-slate-800">Allowed File Formats</h4>
                            <p class="text-[11px] text-slate-400 mb-4">Select the file formats users may upload.</p>

                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                                @foreach (['PDF', 'DOCX', 'XLSX'] as $format)
                                    @php $isFormatChecked = in_array($format, $selectedAllowedFormats, true); @endphp
                                    <label
                                        data-format-card="{{ $format }}"
                                        class="{{ $isFormatChecked ? 'bg-white border-2 border-blue-200 hover:border-blue-500' : 'bg-slate-50/60 border-2 border-slate-200 hover:border-blue-300 opacity-75' }} rounded-xl py-4 px-4 flex items-center justify-center gap-2.5 cursor-pointer transition shadow-sm select-none"
                                    >
                                        <input
                                            type="checkbox"
                                            name="allowed_formats[]"
                                            value="{{ $format }}"
                                            data-original-checked="{{ in_array($format, $docSettings['allowed_formats'], true) ? 'true' : 'false' }}"
                                            {{ $isFormatChecked ? 'checked' : '' }}
                                            class="sr-only format-checkbox"
                                        >
                                        <i class="far fa-file-alt text-sm {{ $isFormatChecked ? 'text-blue-600' : 'text-slate-400' }}" data-format-icon></i>
                                        <span class="text-xs font-bold {{ $isFormatChecked ? 'text-slate-800' : 'text-slate-500' }}" data-format-label>{{ $format }}</span>
                                    </label>
                                @endforeach
                            </div>
                            @error('allowed_formats')
                                <p class="text-red-600 text-xs mt-2">{{ $message }}</p>
                            @enderror
                        </div>

                        <!-- Card Footer Actions -->
                        <div class="border-t border-slate-100 pt-4 mt-6 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <p class="text-xs text-slate-400">Changes are applied to the Workshop Technical Library workspace</p>
                            <div class="flex items-center gap-2.5 self-end sm:self-auto">
                                <button
                                    type="button"
                                    id="cancelDocumentSettingsBtn"
                                    class="px-4 py-2 border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 rounded-xl text-xs font-semibold transition"
                                >
                                    Cancel
                                </button>
                                <button
                                    type="submit"
                                    class="inline-flex items-center gap-2 px-5 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-xl text-xs font-semibold shadow-sm transition"
                                >
                                    <i class="fas fa-save"></i>
                                    <span>Save Changes</span>
                                </button>
                            </div>
                        </div>
                    </form>
                </div>

                <!-- TAB 3: Rack Management -->
                <div data-tab-panel="racks" class="{{ $activeTab === 'racks' ? '' : 'hidden' }}">
                    <!-- Tab Header -->
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pb-5 border-b border-slate-100">
                        <div class="flex items-center gap-3">
                            <div class="bg-blue-50 text-blue-600 w-10 h-10 rounded-xl flex items-center justify-center shrink-0">
                                <i class="fas fa-warehouse text-base"></i>
                            </div>
                            <div>
                                <h3 class="text-lg font-bold text-slate-900">Rack Management</h3>
                                <p class="text-xs text-slate-400">Manage physical document storage locations.</p>
                            </div>
                        </div>

                        <button
                            type="button"
                            id="toggleAddRackBtn"
                            class="bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold px-4 py-2.5 rounded-xl inline-flex items-center gap-1.5 shadow-sm transition self-start sm:self-center shrink-0"
                        >
                            <i class="fas fa-plus text-[11px]"></i>
                            <span>Add New Rack</span>
                        </button>
                    </div>

                    <!-- Inline Add New Rack Form -->
                    <div id="addRackFormWrapper" class="{{ $hasRackErrors ? '' : 'hidden' }} mt-5 bg-slate-50/80 border border-slate-200/80 rounded-2xl p-5">
                        <div class="flex items-center justify-between mb-4">
                            <div>
                                <h4 class="text-xs font-bold text-slate-800 uppercase tracking-wider">Add New Rack</h4>
                                <p class="text-[11px] text-slate-400 mt-0.5">Register a new physical storage rack in the workshop library.</p>
                            </div>
                            <button type="button" id="closeAddRackBtn" class="text-slate-400 hover:text-slate-600 text-xs p-1" aria-label="Close Add Rack Form">
                                <i class="fas fa-times"></i>
                            </button>
                        </div>

                        <form id="addRackForm" method="POST" action="{{ route('settings.racks.store') }}" class="space-y-4">
                            @csrf
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label for="rack_number" class="block text-xs font-semibold text-slate-700 mb-1">Rack Number <span class="text-red-600">*</span></label>
                                    <input
                                        id="rack_number"
                                        type="text"
                                        name="rack_number"
                                        value="{{ old('rack_number') }}"
                                        placeholder="e.g. R-13"
                                        required
                                        class="rack-form-input w-full rounded-xl border-slate-200 bg-white text-xs sm:text-sm text-slate-800 focus:border-blue-500 focus:ring-blue-500"
                                    >
                                    @error('rack_number')
                                        <p class="text-red-600 text-xs mt-1">{{ $message }}</p>
                                    @enderror
                                </div>

                                <div>
                                    <label for="rack_name" class="block text-xs font-semibold text-slate-700 mb-1">Rack Name <span class="text-red-600">*</span></label>
                                    <input
                                        id="rack_name"
                                        type="text"
                                        name="rack_name"
                                        value="{{ old('rack_name') }}"
                                        placeholder="e.g. HV Substation"
                                        required
                                        class="rack-form-input w-full rounded-xl border-slate-200 bg-white text-xs sm:text-sm text-slate-800 focus:border-blue-500 focus:ring-blue-500"
                                    >
                                    @error('rack_name')
                                        <p class="text-red-600 text-xs mt-1">{{ $message }}</p>
                                    @enderror
                                </div>

                                <div>
                                    <label for="rack_description" class="block text-xs font-semibold text-slate-700 mb-1">Rack Description</label>
                                    <input
                                        id="rack_description"
                                        type="text"
                                        name="rack_description"
                                        value="{{ old('rack_description') }}"
                                        placeholder="e.g. High-voltage transformer & relay schematics"
                                        class="rack-form-input w-full rounded-xl border-slate-200 bg-white text-xs sm:text-sm text-slate-800 focus:border-blue-500 focus:ring-blue-500"
                                    >
                                    @error('rack_description')
                                        <p class="text-red-600 text-xs mt-1">{{ $message }}</p>
                                    @enderror
                                </div>

                                <div>
                                    <label for="rack_status" class="block text-xs font-semibold text-slate-700 mb-1">Status <span class="text-red-600">*</span></label>
                                    <select
                                        id="rack_status"
                                        name="rack_status"
                                        class="rack-form-input w-full rounded-xl border-slate-200 bg-white text-xs sm:text-sm text-slate-800 focus:border-blue-500 focus:ring-blue-500"
                                    >
                                        <option value="Active" {{ old('rack_status', 'Active') === 'Active' ? 'selected' : '' }}>Active</option>
                                        <option value="Maintenance" {{ old('rack_status') === 'Maintenance' ? 'selected' : '' }}>Maintenance</option>
                                    </select>
                                    @error('rack_status')
                                        <p class="text-red-600 text-xs mt-1">{{ $message }}</p>
                                    @enderror
                                </div>
                            </div>

                            <div class="flex justify-end gap-2 pt-2">
                                <button
                                    type="button"
                                    id="cancelAddRackInlineBtn"
                                    class="px-3.5 py-2 border border-slate-200 bg-white hover:bg-slate-50 rounded-xl text-xs font-semibold text-slate-600 transition"
                                >
                                    Cancel
                                </button>
                                <button
                                    type="submit"
                                    class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-xl text-xs font-semibold shadow-sm transition inline-flex items-center gap-1.5"
                                >
                                    <i class="fas fa-plus text-[11px]"></i>
                                    <span>Create Rack</span>
                                </button>
                            </div>
                        </form>
                    </div>

                    <!-- Scrollable 5-Column Racks Table -->
                    <div class="mt-6 rounded-2xl border border-slate-200/80 overflow-hidden">
                        <div class="max-h-[460px] overflow-y-auto overflow-x-auto">
                            <table class="w-full text-left border-collapse">
                                <thead class="sticky top-0 z-10 bg-slate-50/95 backdrop-blur-sm border-b border-slate-100 text-[11px] font-bold uppercase tracking-wider text-slate-400">
                                    <tr>
                                        <th class="py-3 px-4">RACK NUMBER</th>
                                        <th class="py-3 px-4">RACK NAME</th>
                                        <th class="py-3 px-4">RACK DESCRIPTION</th>
                                        <th class="py-3 px-4">STATUS</th>
                                        <th class="py-3 px-4 text-right">ACTIONS</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100 text-xs text-slate-700 bg-white">
                                    @forelse ($rackStats as $rack)
                                        <tr class="hover:bg-slate-50/70 transition">
                                            <td class="py-3.5 px-4 whitespace-nowrap">
                                                <span class="inline-flex items-center gap-1.5 bg-blue-50/90 border border-blue-200/80 text-blue-700 text-xs font-bold px-2.5 py-1 rounded-lg">
                                                    <i class="fas fa-archive text-[10px]"></i>
                                                    <span>{{ $rack['code'] }}</span>
                                                </span>
                                            </td>
                                            <td class="py-3.5 px-4 text-xs font-bold text-slate-800 whitespace-nowrap">
                                                {{ $rack['name'] }}
                                            </td>
                                            <td class="py-3.5 px-4 text-xs text-slate-500">
                                                {{ $rack['description'] }}
                                            </td>
                                            <td class="py-3.5 px-4 whitespace-nowrap">
                                                @if (($rack['status'] ?? 'Active') === 'Maintenance')
                                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-amber-50 text-amber-700 border border-amber-200/70">
                                                        <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                                                        Maintenance
                                                    </span>
                                                @else
                                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200/70">
                                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                                        Active
                                                    </span>
                                                @endif
                                            </td>
                                            <td class="py-3.5 px-4 text-right whitespace-nowrap">
                                                <form
                                                    method="POST"
                                                    action="{{ route('settings.racks.destroy', $rack['id']) }}"
                                                    class="inline-block"
                                                    onsubmit="return confirm('Delete this rack?')"
                                                >
                                                    @csrf
                                                    @method('DELETE')
                                                    <button
                                                        type="submit"
                                                        title="Delete rack {{ $rack['code'] }}"
                                                        aria-label="Delete rack {{ $rack['code'] }}"
                                                        class="w-8 h-8 rounded-lg border border-rose-200/80 bg-rose-50/50 hover:bg-rose-100 text-rose-500 inline-flex items-center justify-center transition"
                                                    >
                                                        <i class="far fa-trash-alt text-xs"></i>
                                                    </button>
                                                </form>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="5" class="py-10 px-4 text-center text-xs text-slate-400">
                                                No storage racks configured yet. Click "+ Add New Rack" to create one.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Card Footer Actions -->
                    <form id="saveRacksForm" method="POST" action="{{ route('settings.racks.save') }}" class="hidden">
                        @csrf
                        @method('PUT')
                    </form>
                    <div class="border-t border-slate-100 pt-4 mt-6 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <p class="text-xs text-slate-400">Changes are applied to the Workshop Technical Library workspace</p>
                        <div class="flex items-center gap-2.5 self-end sm:self-auto">
                            <button
                                type="button"
                                id="cancelRackFooterBtn"
                                class="px-4 py-2 border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 rounded-xl text-xs font-semibold transition"
                            >
                                Cancel
                            </button>
                            <button
                                type="button"
                                id="saveRackFooterBtn"
                                class="inline-flex items-center gap-2 px-5 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-xl text-xs font-semibold shadow-sm transition"
                            >
                                <i class="fas fa-save"></i>
                                <span>Save Changes</span>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- TAB 4: User Management -->
                <div data-tab-panel="users" class="{{ $activeTab === 'users' ? '' : 'hidden' }}">
                    <!-- Tab Header -->
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pb-5 border-b border-slate-100">
                        <div class="flex items-center gap-3">
                            <div class="bg-blue-50 text-blue-600 w-10 h-10 rounded-xl flex items-center justify-center shrink-0">
                                <i class="fas fa-users text-base"></i>
                            </div>
                            <div>
                                <h3 class="text-lg font-bold text-slate-900">User Management</h3>
                                <p class="text-xs text-slate-400">Manage user access, roles, and account status.</p>
                            </div>
                        </div>

                        @if ($isCurrentUserAdmin)
                            <button
                                type="button"
                                id="toggleAddUserBtn"
                                class="bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold px-4 py-2.5 rounded-xl inline-flex items-center gap-1.5 shadow-sm transition self-start sm:self-center shrink-0"
                            >
                                <i class="fas fa-plus text-[11px]"></i>
                                <span>Add User</span>
                            </button>
                        @else
                            <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-semibold bg-slate-100 text-slate-600 border border-slate-200 self-start sm:self-center shrink-0">
                                <i class="fas fa-lock text-[10px] text-slate-400"></i>
                                <span>View-only (Admin required)</span>
                            </span>
                        @endif
                    </div>

                    @if ($isCurrentUserAdmin)
                        <!-- Inline Add User Form -->
                        <div id="addUserFormWrapper" class="{{ $hasAddUserErrors ? '' : 'hidden' }} mt-5 bg-slate-50/80 border border-slate-200/80 rounded-2xl p-5">
                            <div class="flex items-center justify-between mb-4">
                                <div>
                                    <h4 class="text-xs font-bold text-slate-800 uppercase tracking-wider">Add New User</h4>
                                    <p class="text-[11px] text-slate-400 mt-0.5">Create a new workspace account with role and access status.</p>
                                </div>
                                <button type="button" id="closeAddUserBtn" class="text-slate-400 hover:text-slate-600 text-xs p-1" aria-label="Close Add User Form">
                                    <i class="fas fa-times"></i>
                                </button>
                            </div>

                            <form id="addUserForm" method="POST" action="{{ route('settings.users.store') }}" class="space-y-4">
                                @csrf
                                <input type="hidden" name="_settings_tab" value="users">
                                <input type="hidden" name="_user_form_mode" value="add">

                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                    <div>
                                        <label for="new_user_name" class="block text-xs font-semibold text-slate-700 mb-1">Full Name <span class="text-red-600">*</span></label>
                                        <input
                                            id="new_user_name"
                                            type="text"
                                            name="name"
                                            value="{{ $hasAddUserErrors ? old('name') : '' }}"
                                            placeholder="e.g. Budi Santoso"
                                            required
                                            class="w-full rounded-xl border-slate-200 bg-white text-xs sm:text-sm text-slate-800 focus:border-blue-500 focus:ring-blue-500"
                                        >
                                        @if ($hasAddUserErrors)
                                            @error('name')
                                                <p class="text-red-600 text-xs mt-1">{{ $message }}</p>
                                            @enderror
                                        @endif
                                    </div>

                                    <div>
                                        <label for="new_user_email" class="block text-xs font-semibold text-slate-700 mb-1">Email Address <span class="text-red-600">*</span></label>
                                        <input
                                            id="new_user_email"
                                            type="email"
                                            name="email"
                                            value="{{ $hasAddUserErrors ? old('email') : '' }}"
                                            placeholder="e.g. budi@indocement.co.id"
                                            required
                                            class="w-full rounded-xl border-slate-200 bg-white text-xs sm:text-sm text-slate-800 focus:border-blue-500 focus:ring-blue-500"
                                        >
                                        @if ($hasAddUserErrors)
                                            @error('email')
                                                <p class="text-red-600 text-xs mt-1">{{ $message }}</p>
                                            @enderror
                                        @endif
                                    </div>

                                    <div>
                                        <label for="new_user_password" class="block text-xs font-semibold text-slate-700 mb-1">Password <span class="text-red-600">*</span></label>
                                        <input
                                            id="new_user_password"
                                            type="password"
                                            name="password"
                                            placeholder="Minimum 6 characters"
                                            required
                                            class="w-full rounded-xl border-slate-200 bg-white text-xs sm:text-sm text-slate-800 focus:border-blue-500 focus:ring-blue-500"
                                        >
                                        @if ($hasAddUserErrors)
                                            @error('password')
                                                <p class="text-red-600 text-xs mt-1">{{ $message }}</p>
                                            @enderror
                                        @endif
                                    </div>

                                    <div class="grid grid-cols-2 gap-3">
                                        <div>
                                            <label for="new_user_role" class="block text-xs font-semibold text-slate-700 mb-1">Role <span class="text-red-600">*</span></label>
                                            <select
                                                id="new_user_role"
                                                name="role"
                                                class="w-full rounded-xl border-slate-200 bg-white text-xs sm:text-sm text-slate-800 focus:border-blue-500 focus:ring-blue-500"
                                            >
                                                <option value="Admin" {{ $hasAddUserErrors && in_array(old('role'), ['Admin', 'Administrator', 'admin'], true) ? 'selected' : '' }}>Admin</option>
                                                <option value="Viewer" {{ !$hasAddUserErrors || in_array(old('role', 'Viewer'), ['Viewer', 'viewer'], true) ? 'selected' : '' }}>Viewer</option>
                                            </select>
                                            @if ($hasAddUserErrors)
                                                @error('role')
                                                    <p class="text-red-600 text-xs mt-1">{{ $message }}</p>
                                                @enderror
                                            @endif
                                        </div>

                                        <div>
                                            <label for="new_user_status" class="block text-xs font-semibold text-slate-700 mb-1">Account Status <span class="text-red-600">*</span></label>
                                            <select
                                                id="new_user_status"
                                                name="status"
                                                class="w-full rounded-xl border-slate-200 bg-white text-xs sm:text-sm text-slate-800 focus:border-blue-500 focus:ring-blue-500"
                                            >
                                                <option value="Active" {{ ($hasAddUserErrors ? old('status', 'Active') : 'Active') === 'Active' ? 'selected' : '' }}>Active</option>
                                                <option value="Inactive" {{ $hasAddUserErrors && old('status') === 'Inactive' ? 'selected' : '' }}>Inactive</option>
                                            </select>
                                            @if ($hasAddUserErrors)
                                                @error('status')
                                                    <p class="text-red-600 text-xs mt-1">{{ $message }}</p>
                                                @enderror
                                            @endif
                                        </div>
                                    </div>
                                </div>

                                <div class="flex justify-end gap-2 pt-2">
                                    <button
                                        type="button"
                                        id="cancelAddUserInlineBtn"
                                        class="px-3.5 py-2 border border-slate-200 bg-white hover:bg-slate-50 rounded-xl text-xs font-semibold text-slate-600 transition"
                                    >
                                        Cancel
                                    </button>
                                    <button
                                        type="submit"
                                        class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-xl text-xs font-semibold shadow-sm transition inline-flex items-center gap-1.5"
                                    >
                                        <i class="fas fa-user-plus text-[11px]"></i>
                                        <span>Create User</span>
                                    </button>
                                </div>
                            </form>
                        </div>

                        <!-- Inline Edit User Form -->
                        <div id="editUserFormWrapper" class="{{ $hasEditUserErrors ? '' : 'hidden' }} mt-5 bg-blue-50/40 border border-blue-200/80 rounded-2xl p-5">
                            <div class="flex items-center justify-between mb-4">
                                <div>
                                    <h4 class="text-xs font-bold text-slate-800 uppercase tracking-wider">Edit User</h4>
                                    <p class="text-[11px] text-slate-500 mt-0.5">Update account details, role, and access status.</p>
                                </div>
                                <button type="button" id="closeEditUserBtn" class="text-slate-400 hover:text-slate-600 text-xs p-1" aria-label="Close Edit User Form">
                                    <i class="fas fa-times"></i>
                                </button>
                            </div>

                            <form
                                id="editUserForm"
                                method="POST"
                                action="{{ $editingUserId ? route('settings.users.update', $editingUserId) : '#' }}"
                                class="space-y-4"
                            >
                                @csrf
                                @method('PUT')
                                <input type="hidden" name="_settings_tab" value="users">
                                <input type="hidden" name="_user_form_mode" value="edit">
                                <input type="hidden" name="_editing_user_id" id="edit_user_id" value="{{ $editingUserId }}">

                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                    <div>
                                        <label for="edit_user_name" class="block text-xs font-semibold text-slate-700 mb-1">Full Name <span class="text-red-600">*</span></label>
                                        <input
                                            id="edit_user_name"
                                            type="text"
                                            name="name"
                                            value="{{ $hasEditUserErrors ? old('name') : '' }}"
                                            required
                                            class="w-full rounded-xl border-slate-200 bg-white text-xs sm:text-sm text-slate-800 focus:border-blue-500 focus:ring-blue-500"
                                        >
                                        @if ($hasEditUserErrors)
                                            @error('name')
                                                <p class="text-red-600 text-xs mt-1">{{ $message }}</p>
                                            @enderror
                                        @endif
                                    </div>

                                    <div>
                                        <label for="edit_user_email" class="block text-xs font-semibold text-slate-700 mb-1">Email Address <span class="text-red-600">*</span></label>
                                        <input
                                            id="edit_user_email"
                                            type="email"
                                            name="email"
                                            value="{{ $hasEditUserErrors ? old('email') : '' }}"
                                            required
                                            class="w-full rounded-xl border-slate-200 bg-white text-xs sm:text-sm text-slate-800 focus:border-blue-500 focus:ring-blue-500"
                                        >
                                        @if ($hasEditUserErrors)
                                            @error('email')
                                                <p class="text-red-600 text-xs mt-1">{{ $message }}</p>
                                            @enderror
                                        @endif
                                    </div>

                                    <div>
                                        <label for="edit_user_password" class="block text-xs font-semibold text-slate-700 mb-1">New Password <span class="text-slate-400 font-normal">(Optional)</span></label>
                                        <input
                                            id="edit_user_password"
                                            type="password"
                                            name="password"
                                            placeholder="Leave blank to keep current password"
                                            class="w-full rounded-xl border-slate-200 bg-white text-xs sm:text-sm text-slate-800 focus:border-blue-500 focus:ring-blue-500"
                                        >
                                        @if ($hasEditUserErrors)
                                            @error('password')
                                                <p class="text-red-600 text-xs mt-1">{{ $message }}</p>
                                            @enderror
                                        @endif
                                    </div>

                                    <div class="grid grid-cols-2 gap-3">
                                        <div>
                                            <label for="edit_user_role" class="block text-xs font-semibold text-slate-700 mb-1">Role <span class="text-red-600">*</span></label>
                                            <select
                                                id="edit_user_role"
                                                name="role"
                                                class="w-full rounded-xl border-slate-200 bg-white text-xs sm:text-sm text-slate-800 focus:border-blue-500 focus:ring-blue-500"
                                            >
                                                <option value="Admin" {{ $hasEditUserErrors && in_array(old('role'), ['Admin', 'Administrator', 'admin'], true) ? 'selected' : '' }}>Admin</option>
                                                <option value="Viewer" {{ $hasEditUserErrors && in_array(old('role'), ['Viewer', 'viewer'], true) ? 'selected' : '' }}>Viewer</option>
                                            </select>
                                            @if ($hasEditUserErrors)
                                                @error('role')
                                                    <p class="text-red-600 text-xs mt-1">{{ $message }}</p>
                                                @enderror
                                            @endif
                                        </div>

                                        <div>
                                            <label for="edit_user_status" class="block text-xs font-semibold text-slate-700 mb-1">Account Status <span class="text-red-600">*</span></label>
                                            <select
                                                id="edit_user_status"
                                                name="status"
                                                class="w-full rounded-xl border-slate-200 bg-white text-xs sm:text-sm text-slate-800 focus:border-blue-500 focus:ring-blue-500"
                                            >
                                                <option value="Active" {{ ($hasEditUserErrors ? old('status', 'Active') : 'Active') === 'Active' ? 'selected' : '' }}>Active</option>
                                                <option value="Inactive" {{ $hasEditUserErrors && old('status') === 'Inactive' ? 'selected' : '' }}>Inactive</option>
                                            </select>
                                            @if ($hasEditUserErrors)
                                                @error('status')
                                                    <p class="text-red-600 text-xs mt-1">{{ $message }}</p>
                                                @enderror
                                            @endif
                                        </div>
                                    </div>
                                </div>

                                <div class="flex justify-end gap-2 pt-2">
                                    <button
                                        type="button"
                                        id="cancelEditUserInlineBtn"
                                        class="px-3.5 py-2 border border-slate-200 bg-white hover:bg-slate-50 rounded-xl text-xs font-semibold text-slate-600 transition"
                                    >
                                        Cancel
                                    </button>
                                    <button
                                        type="submit"
                                        class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-xl text-xs font-semibold shadow-sm transition inline-flex items-center gap-1.5"
                                    >
                                        <i class="fas fa-save text-[11px]"></i>
                                        <span>Update User</span>
                                    </button>
                                </div>
                            </form>
                        </div>
                    @endif

                    <!-- Clean 5-Column Users Table -->
                    <div class="mt-6 rounded-2xl border border-slate-200/80 overflow-hidden">
                        <div class="overflow-x-auto">
                            <table class="w-full text-left border-collapse">
                                <thead class="bg-slate-50/70 border-b border-slate-100 text-[11px] font-bold uppercase tracking-wider text-slate-400">
                                    <tr>
                                        <th class="py-3 px-4">USER NAME</th>
                                        <th class="py-3 px-4">EMAIL</th>
                                        <th class="py-3 px-4">ROLE</th>
                                        <th class="py-3 px-4">ACCOUNT STATUS</th>
                                        <th class="py-3 px-4 text-right">ACTIONS</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100 text-xs text-slate-700 bg-white">
                                    @forelse ($users as $listedUser)
                                        @php
                                            $uInitials = strtoupper(substr(trim((string) $listedUser->name), 0, 2) ?: 'US');
                                            $rawRole = strtolower(trim((string) ($listedUser->role ?? 'viewer')));
                                            $displayRole = in_array($rawRole, ['admin', 'administrator'], true) ? 'Admin' : 'Viewer';
                                            $accountStatus = $listedUser->status ?? ($userStatuses[(string) $listedUser->id] ?? 'Active');
                                            $isActiveAccount = strtolower((string) $accountStatus) !== 'inactive';
                                            $normalizedStatus = $isActiveAccount ? 'Active' : 'Inactive';
                                            $isSelf = (int) auth()->id() === (int) $listedUser->id;
                                        @endphp
                                        <tr class="hover:bg-slate-50/70 transition">
                                            <td class="py-3.5 px-4 whitespace-nowrap">
                                                <div class="flex items-center gap-3">
                                                    <span class="w-8 h-8 rounded-lg bg-[#1d4ed8] text-white text-xs font-bold flex items-center justify-center uppercase overflow-hidden shrink-0">
                                                        @if ($listedUser->avatar_url)
                                                            <img src="{{ $listedUser->avatar_url }}" alt="{{ $listedUser->name }}" class="w-full h-full object-cover">
                                                        @else
                                                            {{ $uInitials }}
                                                        @endif
                                                    </span>
                                                    <span class="text-xs font-bold text-slate-800">{{ $listedUser->name }}</span>
                                                </div>
                                            </td>
                                            <td class="py-3.5 px-4 text-xs text-slate-500 whitespace-nowrap">
                                                {{ $listedUser->email }}
                                            </td>
                                            <td class="py-3.5 px-4 whitespace-nowrap">
                                                <span class="bg-purple-50 text-purple-700 border border-purple-200/70 text-[11px] font-semibold px-2.5 py-1 rounded-full inline-block">
                                                    {{ $displayRole }}
                                                </span>
                                            </td>
                                            <td class="py-3.5 px-4 whitespace-nowrap">
                                                @if ($isActiveAccount)
                                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200/70">
                                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                                        Active
                                                    </span>
                                                @else
                                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-slate-100 text-slate-500 border border-slate-200/80">
                                                        <span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span>
                                                        Inactive
                                                    </span>
                                                @endif
                                            </td>
                                            <td class="py-3.5 px-4 text-right whitespace-nowrap">
                                                @if (!$isCurrentUserAdmin)
                                                    <span class="text-[11px] font-medium text-slate-400">Read-only</span>
                                                @else
                                                    <div class="inline-flex items-center justify-end gap-1.5">
                                                        <button
                                                            type="button"
                                                            title="Edit user {{ $listedUser->name }}"
                                                            aria-label="Edit user {{ $listedUser->name }}"
                                                            data-user-id="{{ $listedUser->id }}"
                                                            data-user-name="{{ $listedUser->name }}"
                                                            data-user-email="{{ $listedUser->email }}"
                                                            data-user-role="{{ $displayRole }}"
                                                            data-user-status="{{ $normalizedStatus }}"
                                                            data-update-url="{{ route('settings.users.update', $listedUser) }}"
                                                            class="edit-user-btn w-8 h-8 rounded-lg border border-blue-200/80 bg-blue-50/50 hover:bg-blue-100 text-blue-600 inline-flex items-center justify-center transition"
                                                        >
                                                            <i class="far fa-edit text-xs"></i>
                                                        </button>

                                                        @if (!$isSelf)
                                                            <form
                                                                method="POST"
                                                                action="{{ route('settings.users.destroy', $listedUser) }}"
                                                                class="inline-block"
                                                                onsubmit="return confirm('Delete this user?')"
                                                            >
                                                                @csrf
                                                                @method('DELETE')
                                                                <button
                                                                    type="submit"
                                                                    title="Delete user {{ $listedUser->name }}"
                                                                    aria-label="Delete user {{ $listedUser->name }}"
                                                                    class="w-8 h-8 rounded-lg border border-rose-200/80 bg-rose-50/50 hover:bg-rose-100 text-rose-500 inline-flex items-center justify-center transition"
                                                                >
                                                                    <i class="far fa-trash-alt text-xs"></i>
                                                                </button>
                                                            </form>
                                                        @endif
                                                    </div>
                                                @endif
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="5" class="py-10 px-4 text-center text-xs text-slate-400">
                                                No users found.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Card Footer Actions -->
                    @if ($isCurrentUserAdmin)
                        <form id="saveUsersForm" method="POST" action="{{ route('settings.users.save') }}" class="hidden">
                            @csrf
                            @method('PUT')
                        </form>
                        <div class="border-t border-slate-100 pt-4 mt-6 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <p class="text-xs text-slate-400">Changes are applied to the Workshop Technical Library workspace</p>
                            <div class="flex items-center gap-2.5 self-end sm:self-auto">
                                <button
                                    type="button"
                                    id="cancelUserFooterBtn"
                                    class="px-4 py-2 border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 rounded-xl text-xs font-semibold transition"
                                >
                                    Cancel
                                </button>
                                <button
                                    type="button"
                                    id="saveUserFooterBtn"
                                    class="inline-flex items-center gap-2 px-5 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-xl text-xs font-semibold shadow-sm transition"
                                >
                                    <i class="fas fa-save"></i>
                                    <span>Save Changes</span>
                                </button>
                            </div>
                        </div>
                    @else
                        <div class="border-t border-slate-100 pt-4 mt-6 flex items-center justify-between">
                            <p class="text-xs text-slate-400">Viewer accounts have read-only access to User Management. Contact an Administrator to make changes.</p>
                        </div>
                    @endif
                </div>

                <!-- TAB 5: System Preferences -->
                <div data-tab-panel="preferences" class="{{ $activeTab === 'preferences' ? '' : 'hidden' }}">
                    <!-- Tab Header -->
                    <div class="flex items-center gap-3 pb-5 border-b border-slate-100">
                        <div class="bg-blue-50 text-blue-600 w-10 h-10 rounded-xl flex items-center justify-center shrink-0">
                            <i class="fas fa-sliders-h text-base"></i>
                        </div>
                        <div>
                            <h3 class="text-lg font-bold text-slate-900">System Preferences</h3>
                            <p class="text-xs text-slate-400">Set localization and notification behavior.</p>
                        </div>
                    </div>

                    <form id="systemPreferencesForm" method="POST" action="{{ route('settings.preferences') }}">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="_settings_tab" value="preferences">

                        <!-- Localization Dropdowns (2-Column Grid) -->
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mt-6">
                            <!-- Date Format (left) -->
                            <div>
                                <label for="pref_date_format" class="block text-xs font-semibold text-slate-700 mb-1.5">Date Format</label>
                                <div class="relative">
                                    <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-slate-400 pointer-events-none">
                                        <i class="far fa-calendar-alt text-xs"></i>
                                    </span>
                                    <select
                                        id="pref_date_format"
                                        name="date_format"
                                        data-original="{{ $sysPrefs['date_format'] }}"
                                        class="pref-select-input w-full pl-9 pr-8 py-2.5 rounded-xl border border-slate-200 bg-white text-xs sm:text-sm font-medium text-slate-800 focus:border-blue-500 focus:ring-blue-500 transition"
                                    >
                                        @foreach (['DD MMM YYYY', 'YYYY-MM-DD', 'DD/MM/YYYY', 'MM/DD/YYYY'] as $dateFmtOption)
                                            <option value="{{ $dateFmtOption }}" {{ $selectedDateFormat === $dateFmtOption ? 'selected' : '' }}>
                                                {{ $dateFmtOption }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                @error('date_format')
                                    <p class="text-red-600 text-xs mt-1">{{ $message }}</p>
                                @enderror
                            </div>

                            <!-- Language (right) -->
                            <div>
                                <label for="pref_language" class="block text-xs font-semibold text-slate-700 mb-1.5">Language</label>
                                <div class="relative">
                                    <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-slate-400 pointer-events-none">
                                        <i class="fas fa-globe text-xs"></i>
                                    </span>
                                    <select
                                        id="pref_language"
                                        name="language"
                                        data-original="{{ $sysPrefs['language'] }}"
                                        class="pref-select-input w-full pl-9 pr-8 py-2.5 rounded-xl border border-slate-200 bg-white text-xs sm:text-sm font-medium text-slate-800 focus:border-blue-500 focus:ring-blue-500 transition"
                                    >
                                        @foreach (['English', 'Bahasa Indonesia'] as $langOption)
                                            <option value="{{ $langOption }}" {{ $selectedLanguage === $langOption ? 'selected' : '' }}>
                                                {{ $langOption }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                @error('language')
                                    <p class="text-red-600 text-xs mt-1">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        <!-- Notification Preferences Card -->
                        <div class="mt-6 border border-slate-200/80 rounded-2xl overflow-hidden bg-white">
                            <!-- Card Top Header -->
                            <div class="bg-slate-50/80 border-b border-slate-200/80 px-5 py-4 flex items-center gap-3">
                                <div class="text-blue-600 w-5 h-5 flex items-center justify-center shrink-0">
                                    <i class="far fa-bell text-base"></i>
                                </div>
                                <div>
                                    <h4 class="text-xs font-bold text-slate-800">Notification Preferences</h4>
                                    <p class="text-[11px] text-slate-400">Choose which system events should notify you.</p>
                                </div>
                            </div>

                            <!-- 3 Toggle Switch Rows -->
                            @php
                                $notificationRows = [
                                    [
                                        'name' => 'email_notifications',
                                        'title' => 'Email Notifications',
                                        'subtitle' => 'Receive important updates by email.',
                                        'checked' => $emailNotificationsOn,
                                        'original' => (bool) $sysPrefs['email_notifications'],
                                    ],
                                    [
                                        'name' => 'document_activity_alerts',
                                        'title' => 'Document Activity Alerts',
                                        'subtitle' => 'Notify when documents are added or revised.',
                                        'checked' => $docAlertsOn,
                                        'original' => (bool) $sysPrefs['document_activity_alerts'],
                                    ],
                                    [
                                        'name' => 'rack_status_alerts',
                                        'title' => 'Rack Status Alerts',
                                        'subtitle' => 'Notify when a rack requires attention.',
                                        'checked' => $rackAlertsOn,
                                        'original' => (bool) $sysPrefs['rack_status_alerts'],
                                    ],
                                ];
                            @endphp

                            <div class="divide-y divide-slate-100">
                                @foreach ($notificationRows as $row)
                                    <label class="px-5 py-4 flex items-center justify-between gap-4 cursor-pointer hover:bg-slate-50/50 transition">
                                        <div>
                                            <div class="text-xs sm:text-sm font-bold text-slate-800">{{ $row['title'] }}</div>
                                            <div class="text-[11px] sm:text-xs text-slate-400 mt-0.5">{{ $row['subtitle'] }}</div>
                                        </div>

                                        <span class="relative inline-flex items-center shrink-0">
                                            <input
                                                type="checkbox"
                                                name="{{ $row['name'] }}"
                                                value="1"
                                                data-original-checked="{{ $row['original'] ? 'true' : 'false' }}"
                                                {{ $row['checked'] ? 'checked' : '' }}
                                                class="sr-only pref-switch-input"
                                            >
                                            <span
                                                data-switch-track
                                                class="w-11 h-6 rounded-full transition-colors duration-200 relative inline-flex items-center p-0.5 {{ $row['checked'] ? 'bg-blue-600' : 'bg-slate-200' }}"
                                            >
                                                <span
                                                    data-switch-thumb
                                                    class="w-5 h-5 bg-white rounded-full shadow-sm transform transition duration-200 {{ $row['checked'] ? 'translate-x-5' : 'translate-x-0' }}"
                                                ></span>
                                            </span>
                                        </span>
                                    </label>
                                @endforeach
                            </div>
                        </div>

                        <!-- Card Footer Actions -->
                        <div class="border-t border-slate-100 pt-4 mt-8 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <p class="text-xs text-slate-400">Changes are applied to the Workshop Technical Library workspace</p>
                            <div class="flex items-center gap-2.5 self-end sm:self-auto">
                                <button
                                    type="button"
                                    id="cancelPreferencesBtn"
                                    class="px-4 py-2 border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 rounded-xl text-xs font-semibold transition"
                                >
                                    Cancel
                                </button>
                                <button
                                    type="submit"
                                    class="inline-flex items-center gap-2 px-5 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-xl text-xs font-semibold shadow-sm transition"
                                >
                                    <i class="fas fa-save"></i>
                                    <span>Save Changes</span>
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    // 1. Tab Switching
    const tabButtons = document.querySelectorAll('[data-tab-btn]');
    const tabPanels = document.querySelectorAll('[data-tab-panel]');

    function activateTab(tabId) {
        tabPanels.forEach(function (panel) {
            panel.classList.toggle('hidden', panel.getAttribute('data-tab-panel') !== tabId);
        });

        tabButtons.forEach(function (btn) {
            const id = btn.getAttribute('data-tab-btn');
            const isSelected = id === tabId;
            const iconBox = btn.querySelector('[data-tab-icon]');
            const chevron = btn.querySelector('[data-tab-chevron]');

            btn.className = 'w-full flex items-center justify-between gap-2.5 p-2.5 rounded-xl border text-left transition ' + (
                isSelected
                    ? 'bg-blue-50/80 border-blue-200 text-blue-700'
                    : 'border-transparent text-slate-600 hover:bg-slate-50'
            );

            if (iconBox) {
                iconBox.className = 'w-9 h-9 rounded-xl flex items-center justify-center text-xs shrink-0 transition ' + (
                    isSelected ? 'bg-blue-600 text-white shadow-sm' : 'bg-slate-100 text-slate-500'
                );
            }

            if (chevron) {
                chevron.className = 'fas fa-chevron-right text-[10px] shrink-0 transition ' + (
                    isSelected ? 'text-blue-600' : 'text-slate-300'
                );
            }
        });
    }

    tabButtons.forEach(function (btn) {
        btn.addEventListener('click', function () {
            activateTab(btn.getAttribute('data-tab-btn'));
        });
    });

    // 2. Profile Edit Toggle & Cancel
    const editBtn = document.getElementById('toggleEditProfileBtn');
    const editBtnText = document.getElementById('toggleEditProfileText');
    const cancelBtn = document.getElementById('cancelProfileEditBtn');
    const editableInputs = document.querySelectorAll('.profile-editable-input');
    let isEditingProfile = {{ $hasProfileErrors ? 'true' : 'false' }};

    function setProfileEditing(editing) {
        isEditingProfile = editing;
        editableInputs.forEach(function (input) {
            input.readOnly = !editing;
            input.classList.toggle('bg-white', editing);
            input.classList.toggle('bg-slate-50/70', !editing);
        });
        if (editBtnText) {
            editBtnText.textContent = editing ? 'Editing Enabled' : 'Edit Profile';
        }
        if (editing && editableInputs.length) {
            editableInputs[0].focus();
        }
    }

    if (editBtn) {
        editBtn.addEventListener('click', function () {
            setProfileEditing(!isEditingProfile);
        });
    }

    if (cancelBtn) {
        cancelBtn.addEventListener('click', function () {
            editableInputs.forEach(function (input) {
                const orig = input.getAttribute('data-original');
                if (orig !== null) {
                    input.value = orig;
                }
            });
            if (photoInput) {
                photoInput.value = '';
            }
            if (avatarImagePreview && avatarInitials) {
                const origSrc = avatarImagePreview.getAttribute('data-original-src') || '';
                if (origSrc) {
                    avatarImagePreview.src = origSrc;
                    avatarImagePreview.classList.remove('hidden');
                    avatarInitials.classList.add('hidden');
                } else {
                    avatarImagePreview.src = '';
                    avatarImagePreview.classList.add('hidden');
                    avatarInitials.classList.remove('hidden');
                }
            }
            if (photoStatusMsg) {
                photoStatusMsg.textContent = 'JPG or PNG • Maximum 2 MB';
                photoStatusMsg.className = 'mt-2 text-[11px] text-slate-400';
            }
            setProfileEditing(false);
        });
    }

    // 3. Inline Password Change Form Toggle
    const togglePwdBtn = document.getElementById('togglePasswordFormBtn');
    const closePwdBtn = document.getElementById('closePasswordFormBtn');
    const pwdWrapper = document.getElementById('passwordFormWrapper');

    if (togglePwdBtn && pwdWrapper) {
        togglePwdBtn.addEventListener('click', function () {
            pwdWrapper.classList.toggle('hidden');
        });
    }

    if (closePwdBtn && pwdWrapper) {
        closePwdBtn.addEventListener('click', function () {
            pwdWrapper.classList.add('hidden');
        });
    }

    // 4. Avatar Photo Preview (JPG/PNG <= 2 MB)
    const changePhotoBtn = document.getElementById('changePhotoBtn');
    const photoInput = document.getElementById('profilePhotoInput');
    const avatarInitials = document.getElementById('avatarInitials');
    const avatarImagePreview = document.getElementById('avatarImagePreview');
    const photoStatusMsg = document.getElementById('photoStatusMsg');

    if (changePhotoBtn && photoInput) {
        changePhotoBtn.addEventListener('click', function () {
            photoInput.click();
        });

        photoInput.addEventListener('change', function () {
            if (!photoInput.files || !photoInput.files[0]) return;
            const file = photoInput.files[0];

            if (!['image/jpeg', 'image/png'].includes(file.type)) {
                if (photoStatusMsg) {
                    photoStatusMsg.textContent = 'Invalid format. Please choose JPG or PNG.';
                    photoStatusMsg.className = 'mt-2 text-[11px] text-red-600 font-semibold';
                }
                photoInput.value = '';
                return;
            }

            if (file.size > 2 * 1024 * 1024) {
                if (photoStatusMsg) {
                    photoStatusMsg.textContent = 'File exceeds 2 MB limit.';
                    photoStatusMsg.className = 'mt-2 text-[11px] text-red-600 font-semibold';
                }
                photoInput.value = '';
                return;
            }

            const reader = new FileReader();
            reader.onload = function (e) {
                if (avatarImagePreview && avatarInitials) {
                    avatarImagePreview.src = e.target.result;
                    avatarImagePreview.classList.remove('hidden');
                    avatarInitials.classList.add('hidden');
                }
                if (photoStatusMsg) {
                    photoStatusMsg.textContent = file.name + ' selected — click Save Changes to save.';
                    photoStatusMsg.className = 'mt-2 text-[11px] text-emerald-600 font-semibold';
                }
            };
            reader.readAsDataURL(file);
        });
    }

    // 5. Loading states on Sync & Clear Cache forms
    const syncForm = document.getElementById('syncSheetsForm');
    const syncBtn = document.getElementById('syncSheetsBtn');
    const syncIcon = document.getElementById('syncSheetsIcon');
    const syncText = document.getElementById('syncSheetsText');

    if (syncForm && syncBtn) {
        syncForm.addEventListener('submit', function () {
            syncBtn.disabled = true;
            if (syncIcon) syncIcon.className = 'fas fa-spinner fa-spin';
            if (syncText) syncText.textContent = 'Syncing with Google Sheets...';
        });
    }

    const cacheForm = document.getElementById('clearCacheForm');
    const cacheBtn = document.getElementById('clearCacheBtn');
    const cacheIcon = document.getElementById('clearCacheIcon');
    const cacheText = document.getElementById('clearCacheText');

    if (cacheForm && cacheBtn) {
        cacheForm.addEventListener('submit', function () {
            cacheBtn.disabled = true;
            if (cacheIcon) cacheIcon.className = 'fas fa-spinner fa-spin';
            if (cacheText) cacheText.textContent = 'Clearing Cache...';
        });
    }

    // 6. Document Settings: Allowed File Formats toggle cards & Cancel reset
    const formatCheckboxes = document.querySelectorAll('.format-checkbox');
    const cancelDocSettingsBtn = document.getElementById('cancelDocumentSettingsBtn');
    const docSettingInputs = document.querySelectorAll('.doc-setting-input');

    function syncFormatCardVisual(checkbox) {
        const card = checkbox.closest('[data-format-card]');
        if (!card) return;
        const icon = card.querySelector('[data-format-icon]');
        const label = card.querySelector('[data-format-label]');
        const checked = checkbox.checked;

        card.className = (checked
            ? 'bg-white border-2 border-blue-200 hover:border-blue-500'
            : 'bg-slate-50/60 border-2 border-slate-200 hover:border-blue-300 opacity-75'
        ) + ' rounded-xl py-4 px-4 flex items-center justify-center gap-2.5 cursor-pointer transition shadow-sm select-none';

        if (icon) {
            icon.className = 'far fa-file-alt text-sm ' + (checked ? 'text-blue-600' : 'text-slate-400');
        }
        if (label) {
            label.className = 'text-xs font-bold ' + (checked ? 'text-slate-800' : 'text-slate-500');
        }
    }

    formatCheckboxes.forEach(function (checkbox) {
        syncFormatCardVisual(checkbox);
        checkbox.addEventListener('change', function () {
            syncFormatCardVisual(checkbox);
        });
    });

    if (cancelDocSettingsBtn) {
        cancelDocSettingsBtn.addEventListener('click', function () {
            docSettingInputs.forEach(function (input) {
                const orig = input.getAttribute('data-original');
                if (orig !== null) {
                    input.value = orig;
                }
            });
            formatCheckboxes.forEach(function (checkbox) {
                const origChecked = checkbox.getAttribute('data-original-checked') === 'true';
                checkbox.checked = origChecked;
                syncFormatCardVisual(checkbox);
            });
        });
    }

    // 7. Rack Management: Inline Add Rack toggle & footer buttons
    const toggleAddRackBtn = document.getElementById('toggleAddRackBtn');
    const closeAddRackBtn = document.getElementById('closeAddRackBtn');
    const cancelAddRackInlineBtn = document.getElementById('cancelAddRackInlineBtn');
    const addRackFormWrapper = document.getElementById('addRackFormWrapper');
    const addRackForm = document.getElementById('addRackForm');
    const saveRacksForm = document.getElementById('saveRacksForm');
    const cancelRackFooterBtn = document.getElementById('cancelRackFooterBtn');
    const saveRackFooterBtn = document.getElementById('saveRackFooterBtn');

    function closeAddRackPanel() {
        if (addRackFormWrapper) {
            addRackFormWrapper.classList.add('hidden');
        }
        if (addRackForm) {
            addRackForm.reset();
        }
    }

    if (toggleAddRackBtn && addRackFormWrapper) {
        toggleAddRackBtn.addEventListener('click', function () {
            addRackFormWrapper.classList.toggle('hidden');
            if (!addRackFormWrapper.classList.contains('hidden')) {
                const rackNumberInput = document.getElementById('rack_number');
                if (rackNumberInput) rackNumberInput.focus();
            }
        });
    }

    if (closeAddRackBtn) {
        closeAddRackBtn.addEventListener('click', closeAddRackPanel);
    }

    if (cancelAddRackInlineBtn) {
        cancelAddRackInlineBtn.addEventListener('click', closeAddRackPanel);
    }

    if (cancelRackFooterBtn) {
        cancelRackFooterBtn.addEventListener('click', closeAddRackPanel);
    }

    if (saveRackFooterBtn) {
        saveRackFooterBtn.addEventListener('click', function () {
            if (addRackFormWrapper && !addRackFormWrapper.classList.contains('hidden') && addRackForm) {
                if (addRackForm.requestSubmit) {
                    addRackForm.requestSubmit();
                } else {
                    addRackForm.submit();
                }
                return;
            }
            if (saveRacksForm) {
                saveRacksForm.submit();
            }
        });
    }

    // 8. User Management: Inline Add & Edit User toggles + footer buttons
    const toggleAddUserBtn = document.getElementById('toggleAddUserBtn');
    const closeAddUserBtn = document.getElementById('closeAddUserBtn');
    const cancelAddUserInlineBtn = document.getElementById('cancelAddUserInlineBtn');
    const addUserFormWrapper = document.getElementById('addUserFormWrapper');
    const addUserForm = document.getElementById('addUserForm');

    const editUserFormWrapper = document.getElementById('editUserFormWrapper');
    const editUserForm = document.getElementById('editUserForm');
    const closeEditUserBtn = document.getElementById('closeEditUserBtn');
    const cancelEditUserInlineBtn = document.getElementById('cancelEditUserInlineBtn');
    const editUserIdInput = document.getElementById('edit_user_id');
    const editUserNameInput = document.getElementById('edit_user_name');
    const editUserEmailInput = document.getElementById('edit_user_email');
    const editUserPasswordInput = document.getElementById('edit_user_password');
    const editUserRoleSelect = document.getElementById('edit_user_role');
    const editUserStatusSelect = document.getElementById('edit_user_status');
    const editUserButtons = document.querySelectorAll('.edit-user-btn');

    const saveUsersForm = document.getElementById('saveUsersForm');
    const cancelUserFooterBtn = document.getElementById('cancelUserFooterBtn');
    const saveUserFooterBtn = document.getElementById('saveUserFooterBtn');

    function closeAddUserPanel() {
        if (addUserFormWrapper) {
            addUserFormWrapper.classList.add('hidden');
        }
        if (addUserForm) {
            addUserForm.reset();
        }
    }

    function closeEditUserPanel() {
        if (editUserFormWrapper) {
            editUserFormWrapper.classList.add('hidden');
        }
        if (editUserForm) {
            editUserForm.reset();
        }
    }

    if (toggleAddUserBtn && addUserFormWrapper) {
        toggleAddUserBtn.addEventListener('click', function () {
            closeEditUserPanel();
            addUserFormWrapper.classList.toggle('hidden');
            if (!addUserFormWrapper.classList.contains('hidden')) {
                const newUserNameInput = document.getElementById('new_user_name');
                if (newUserNameInput) newUserNameInput.focus();
            }
        });
    }

    editUserButtons.forEach(function (btn) {
        btn.addEventListener('click', function () {
            closeAddUserPanel();
            if (!editUserFormWrapper || !editUserForm) return;

            editUserForm.action = btn.getAttribute('data-update-url') || '#';
            if (editUserIdInput) editUserIdInput.value = btn.getAttribute('data-user-id') || '';
            if (editUserNameInput) editUserNameInput.value = btn.getAttribute('data-user-name') || '';
            if (editUserEmailInput) editUserEmailInput.value = btn.getAttribute('data-user-email') || '';
            if (editUserPasswordInput) editUserPasswordInput.value = '';
            if (editUserRoleSelect) editUserRoleSelect.value = btn.getAttribute('data-user-role') || 'Viewer';
            if (editUserStatusSelect) editUserStatusSelect.value = btn.getAttribute('data-user-status') || 'Active';

            editUserFormWrapper.classList.remove('hidden');
            if (editUserNameInput) editUserNameInput.focus();
        });
    });

    if (closeAddUserBtn) {
        closeAddUserBtn.addEventListener('click', closeAddUserPanel);
    }

    if (cancelAddUserInlineBtn) {
        cancelAddUserInlineBtn.addEventListener('click', closeAddUserPanel);
    }

    if (closeEditUserBtn) {
        closeEditUserBtn.addEventListener('click', closeEditUserPanel);
    }

    if (cancelEditUserInlineBtn) {
        cancelEditUserInlineBtn.addEventListener('click', closeEditUserPanel);
    }

    if (cancelUserFooterBtn) {
        cancelUserFooterBtn.addEventListener('click', function () {
            closeAddUserPanel();
            closeEditUserPanel();
        });
    }

    if (saveUserFooterBtn) {
        saveUserFooterBtn.addEventListener('click', function () {
            if (editUserFormWrapper && !editUserFormWrapper.classList.contains('hidden') && editUserForm) {
                if (editUserForm.requestSubmit) {
                    editUserForm.requestSubmit();
                } else {
                    editUserForm.submit();
                }
                return;
            }
            if (addUserFormWrapper && !addUserFormWrapper.classList.contains('hidden') && addUserForm) {
                if (addUserForm.requestSubmit) {
                    addUserForm.requestSubmit();
                } else {
                    addUserForm.submit();
                }
                return;
            }
            if (saveUsersForm) {
                saveUsersForm.submit();
            }
        });
    }

    // 9. System Preferences: Pill toggle switches & Cancel reset
    const prefSwitchInputs = document.querySelectorAll('.pref-switch-input');
    const prefSelectInputs = document.querySelectorAll('.pref-select-input');
    const cancelPreferencesBtn = document.getElementById('cancelPreferencesBtn');

    function syncSwitchVisual(checkbox) {
        const wrapper = checkbox.closest('label');
        if (!wrapper) return;
        const track = wrapper.querySelector('[data-switch-track]');
        const thumb = wrapper.querySelector('[data-switch-thumb]');
        const checked = checkbox.checked;

        if (track) {
            track.className = 'w-11 h-6 rounded-full transition-colors duration-200 relative inline-flex items-center p-0.5 ' + (
                checked ? 'bg-blue-600' : 'bg-slate-200'
            );
        }
        if (thumb) {
            thumb.className = 'w-5 h-5 bg-white rounded-full shadow-sm transform transition duration-200 ' + (
                checked ? 'translate-x-5' : 'translate-x-0'
            );
        }
    }

    prefSwitchInputs.forEach(function (checkbox) {
        syncSwitchVisual(checkbox);
        checkbox.addEventListener('change', function () {
            syncSwitchVisual(checkbox);
        });
    });

    if (cancelPreferencesBtn) {
        cancelPreferencesBtn.addEventListener('click', function () {
            prefSelectInputs.forEach(function (select) {
                const orig = select.getAttribute('data-original');
                if (orig !== null) {
                    select.value = orig;
                }
            });
            prefSwitchInputs.forEach(function (checkbox) {
                const origChecked = checkbox.getAttribute('data-original-checked') === 'true';
                checkbox.checked = origChecked;
                syncSwitchVisual(checkbox);
            });
        });
    }
});
</script>
@endsection
