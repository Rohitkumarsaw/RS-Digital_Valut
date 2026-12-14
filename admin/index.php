<?php
require_once __DIR__ . '/../config/db.php';
requireAdmin();
$siteTitle = getSiteTitle($pdo);
?>
<!DOCTYPE html>
<html lang="en" class="dark" data-panel="admin">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard — <?= htmlspecialchars($siteTitle) ?></title>
    <link rel="icon" type="image/svg+xml" href="../assets/favicon.svg">
    <script>window.VAULT_PANEL = "admin";</script>
    <script src="../assets/js/theme.js?v=3"></script>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = { darkMode: 'class' };
    </script>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body class="bg-mesh min-h-screen w-full flex flex-col has-dock">

    <!-- Clean Floating Rounded Header -->
    <div class="sticky top-3 z-30 w-full px-3 sm:px-6 lg:px-10">
        <header class="glass-nav w-full rounded-full px-4 sm:px-6 h-14 sm:h-16 flex items-center justify-between gap-2">
            <div class="flex items-center gap-2.5 min-w-0">
                <div class="w-8 h-8 sm:w-9 sm:h-9 rounded-full accent-gradient flex items-center justify-center font-bold text-xs sm:text-sm text-slate-950 shrink-0">
                    RV
                </div>
                <div class="truncate">
                    <h1 class="text-sm sm:text-base font-bold text-adaptive-primary truncate"><?= htmlspecialchars($siteTitle) ?> <span class="text-xs font-normal accent-text">Admin</span></h1>
                </div>
            </div>

            <div class="flex items-center gap-1.5 sm:gap-2">
                <!-- 14-Color Theme Picker -->
                <div class="relative" id="colorPickerWrap">
                    <button type="button" onclick="toggleColorPicker()" title="Choose Accent Color (14 Themes)" class="px-2.5 sm:px-3 py-1.5 rounded-full text-xs font-medium glass-card text-adaptive-primary flex items-center gap-1.5 transition">
                        <span id="activeColorDot" class="w-3 h-3 rounded-full border border-white/50" style="background-color: #22d3ee;"></span>
                        <span class="hidden sm:inline">Colors</span>
                    </button>
                    <div id="colorPickerPopover" class="hidden absolute right-0 mt-2.5 w-64 sm:w-72 z-50 glass-nav rounded-3xl p-3 shadow-2xl">
                        <p class="text-[11px] font-semibold text-adaptive-muted uppercase tracking-wider px-2 mb-2">14 Liquid Glass Themes</p>
                        <div id="colorSwatchGrid" class="grid grid-cols-2 gap-1 max-h-64 overflow-y-auto"></div>
                    </div>
                </div>

                <button onclick="toggleTheme()" class="px-2.5 sm:px-3 py-1.5 rounded-full text-xs font-medium glass-card text-adaptive-primary flex items-center gap-1 transition">
                    <span id="themeIcon">☀️</span>
                    <span id="themeLabel" class="hidden md:inline">Light</span>
                </button>
                <a href="../index.php" target="_blank" class="px-3 py-1.5 rounded-full text-xs font-medium glass-card accent-text transition">
                    User ↗
                </a>
                <a href="import_export.php" class="hidden md:inline-flex px-3 py-1.5 rounded-full text-xs font-medium glass-card text-adaptive-primary transition">
                    Import/Backup
                </a>
                <a href="settings.php" class="hidden md:inline-flex px-3 py-1.5 rounded-full text-xs font-medium glass-card text-adaptive-primary transition">
                    Settings
                </a>
                <a href="logout.php" class="hidden md:inline-flex px-3 py-1.5 rounded-full text-xs font-medium bg-red-500/15 text-red-600 dark:text-red-300 border border-red-500/30 hover:bg-red-500/25 transition">
                    Logout
                </a>
            </div>
        </header>
    </div>

    <!-- Full-Width Main Content -->
    <main class="flex-1 w-full px-4 sm:px-6 lg:px-10 py-5 sm:py-8">

        <!-- 4 Responsive Stats Cards -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-5 mb-6">
            <div class="glass-card rounded-2xl p-4 sm:p-5">
                <p class="text-xs text-adaptive-muted">Total Saved Items</p>
                <p id="statTotal" class="text-2xl sm:text-3xl font-bold text-adaptive-primary mt-1">0</p>
            </div>
            <div class="glass-card rounded-2xl p-4 sm:p-5">
                <p class="text-xs text-adaptive-muted">Public Links</p>
                <p id="statPublic" class="text-2xl sm:text-3xl font-bold text-emerald-600 dark:text-emerald-400 mt-1">0</p>
            </div>
            <div class="glass-card rounded-2xl p-4 sm:p-5">
                <p class="text-xs text-adaptive-muted">Private Vault</p>
                <p id="statPrivate" class="text-2xl sm:text-3xl font-bold text-purple-600 dark:text-purple-400 mt-1">0</p>
            </div>
            <div class="glass-card rounded-2xl p-4 sm:p-5">
                <p class="text-xs text-adaptive-muted">Locked / Flagged IDs</p>
                <p id="statLocked" class="text-2xl sm:text-3xl font-bold text-red-600 dark:text-red-400 mt-1">0</p>
            </div>
        </div>

        <!-- Action Bar -->
        <div class="flex flex-col xl:flex-row items-stretch xl:items-center justify-between gap-3 mb-6">
            <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5 flex-1">
                <input type="text" id="adminSearchInput" placeholder="Search title, URL, linked email, or notes..." class="glass-input flex-1 px-5 py-3 rounded-full text-sm placeholder-slate-400 focus:outline-none transition">

                <div class="grid grid-cols-2 sm:flex items-center gap-2.5">
                    <div class="relative sm:w-52" id="adminCatDropdownWrap">
                        <button type="button" onclick="toggleAdminMenu('adminCatMenu', 'adminCatArrow')" class="glass-input w-full px-4 py-3 rounded-full text-xs sm:text-sm font-medium flex items-center justify-between gap-2 transition">
                            <span id="adminCatSelectedText" class="truncate">All Categories</span>
                            <svg id="adminCatArrow" class="w-4 h-4 text-adaptive-muted transition-transform duration-200 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                        </button>
                        <div id="adminCatMenu" class="hidden absolute left-0 right-0 mt-2 z-40 glass-nav rounded-2xl p-1.5 shadow-2xl max-h-64 overflow-y-auto"></div>
                    </div>

                    <div class="relative sm:w-44" id="adminStatusDropdownWrap">
                        <button type="button" onclick="toggleAdminMenu('adminStatusMenu', 'adminStatusArrow')" class="glass-input w-full px-4 py-3 rounded-full text-xs sm:text-sm font-medium flex items-center justify-between gap-2 transition">
                            <span id="adminStatusSelectedText" class="truncate">All Status</span>
                            <svg id="adminStatusArrow" class="w-4 h-4 text-adaptive-muted transition-transform duration-200 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                        </button>
                        <div id="adminStatusMenu" class="hidden absolute right-0 left-0 mt-2 z-40 glass-nav rounded-2xl p-1.5 shadow-2xl">
                            <button type="button" onclick="setAdminStatus('all', 'All Status')" class="w-full text-left px-3.5 py-2 rounded-xl text-xs sm:text-sm text-adaptive-primary hover:bg-black/5 dark:hover:bg-white/10">All Status</button>
                            <button type="button" onclick="setAdminStatus('public', 'Public Only')" class="w-full text-left px-3.5 py-2 rounded-xl text-xs sm:text-sm text-emerald-600 dark:text-emerald-300 hover:bg-black/5 dark:hover:bg-white/10 mt-0.5">Public Only</button>
                            <button type="button" onclick="setAdminStatus('private', 'Private Only')" class="w-full text-left px-3.5 py-2 rounded-xl text-xs sm:text-sm text-purple-600 dark:text-purple-300 hover:bg-black/5 dark:hover:bg-white/10 mt-0.5">Private Only</button>
                            <button type="button" onclick="setAdminStatus('Locked', 'Locked IDs')" class="w-full text-left px-3.5 py-2 rounded-xl text-xs sm:text-sm text-red-600 dark:text-red-300 hover:bg-black/5 dark:hover:bg-white/10 mt-0.5">Locked IDs</button>
                            <button type="button" onclick="setAdminStatus('Migrated', 'Migrated IDs')" class="w-full text-left px-3.5 py-2 rounded-xl text-xs sm:text-sm text-amber-600 dark:text-amber-300 hover:bg-black/5 dark:hover:bg-white/10 mt-0.5">Migrated IDs</button>
                        </div>
                    </div>
                </div>
            </div>

            <div class="flex items-center gap-2 flex-wrap justify-between sm:justify-end shrink-0">
                <button id="dupToggleBtn" onclick="toggleDuplicateFilter()" class="px-3.5 py-2.5 rounded-full text-xs sm:text-sm font-medium glass-card text-adaptive-primary transition">
                    🔍 Duplicates (<span id="dupCountBadge">0</span>)
                </button>
                <button type="button" onclick="openExportModal()" class="px-3.5 py-2.5 rounded-full text-xs sm:text-sm font-medium glass-card text-adaptive-primary transition">📤 Export</button>
                <button id="selectModeBtn" onclick="toggleSelectMode()" class="px-3.5 py-2.5 rounded-full text-xs sm:text-sm font-medium glass-card text-adaptive-primary transition">
                    ☑️ Select
                </button>
                <button onclick="openAddModal()" class="hidden md:inline-flex px-5 py-2.5 rounded-full text-sm font-semibold accent-gradient text-slate-950 hover:opacity-95 transition">
                    + Add Account
                </button>
            </div>
        </div>

        <!-- Floating Bulk Multi-Select Action Bar -->
        <div id="bulkActionBar" class="hidden mb-6 glass-nav rounded-3xl sm:rounded-full p-3.5 sm:px-6 flex flex-col md:flex-row items-stretch md:items-center justify-between gap-3 shadow-2xl">
            <div class="flex items-center justify-between md:justify-start gap-3">
                <span id="selectedCountLabel" class="text-xs sm:text-sm font-bold accent-text">0 Selected</span>
                <div class="flex items-center gap-2">
                    <button type="button" onclick="selectAllVisible()" class="btn-subtle px-3 py-1 rounded-full text-xs">Select Visible</button>
                    <button type="button" onclick="clearSelection()" class="btn-subtle px-3 py-1 rounded-full text-xs">Clear</button>
                </div>
            </div>

            <div class="flex items-center gap-2 flex-wrap justify-end">
                <button type="button" onclick="executeBulkAction('public')" class="px-3 py-1.5 rounded-full text-xs font-semibold bg-emerald-500/20 text-emerald-700 dark:text-emerald-300 border border-emerald-500/35">
                    Make Public
                </button>
                <button type="button" onclick="executeBulkAction('private')" class="px-3 py-1.5 rounded-full text-xs font-semibold bg-purple-500/20 text-purple-700 dark:text-purple-300 border border-purple-500/35">
                    Make Private
                </button>
                <div class="flex items-center gap-1">
                    <select id="bulkMoveCategorySelect" class="glass-input px-3 py-1.5 rounded-full text-xs focus:outline-none"></select>
                    <button type="button" onclick="executeBulkCategoryMove()" class="btn-subtle px-3 py-1.5 rounded-full text-xs font-medium">Move</button>
                </div>
                <button type="button" onclick="executeBulkDelete()" class="px-3.5 py-1.5 rounded-full text-xs font-semibold bg-red-500/20 text-red-600 dark:text-red-300 border border-red-500/40">
                    Delete Selected
                </button>
            </div>
        </div>

        <!-- Responsive Items Grid -->
        <div id="adminItemsGrid" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4 sm:gap-5">
            <div class="col-span-full text-center py-12 text-adaptive-muted text-sm">Loading admin vault...</div>
        </div>

    </main>

    <!-- Premium Admin Liquid Glass Floating Footer -->
    <footer class="w-full px-4 sm:px-6 lg:px-10 pt-2 pb-6 mt-auto">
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
                            <span class="inline-flex items-center gap-1.5 text-[11px] px-2.5 py-0.5 rounded-full bg-cyan-500/15 accent-text border border-white/15 font-medium">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
                                Protected Admin Session
                            </span>
                        </div>
                        <p class="text-xs text-adaptive-muted mt-0.5">Full Vault Control • Duplicate Detector • Bulk Manager & SQL Backup</p>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2 w-full md:w-auto justify-between md:justify-end">
                    <div class="flex items-center gap-1.5 flex-wrap">
                        <a href="index.php" class="btn-subtle px-3 py-1.5 rounded-full text-xs font-medium transition">Dashboard</a>
                        <a href="import_export.php" class="btn-subtle px-3 py-1.5 rounded-full text-xs font-medium transition">Backup / .SQL</a>
                        <a href="settings.php" class="btn-subtle px-3 py-1.5 rounded-full text-xs font-medium transition">Settings</a>
                        <a href="../index.php" target="_blank" class="btn-subtle px-3 py-1.5 rounded-full text-xs font-medium accent-text transition">User View ↗</a>
                    </div>
                    <button type="button" onclick="window.scrollTo({top: 0, behavior: 'smooth'})" class="px-3.5 py-1.5 rounded-full text-xs font-semibold accent-gradient text-slate-950 hover:opacity-95 transition">
                        ↑ Top
                    </button>
                </div>
            </div>

            <div class="mt-4 pt-3.5 border-t border-adaptive flex flex-col sm:flex-row items-center justify-between gap-2 text-[11px] text-adaptive-muted">
                <span>© <?= date('Y') ?> <?= htmlspecialchars($siteTitle) ?> • Admin Control Center</span>
                <span>Independent Theme Engine • PHP & MySQL PDO</span>
            </div>
        </div>
    </footer>

    <!-- Mobile iOS Floating Rounded Glass Bottom Dock -->
    <nav class="md:hidden fixed bottom-3 left-3 right-3 z-40">
        <div class="ios-dock max-w-md mx-auto rounded-full p-1.5 grid grid-cols-5 gap-1 items-center">
            <button onclick="window.scrollTo({top: 0, behavior: 'smooth'})" class="dock-item active flex flex-col items-center justify-center py-1.5 px-1 rounded-full">
                <svg class="w-5 h-5 mb-0.5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 10.5L12 3l9 7.5V20a1 1 0 01-1 1h-5v-6H9v6H4a1 1 0 01-1-1v-9.5z"/></svg>
                <span class="text-[10px] font-medium">Vault</span>
            </button>
            <button onclick="openAddModal()" class="dock-item flex flex-col items-center justify-center py-1.5 px-1 rounded-full accent-text">
                <svg class="w-5 h-5 mb-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path stroke-linecap="round" d="M12 8v8M8 12h8"/></svg>
                <span class="text-[10px] font-semibold">Add</span>
            </button>
            <a href="import_export.php" class="dock-item flex flex-col items-center justify-center py-1.5 px-1 rounded-full">
                <svg class="w-5 h-5 mb-0.5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M7 10l5 5 5-5M12 15V3"/></svg>
                <span class="text-[10px] font-medium">Backup</span>
            </a>
            <a href="settings.php" class="dock-item flex flex-col items-center justify-center py-1.5 px-1 rounded-full">
                <svg class="w-5 h-5 mb-0.5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><circle cx="12" cy="12" r="3"/><path stroke-linecap="round" stroke-linejoin="round" d="M19.4 15a1.65 1.65 0 00.33 1.82l.06.06a2 2 0 01-2.83 2.83l-.06-.06a1.65 1.65 0 00-1.82-.33 1.65 1.65 0 00-1 1.51V21a2 2 0 01-4 0v-.09a1.65 1.65 0 00-1-1.51 1.65 1.65 0 00-1.82.33l-.06.06a2 2 0 01-2.83-2.83l.06-.06a1.65 1.65 0 00.33-1.82 1.65 1.65 0 00-1.51-1H3a2 2 0 010-4h.09a1.65 1.65 0 001.51-1 1.65 1.65 0 00-.33-1.82l-.06-.06a2 2 0 012.83-2.83l.06.06a1.65 1.65 0 001.82.33H9a1.65 1.65 0 001-1.51V3a2 2 0 014 0v.09a1.65 1.65 0 001 1.51 1.65 1.65 0 001.82-.33l.06-.06a2 2 0 012.83 2.83l-.06.06a1.65 1.65 0 00-.33 1.82V9c.26.6.85 1 1.51 1H21a2 2 0 010 4h-.09a1.65 1.65 0 00-1.51 1z"/></svg>
                <span class="text-[10px] font-medium">Settings</span>
            </a>
            <a href="logout.php" class="dock-item flex flex-col items-center justify-center py-1.5 px-1 rounded-full text-red-400">
                <svg class="w-5 h-5 mb-0.5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 3h4a2 2 0 012 2v14a2 2 0 01-2 2h-4M10 17l5-5-5-5M15 12H3"/></svg>
                <span class="text-[10px] font-medium">Logout</span>
            </a>
        </div>
    </nav>

    <!-- Add / Edit Modal -->
    <div id="itemModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/60 backdrop-blur-sm p-4 overflow-y-auto">
        <div class="glass-card w-full max-w-lg rounded-3xl p-6 sm:p-7 my-auto relative">
            <div class="flex items-center justify-between mb-5">
                <h2 id="modalTitle" class="text-lg sm:text-xl font-bold text-adaptive-primary">Add New Account / Link</h2>
                <button onclick="closeModal()" class="w-8 h-8 rounded-full btn-subtle flex items-center justify-center text-sm">✕</button>
            </div>

            <form id="itemForm" class="space-y-4">
                <input type="hidden" id="itemId">

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-medium text-adaptive-secondary mb-1 pl-1">Category *</label>
                        <select id="itemCategory" required class="glass-input w-full px-4 py-2.5 rounded-2xl text-sm focus:outline-none"></select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-adaptive-secondary mb-1 pl-1">Visibility *</label>
                        <select id="itemVisibility" class="glass-input w-full px-4 py-2.5 rounded-2xl text-sm focus:outline-none">
                            <option value="public" class="bg-slate-900 text-white">Public (Visible in User Panel)</option>
                            <option value="private" class="bg-slate-900 text-white">Private (Admin Only)</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-medium text-adaptive-secondary mb-1 pl-1">Channel / Repo / Account Name *</label>
                    <input type="text" id="itemTitle" required placeholder="e.g. CodeWithHarry or PK Jewellers Repo" class="glass-input w-full px-4 py-2.5 rounded-2xl text-sm focus:outline-none">
                </div>

                <div>
                    <label class="block text-xs font-medium text-adaptive-secondary mb-1 pl-1">URL or @Handle *</label>
                    <input type="text" id="itemUrl" required placeholder="https://youtube.com/@... or @username" class="glass-input w-full px-4 py-2.5 rounded-2xl text-sm focus:outline-none">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-medium text-adaptive-secondary mb-1 pl-1">Linked Email / ID (Admin Only)</label>
                        <input type="text" id="itemLinked" placeholder="rohitkumarofficial0614@gmail.com" class="glass-input w-full px-4 py-2.5 rounded-2xl text-sm focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-adaptive-secondary mb-1 pl-1">Account Status</label>
                        <select id="itemStatus" class="glass-input w-full px-4 py-2.5 rounded-2xl text-sm focus:outline-none">
                            <option value="Active" class="bg-slate-900 text-white">Active</option>
                            <option value="Locked" class="bg-slate-900 text-white">Locked / Blocked</option>
                            <option value="Migrated" class="bg-slate-900 text-white">Migrated to New ID</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-medium text-adaptive-secondary mb-1 pl-1">Recovery Notes / Tags</label>
                    <textarea id="itemNotes" rows="2" placeholder="Optional notes, backup codes hint, or description..." class="glass-input w-full px-4 py-2.5 rounded-2xl text-sm focus:outline-none"></textarea>
                </div>

                <label class="inline-flex items-center gap-2 cursor-pointer select-none text-xs sm:text-sm text-adaptive-secondary">
                    <input type="checkbox" id="itemPinned" class="accent-cyan-500 w-4 h-4 rounded">
                    <span>Pin this item to the top</span>
                </label>

                <div class="flex items-center justify-end gap-2.5 pt-2">
                    <button type="button" onclick="closeModal()" class="btn-subtle px-5 py-2.5 rounded-full text-xs sm:text-sm font-medium">Cancel</button>
                    <button type="submit" class="px-6 py-2.5 rounded-full text-xs sm:text-sm font-semibold accent-gradient text-slate-950">
                        Save to Vault
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Liquid Glass Toast -->
    <div id="toast" class="fixed bottom-5 right-5 z-50 px-4 py-3 rounded-2xl glass-card text-xs sm:text-sm shadow-2xl opacity-0 translate-y-2 pointer-events-none"></div>

        <!-- Quick Multi-Format Export Modal (PDF, HTML, CSV, JSON, TXT) -->
    <div id="quickExportModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/60 backdrop-blur-sm p-4">
        <div class="glass-card w-full max-w-md rounded-3xl p-6 relative">
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-lg font-bold text-adaptive-primary">Export Vault Data</h2>
                <button type="button" onclick="closeExportModal()" class="w-8 h-8 rounded-full btn-subtle flex items-center justify-center text-sm">✕</button>
            </div>
            <p class="text-xs text-adaptive-muted mb-4">Category-wise ya poore vault ko PDF, HTML, CSV, JSON, ya TXT mein export karein.</p>

            <div class="space-y-3 mb-5">
                <div>
                    <label class="block text-xs font-medium text-adaptive-secondary mb-1 pl-1">Category</label>
                    <select id="dashExportCat" class="glass-input w-full px-4 py-2.5 rounded-2xl text-sm focus:outline-none">
                        <option value="all" class="bg-slate-900 text-white">All Categories</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-medium text-adaptive-secondary mb-1 pl-1">Visibility</label>
                    <select id="dashExportVis" class="glass-input w-full px-4 py-2.5 rounded-2xl text-sm focus:outline-none">
                        <option value="all" class="bg-slate-900 text-white">All (Public + Private)</option>
                        <option value="public" class="bg-slate-900 text-white">Public Only</option>
                        <option value="private" class="bg-slate-900 text-white">Private Only</option>
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-3 gap-2">
                <button type="button" onclick="runDashExport('pdf')" class="py-2.5 rounded-2xl text-xs font-semibold accent-gradient text-slate-950">📄 PDF</button>
                <button type="button" onclick="runDashExport('html')" class="py-2.5 rounded-2xl text-xs font-semibold glass-card text-adaptive-primary">🌐 HTML</button>
                <button type="button" onclick="runDashExport('csv')" class="py-2.5 rounded-2xl text-xs font-semibold glass-card text-adaptive-primary">📊 CSV</button>
                <button type="button" onclick="runDashExport('json')" class="py-2.5 rounded-2xl text-xs font-semibold glass-card text-adaptive-primary">{ } JSON</button>
                <button type="button" onclick="runDashExport('txt')" class="py-2.5 rounded-2xl text-xs font-semibold glass-card text-adaptive-primary">📝 TXT</button>
                <a href="import_export.php?export=sql" onclick="showToast('Downloading .SQL...')" class="py-2.5 rounded-2xl text-xs font-semibold glass-card accent-text flex items-center justify-center">🗄️ .SQL</a>
            </div>
        </div>
    </div>

    <script>
        function openExportModal() {
            const sel = document.getElementById('dashExportCat');
            if (sel && Array.isArray(adminCategories)) {
                sel.innerHTML = '<option value="all" class="bg-slate-900 text-white">All Categories (' + adminItems.length + ')</option>' +
                    adminCategories.map(c => `<option value="${c.slug}" class="bg-slate-900 text-white">${c.name}</option>`).join('');
                if (activeAdminCategory !== 'all') sel.value = activeAdminCategory;
            }
            const m = document.getElementById('quickExportModal');
            m.classList.remove('hidden');
            m.classList.add('flex');
        }
        function closeExportModal() {
            const m = document.getElementById('quickExportModal');
            m.classList.add('hidden');
            m.classList.remove('flex');
        }
        function runDashExport(fmt) {
            const cat = encodeURIComponent(document.getElementById('dashExportCat').value);
            const vis = encodeURIComponent(document.getElementById('dashExportVis').value);
            showToast('Exporting ' + fmt.toUpperCase() + '...');
            closeExportModal();
            window.location.href = `export_handler.php?format=${fmt}&category=${cat}&visibility=${vis}`;
        }
    </script>
    <script src="../assets/js/admin.js"></script>
</body>
</html>
