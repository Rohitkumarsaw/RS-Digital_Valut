<?php
require_once __DIR__ . '/config/db.php';
$siteTitle = getSiteTitle($pdo);
?>
<!DOCTYPE html>
<html lang="en" class="dark" data-panel="user">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($siteTitle) ?> — Social & Dev Backup Hub</title>
    <link rel="icon" type="image/svg+xml" href="assets/favicon.svg">
    <script>window.VAULT_PANEL = "user";</script>
    <script src="assets/js/theme.js?v=3"></script>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = { darkMode: 'class' };
    </script>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="bg-mesh min-h-screen w-full flex flex-col has-dock">

    <!-- Clean Floating Rounded Header -->
    <div class="sticky top-3 z-30 w-full px-3 sm:px-6 lg:px-10">
        <header class="glass-nav w-full rounded-full px-4 sm:px-6 h-14 sm:h-16 flex items-center justify-between gap-2 sm:gap-3">
            <div class="flex items-center gap-2.5 sm:gap-3 min-w-0">
                <div class="w-8 h-8 sm:w-9 sm:h-9 rounded-full accent-gradient flex items-center justify-center font-bold text-xs sm:text-sm text-slate-950 shrink-0">
                    RV
                </div>
                <div class="truncate">
                    <h1 class="text-sm sm:text-lg font-bold text-adaptive-primary tracking-tight truncate"><?= htmlspecialchars($siteTitle) ?></h1>
                    <p class="text-[11px] text-adaptive-muted hidden md:block">Public Vault & Recovery Checklist</p>
                </div>
            </div>

            <div class="flex items-center gap-1.5 sm:gap-2.5 shrink-0">
                <!-- 14-Color Theme Picker -->
                <div class="relative" id="colorPickerWrap">
                    <button type="button" onclick="toggleColorPicker()" title="Choose Accent Color (14 Themes)" class="px-2.5 sm:px-3 py-1.5 sm:py-2 rounded-full text-xs sm:text-sm font-medium glass-card text-adaptive-primary flex items-center gap-1.5 transition">
                        <span id="activeColorDot" class="w-3 h-3 rounded-full border border-white/50" style="background-color: #22d3ee;"></span>
                        <span class="hidden sm:inline">Colors</span>
                    </button>
                    <div id="colorPickerPopover" class="hidden absolute right-0 mt-2.5 w-64 sm:w-72 z-50 glass-nav rounded-3xl p-3 shadow-2xl">
                        <p class="text-[11px] font-semibold text-adaptive-muted uppercase tracking-wider px-2 mb-2">14 Liquid Glass Themes</p>
                        <div id="colorSwatchGrid" class="grid grid-cols-2 gap-1 max-h-64 overflow-y-auto"></div>
                    </div>
                </div>

                <!-- Light/Dark Switch -->
                <button onclick="toggleTheme()" title="Switch Light/Dark Theme" class="px-3 py-1.5 sm:py-2 rounded-full text-xs sm:text-sm font-medium glass-card text-adaptive-primary flex items-center gap-1.5 transition">
                    <span id="themeIcon">☀️</span>
                    <span id="themeLabel" class="hidden md:inline">Light</span>
                </button>

                <button id="recoveryBtn" onclick="toggleRecoveryMode()" class="hidden md:inline-flex px-4 py-2 rounded-full text-sm font-medium glass-card text-adaptive-primary transition">
                    Recovery Checklist
                </button>
                <a href="admin/login.php" class="hidden md:inline-flex px-5 py-2 rounded-full text-sm font-semibold accent-gradient text-slate-950 hover:opacity-95 transition">
                    Admin
                </a>
            </div>
        </header>
    </div>

    <!-- Full-Width Main Container -->
    <main class="flex-1 w-full px-4 sm:px-6 lg:px-10 py-5 sm:py-8">

        <!-- Recovery Mode Banner -->
        <div id="recoveryBanner" class="hidden mb-6 glass-card border-emerald-500/40 rounded-2xl p-4 sm:p-5 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3">
            <div>
                <h2 class="text-sm font-semibold text-emerald-700 dark:text-emerald-300">New Account Recovery Mode Active</h2>
                <p class="text-xs text-adaptive-secondary mt-0.5">Nayi ID se ek-ek karke follow/subscribe karein aur Done par tick lagate jayein. Progress auto-save ho rahi hai.</p>
            </div>
            <div class="flex items-center gap-3 w-full sm:w-auto justify-between sm:justify-end">
                <span id="recoveryProgress" class="text-xs font-mono px-3 py-1 rounded-full bg-emerald-500/20 text-emerald-800 dark:text-emerald-200 border border-emerald-500/35">0 / 0 Re-followed</span>
                <button onclick="resetRecoveryProgress()" class="text-xs text-adaptive-muted hover:text-red-500 underline">Reset</button>
            </div>
        </div>

        <!-- Search, Custom Liquid Glass Category Dropdown & Stats Bar -->
        <div class="flex flex-col md:flex-row items-stretch md:items-center justify-between gap-3 mb-6 w-full">
            <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5 flex-1">
                <input type="text" id="searchInput" placeholder="Search YouTube channels, GitHub repos, Instagram handles..." class="glass-input flex-1 pl-5 pr-4 py-3 rounded-full text-sm placeholder-slate-400 focus:outline-none transition">

                <div class="relative sm:w-60" id="userCatDropdownWrap">
                    <button type="button" id="userCatTrigger" onclick="toggleUserCatMenu()" class="glass-input w-full px-4 py-3 rounded-full text-xs sm:text-sm font-medium flex items-center justify-between gap-2 transition">
                        <span id="userCatSelectedText" class="truncate">All Categories</span>
                        <svg id="userCatArrow" class="w-4 h-4 text-adaptive-muted transition-transform duration-200 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                    </button>
                    <div id="userCatMenu" class="hidden absolute left-0 right-0 mt-2 z-40 glass-nav rounded-2xl p-1.5 shadow-2xl max-h-64 overflow-y-auto"></div>
                </div>
            </div>

            <div class="flex items-center justify-between md:justify-end gap-3 shrink-0">
                <span id="totalCount" class="text-xs sm:text-sm text-adaptive-secondary font-medium glass-card px-4 py-2.5 rounded-full">Loading...</span>
            </div>
        </div>

        <!-- Cards Grid -->
        <div id="itemsGrid" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4 sm:gap-5 w-full">
            <div class="col-span-full text-center py-12 text-adaptive-muted text-sm">Loading vault items...</div>
        </div>

    </main>

    <!-- Premium Liquid Glass Floating Footer -->
    <footer class="w-full px-4 sm:px-6 lg:px-10 pt-2 pb-6">
        <div class="glass-card rounded-3xl p-5 sm:p-6 relative overflow-hidden">
            <div class="absolute inset-x-10 top-0 h-px opacity-80" style="background: linear-gradient(90deg, transparent, var(--accent-primary), var(--accent-secondary), transparent);"></div>
            <div class="flex flex-col md:flex-row items-start md:items-center justify-between gap-4">
                <div class="flex items-center gap-3">
                    <div class="w-9 h-9 rounded-2xl accent-gradient flex items-center justify-center font-bold text-xs text-slate-950 shrink-0">
                        RV
                    </div>
                    <div>
                        <div class="flex items-center gap-2 flex-wrap">
                            <span class="text-sm font-bold text-adaptive-primary"><?= htmlspecialchars($siteTitle) ?></span>
                            <span class="inline-flex items-center gap-1.5 text-[11px] px-2.5 py-0.5 rounded-full bg-emerald-500/15 text-emerald-700 dark:text-emerald-300 border border-emerald-500/30 font-medium">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
                                Vault Active
                            </span>
                        </div>
                        <p class="text-xs text-adaptive-muted mt-0.5">Social & Dev Backup Hub • Instant Account Recovery Directory</p>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2 w-full md:w-auto justify-between md:justify-end">
                    <div class="flex items-center gap-2 flex-wrap">
                        <button type="button" onclick="toggleRecoveryMode()" class="btn-subtle px-3.5 py-1.5 rounded-full text-xs font-medium transition">
                            Recovery Mode
                        </button>
                        <a href="admin/login.php" class="btn-subtle px-3.5 py-1.5 rounded-full text-xs font-medium accent-text transition">
                            Admin Portal ↗
                        </a>
                    </div>
                    <button type="button" onclick="window.scrollTo({top: 0, behavior: 'smooth'})" class="px-3.5 py-1.5 rounded-full text-xs font-semibold accent-gradient text-slate-950 hover:opacity-95 transition">
                        ↑ Top
                    </button>
                </div>
            </div>

            <div class="mt-4 pt-3.5 border-t border-adaptive flex flex-col sm:flex-row items-center justify-between gap-2 text-[11px] text-adaptive-muted">
                <span>© <?= date('Y') ?> <?= htmlspecialchars($siteTitle) ?> • Read-Only Public Directory</span>
                <span>14 Liquid Glass Themes • Zero-Clutter Recovery</span>
            </div>
        </div>
    </footer>

    <!-- Mobile iOS Floating Rounded Glass Bottom Dock -->
    <nav class="md:hidden fixed bottom-3 left-3 right-3 z-40">
        <div class="ios-dock max-w-md mx-auto rounded-full p-1.5 grid grid-cols-4 gap-1 items-center">
            <button id="dockHome" onclick="setDockActive('dockHome'); window.scrollTo({top: 0, behavior: 'smooth'});" class="dock-item active flex flex-col items-center justify-center py-1.5 px-2 rounded-full">
                <svg class="w-5 h-5 mb-0.5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 10.5L12 3l9 7.5V20a1 1 0 01-1 1h-5v-6H9v6H4a1 1 0 01-1-1v-9.5z"/></svg>
                <span class="text-[10px] font-medium">Vault</span>
            </button>
            <button id="dockSearch" onclick="setDockActive('dockSearch'); document.getElementById('searchInput').focus(); document.getElementById('searchInput').scrollIntoView({behavior: 'smooth', block: 'center'});" class="dock-item flex flex-col items-center justify-center py-1.5 px-2 rounded-full">
                <svg class="w-5 h-5 mb-0.5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path stroke-linecap="round" d="M20 20l-3.5-3.5"/></svg>
                <span class="text-[10px] font-medium">Search</span>
            </button>
            <button id="dockChecklist" onclick="toggleRecoveryMode(); setDockActive(recoveryMode ? 'dockChecklist' : 'dockHome');" class="dock-item flex flex-col items-center justify-center py-1.5 px-2 rounded-full">
                <svg class="w-5 h-5 mb-0.5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 5a2 2 0 012-2h10a2 2 0 012 2v16l-7-4-7 4V5z"/></svg>
                <span class="text-[10px] font-medium">Checklist</span>
            </button>
            <a href="admin/login.php" class="dock-item flex flex-col items-center justify-center py-1.5 px-2 rounded-full">
                <svg class="w-5 h-5 mb-0.5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path stroke-linecap="round" d="M4 20c1.5-4 5-6 8-6s6.5 2 8 6"/></svg>
                <span class="text-[10px] font-medium">Admin</span>
            </a>
        </div>
    </nav>

    <!-- Liquid Glass Toast -->
    <div id="toast" class="fixed bottom-5 right-5 z-50 px-4 py-3 rounded-2xl glass-card text-xs sm:text-sm shadow-2xl opacity-0 translate-y-2 pointer-events-none"></div>

    <script src="assets/js/user.js"></script>
    <script>
        function setDockActive(id) {
            document.querySelectorAll('.dock-item').forEach(el => el.classList.remove('active'));
            const target = document.getElementById(id);
            if (target) target.classList.add('active');
        }
    </script>
</body>
</html>
