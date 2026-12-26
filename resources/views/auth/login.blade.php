<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>Sign In - Library Electrical P611</title>

    <link rel="icon" type="image/png" href="{{ asset('images/Logo_Indocement.png') }}?v=3">
    <link rel="shortcut icon" type="image/png" href="{{ asset('images/Logo_Indocement.png') }}?v=3">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
        }

        @keyframes alertFadeIn {
            from {
                opacity: 0;
                transform: translateY(-4px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes pillarTextFade {
            from {
                opacity: 0;
                transform: translateY(4px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .alert-enter {
            animation: alertFadeIn 0.2s ease-out both;
        }

        .pillar-text-animate {
            animation: pillarTextFade 0.25s ease-out both;
        }

        input[type="password"]::-ms-reveal,
        input[type="password"]::-ms-clear {
            display: none !important;
        }
        
/* Aturan default (Desktop & HP): tampilkan panel gambar */
.wtl-login-aside {
    display: flex !important;
}

/* Khusus tampilan HP (lebar < 1024px) — meniru proporsi drasbp611 */
@media (max-width: 1023px) {
.wtl-login-aside {
        height: 530px !important;
        min-height: 530px !important;
        max-height: 530px !important;
        padding-top: 280px !important;
        padding-bottom: 12px !important;
        justify-content: flex-end !important;
    }
    .wtl-login-aside h1 {
        font-size: 30px !important;
        line-height: 1.15 !important;
    }
    /* Kunci tinggi teks deskripsi setara 3 baris agar judul tidak naik turun */
    .wtl-login-aside p {
        min-height: 4.5em !important;
    }
    .wtl-login-aside img[alt*="Indocement"] {
        height: 40px !important;
    }
/* Rapikan ruang kosong di area form login pada HP */
    aside.wtl-login-aside + main {
        min-height: auto !important;
    }
    aside.wtl-login-aside + main > div.flex-1 {
        padding-top: 2rem !important;
        padding-bottom: 2.5rem !important;
        align-items: flex-start !important;
    }
}
        
    </style>
</head>

<body class="min-h-screen bg-white text-slate-900 antialiased">
    <div class="min-h-screen w-full flex flex-col lg:flex-row">
        <!-- LEFT PANEL (58%): Workshop Facility & Bottom-Aligned System Identity -->
        <aside class="wtl-login-aside lg:flex lg:w-[58%] relative flex-col justify-end overflow-hidden bg-[#0B2447] text-white">
            <!-- Full-Bleed Workshop P611 Photo -->
            <img
                src="{{ asset('images/workshop-electrical-p611.jpg') }}?v=4"
                alt="Workshop Electrical Department P611"
                class="absolute inset-0 w-full h-full object-cover object-center"
            >
            <!-- Directional Gradient Overlay: Clear Top/Middle for Building Sign, Dark Bottom for Text -->
            <div
                class="absolute inset-0"
                style="background: linear-gradient(to top, rgba(7, 25, 51, 0.96) 0%, rgba(11, 36, 71, 0.85) 38%, rgba(11, 36, 71, 0.2) 70%);"
                aria-hidden="true"
            ></div>

            <!-- Top-Left Flush Logo Tab -->
            <div class="absolute top-0 left-0 z-10 bg-white rounded-br-2xl px-5 py-3.5 shadow-md">
                <img
                    src="{{ asset('images/logo-indocement-sidebar.png') }}?v=1"
                    alt="Logo Indocement Tiga Roda"
                    class="h-14 w-auto object-contain block"
                >
            </div>

            <!-- Bottom-Left: Typographic Contrast & Tactile Pillar Tabs -->
            <div class="relative z-10 px-10 xl:px-14 pb-12 max-w-2xl">
                <div class="flex items-center gap-3 mb-3">
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-md bg-[#F59E0B] text-[#071933] text-xs font-extrabold tracking-wider uppercase shadow-sm">
                        P611
                    </span>
                    <span class="text-xs font-semibold tracking-widest uppercase text-white/80">
                        Electrical Department
                    </span>
                </div>

                <h1 class="text-4xl lg:text-5xl xl:text-6xl font-extrabold tracking-tight leading-[1.08] text-white">
                    <span class="block">Workshop</span>
                    <span class="block">Technical Library</span>
                </h1>

                <!-- Tactile Interactive Pillar Strip (Auto-Cycle 3.5s + Hover/Click) -->
                <div class="mt-6 max-w-md" id="pillarSection">
                    <div
                        id="pillarStrip"
                        class="inline-flex items-center gap-1.5 text-xs tracking-widest uppercase"
                    >
                        <button
                            type="button"
                            data-pillar-idx="0"
                            class="pillar-tab px-3 py-1.5 rounded-lg transition-all duration-200 cursor-pointer focus:outline-none bg-white/15 backdrop-blur-md text-white font-semibold border border-white/25 shadow-sm"
                        >FIND</button>
                        <span class="text-white/40 select-none px-0.5">|</span>
                        <button
                            type="button"
                            data-pillar-idx="1"
                            class="pillar-tab px-3 py-1.5 rounded-lg transition-all duration-200 cursor-pointer focus:outline-none text-slate-200 hover:text-white hover:bg-white/10 font-medium border border-transparent"
                        >ACCESS</button>
                        <span class="text-white/40 select-none px-0.5">|</span>
                        <button
                            type="button"
                            data-pillar-idx="2"
                            class="pillar-tab px-3 py-1.5 rounded-lg transition-all duration-200 cursor-pointer focus:outline-none text-slate-200 hover:text-white hover:bg-white/10 font-medium border border-transparent"
                        >USE</button>
                    </div>

                    <div class="mt-3.5 w-fit max-w-md">
                        <p
                            id="pillarText"
                            class="text-sm leading-relaxed text-slate-100 min-h-[2.75rem] pillar-text-animate"
                        >
                            Cari manual teknis, wiring diagram, dan dokumen vendor berdasarkan nomor atau kata kunci.
                        </p>

                        <!-- Amber Accent Line Matching Text Width -->
                        <div class="w-full h-1 rounded-full bg-[#F59E0B] mt-4" aria-hidden="true"></div>
                    </div>
                </div>
            </div>
        </aside>

        <!-- RIGHT PANEL (42%): Precision Login Form -->
        <main class="w-full lg:w-[42%] flex flex-col min-h-screen bg-white">
            <!-- Top 3-Color Dashboard Accent Bar (#1D4ED8 -> #10B981 -> #F59E0B) -->
            <div class="h-1.5 w-full flex shrink-0" aria-hidden="true">
                <div class="flex-1 bg-[#1D4ED8]"></div>
                <div class="flex-1 bg-[#10B981]"></div>
                <div class="flex-1 bg-[#F59E0B]"></div>
            </div>

            <!-- Compact Mobile Brand Strip (< lg) -->
            <div style="display: none !important;" class="lg:hidden flex items-center justify-between px-6 py-4 bg-[#0B2447] text-white">
                <div class="flex items-center gap-3">
                    <div class="bg-white rounded-lg p-1.5 shrink-0">
                        <img
                            src="{{ asset('images/logo-indocement-sidebar.png') }}?v=1"
                            alt="Logo Indocement Tiga Roda"
                            class="h-8 w-auto object-contain"
                        >
                    </div>
                    <div>
                        <div class="text-sm font-extrabold leading-tight">Workshop Technical Library</div>
                        <div class="text-[10px] font-semibold tracking-wider text-sky-300 uppercase">P611 &bull; Electrical Dept</div>
                    </div>
                </div>
            </div>

            <!-- Form Area Centered Vertically -->
            <div class="flex-1 flex items-center justify-center py-10">
                <div class="max-w-md w-full mx-auto px-8">
                    <!-- Header (Focused Directly on Main Title) -->
                    <div>
                        <h2 class="text-3xl font-extrabold tracking-tight text-[#0F172A]">
                            Library Electrical P611
                        </h2>
                        <p class="text-sm text-slate-500 mt-1.5 mb-8">
                            Sign in to access technical documents, rack locations, and digital files.
                        </p>
                    </div>

                    <!-- Session Status -->
                    @if (session('status'))
                        <div class="alert-enter mb-5 bg-blue-50 border border-blue-200 text-blue-700 text-xs font-medium rounded-lg p-3 flex items-start gap-2.5">
                            <i class="fas fa-info-circle mt-0.5 shrink-0 text-[#1D4ED8]"></i>
                            <span>{{ session('status') }}</span>
                        </div>
                    @endif

                    <!-- Clean Validation Error Alert -->
                    @if ($errors->any())
                        <div class="alert-enter mb-5 bg-rose-50 border border-rose-200 text-rose-700 text-xs font-medium rounded-lg p-3 flex items-start gap-2.5" role="alert">
                            <i class="fas fa-exclamation-circle mt-0.5 shrink-0 text-rose-600"></i>
                            <div class="space-y-1">
                                @foreach ($errors->all() as $error)
                                    <div>{{ $error }}</div>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    <form id="loginForm" method="POST" action="{{ route('login') }}" class="space-y-5">
                        @csrf

                        <!-- Username -->
                        <div>
                            <label for="username" class="block text-xs font-semibold text-slate-700 mb-1.5">
                                Username
                            </label>
                            <div class="group relative flex items-center rounded-lg border {{ $errors->has('username') ? 'border-rose-400 bg-rose-50/30' : 'border-slate-300 bg-slate-50' }} focus-within:bg-white focus-within:border-[#1D4ED8] focus-within:ring-2 focus-within:ring-[#1D4ED8]/15 transition-all">
                                <span class="pl-3.5 text-slate-400 group-focus-within:text-[#1D4ED8] transition-colors pointer-events-none">
                                    <i class="far fa-user text-sm"></i>
                                </span>
                                <input
                                    id="username"
                                    type="text"
                                    name="username"
                                    value="{{ old('username') }}"
                                    required
                                    autofocus
                                    autocomplete="username"
                                    placeholder="Enter your username"
                                    class="w-full bg-transparent border-0 py-2.5 pl-3 pr-9 text-sm font-medium text-slate-900 placeholder-slate-400 focus:ring-0 focus:outline-none"
                                >
                                <button
                                    type="button"
                                    id="clearUsernameBtn"
                                    aria-label="Clear username"
                                    class="{{ old('username') ? '' : 'hidden' }} absolute right-2.5 w-6 h-6 rounded-md text-slate-400 hover:text-slate-700 hover:bg-slate-200/70 inline-flex items-center justify-center text-sm font-bold transition-colors"
                                >
                                    &times;
                                </button>
                            </div>
                        </div>

                        <!-- Password -->
                        <div>
                            <label for="password" class="block text-xs font-semibold text-slate-700 mb-1.5">
                                Password
                            </label>
                            <div class="group relative flex items-center rounded-lg border {{ $errors->has('password') ? 'border-rose-400 bg-rose-50/30' : 'border-slate-300 bg-slate-50' }} focus-within:bg-white focus-within:border-[#1D4ED8] focus-within:ring-2 focus-within:ring-[#1D4ED8]/15 transition-all">
                                <span class="pl-3.5 text-slate-400 group-focus-within:text-[#1D4ED8] transition-colors pointer-events-none">
                                    <i class="fas fa-lock text-sm"></i>
                                </span>
                                <input
                                    id="password"
                                    type="password"
                                    name="password"
                                    required
                                    autocomplete="current-password"
                                    placeholder="Enter your password"
                                    class="w-full bg-transparent border-0 py-2.5 pl-3 pr-10 text-sm font-medium text-slate-900 placeholder-slate-400 focus:ring-0 focus:outline-none"
                                >
                                <button
                                    type="button"
                                    id="togglePasswordBtn"
                                    aria-label="Show or hide password"
                                    class="absolute right-2.5 w-7 h-7 rounded-md text-slate-400 hover:text-[#1D4ED8] hover:bg-slate-200/60 inline-flex items-center justify-center transition-colors"
                                >
                                    <i id="togglePasswordIcon" class="far fa-eye-slash text-sm"></i>
                                </button>
                            </div>
                            <p
                                id="capsLockWarning"
                                class="hidden mt-1.5 text-[11px] font-semibold text-amber-600 flex items-center gap-1.5"
                            >
                                <i class="fas fa-exclamation-triangle text-[10px]"></i>
                                <span>Caps Lock aktif</span>
                            </p>
                        </div>

                        <!-- Submit Button -->
                        <div class="mt-6">
                            <button
                                id="signInBtn"
                                type="submit"
                                class="bg-[#1D4ED8] hover:bg-[#1E40AF] active:scale-[0.99] transition-all text-white font-semibold py-2.5 rounded-lg w-full shadow-sm inline-flex items-center justify-center gap-2 text-sm disabled:opacity-75 disabled:cursor-not-allowed"
                            >
                                <i id="signInSpinner" class="fas fa-circle-notch fa-spin hidden text-xs"></i>
                                <span id="signInBtnText">Sign In</span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </main>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const usernameInput = document.getElementById('username');
            const clearUsernameBtn = document.getElementById('clearUsernameBtn');
            const passwordInput = document.getElementById('password');
            const togglePasswordBtn = document.getElementById('togglePasswordBtn');
            const togglePasswordIcon = document.getElementById('togglePasswordIcon');
            const capsLockWarning = document.getElementById('capsLockWarning');
            const loginForm = document.getElementById('loginForm');
            const signInBtn = document.getElementById('signInBtn');
            const signInSpinner = document.getElementById('signInSpinner');
            const signInBtnText = document.getElementById('signInBtnText');

            // Tactile Interactive Pillar Strip (3.5s Auto-Cycle + Hover/Click)
            const pillarTabs = Array.from(document.querySelectorAll('.pillar-tab'));
            const pillarText = document.getElementById('pillarText');
            const pillarSection = document.getElementById('pillarSection');

            const pillarDescriptions = [
                'Cari manual teknis, wiring diagram, dan dokumen vendor berdasarkan nomor atau kata kunci.',
                'Pantau status ketersediaan dokumen fisik serta titik lokasi rak penyimpanan secara akurat.',
                'Unduh salinan digital PDF, DOCX, maupun XLSX siap pakai langsung dari sistem.',
            ];

            if (pillarTabs.length && pillarText) {
                let currentPillarIdx = 0;
                let autoCycleTimer = null;
                let isPaused = false;

                const activeTabClasses = ['bg-white/15', 'backdrop-blur-md', 'text-white', 'font-semibold', 'border-white/25', 'shadow-sm'];
                const inactiveTabClasses = ['text-slate-200', 'hover:text-white', 'hover:bg-white/10', 'font-medium', 'border-transparent'];

                function setPillar(idx) {
                    currentPillarIdx = idx % pillarDescriptions.length;

                    pillarTabs.forEach(function (tab, i) {
                        const isActive = i === currentPillarIdx;
                        tab.classList.remove(...(isActive ? inactiveTabClasses : activeTabClasses));
                        tab.classList.add(...(isActive ? activeTabClasses : inactiveTabClasses));
                    });

                    pillarText.textContent = pillarDescriptions[currentPillarIdx];
                    pillarText.classList.remove('pillar-text-animate');
                    void pillarText.offsetWidth;
                    pillarText.classList.add('pillar-text-animate');
                }

                function startAutoCycle() {
                    if (autoCycleTimer) clearInterval(autoCycleTimer);
                    autoCycleTimer = window.setInterval(function () {
                        if (!isPaused) {
                            setPillar((currentPillarIdx + 1) % pillarDescriptions.length);
                        }
                    }, 3500);
                }

                pillarTabs.forEach(function (tab) {
                    const idx = parseInt(tab.getAttribute('data-pillar-idx') || '0', 10);

                    tab.addEventListener('mouseenter', function () {
                        isPaused = true;
                        setPillar(idx);
                    });

                    tab.addEventListener('click', function () {
                        isPaused = false;
                        setPillar(idx);
                        startAutoCycle();
                    });
                });

                if (pillarSection) {
                    pillarSection.addEventListener('mouseleave', function () {
                        isPaused = false;
                        startAutoCycle();
                    });
                }

                startAutoCycle();
            }

            // Quick clear username button
            if (usernameInput && clearUsernameBtn) {
                const syncClearButton = function () {
                    clearUsernameBtn.classList.toggle('hidden', usernameInput.value.length === 0);
                };

                syncClearButton();
                usernameInput.addEventListener('input', syncClearButton);
                clearUsernameBtn.addEventListener('click', function () {
                    usernameInput.value = '';
                    syncClearButton();
                    usernameInput.focus();
                });
            }

            // Show / hide password toggle
            if (togglePasswordBtn && passwordInput && togglePasswordIcon) {
                togglePasswordBtn.addEventListener('click', function () {
                    const isHidden = passwordInput.type === 'password';
                    passwordInput.type = isHidden ? 'text' : 'password';
                    togglePasswordIcon.classList.toggle('fa-eye-slash', !isHidden);
                    togglePasswordIcon.classList.toggle('fa-eye', isHidden);
                });
            }

            // Caps Lock detection
            function updateCapsLockState(event) {
                if (!capsLockWarning || typeof event.getModifierState !== 'function') {
                    return;
                }
                const isCapsOn = event.getModifierState('CapsLock');
                capsLockWarning.classList.toggle('hidden', !isCapsOn);
            }

            [usernameInput, passwordInput].forEach(function (input) {
                if (!input) return;
                input.addEventListener('keydown', updateCapsLockState);
                input.addEventListener('keyup', updateCapsLockState);
            });

            // Submit loading state & double-submit prevention
            if (loginForm && signInBtn) {
                loginForm.addEventListener('submit', function () {
                    signInBtn.disabled = true;
                    if (signInSpinner) {
                        signInSpinner.classList.remove('hidden');
                    }
                    if (signInBtnText) {
                        signInBtnText.textContent = 'Memverifikasi akses...';
                    }
                });
            }
        });

        // Reload fresh CSRF token if browser restores login page from bfcache
        window.addEventListener('pageshow', function (event) {
            if (event.persisted) {
                window.location.reload();
            }
        });
    </script>
</body>

</html>
