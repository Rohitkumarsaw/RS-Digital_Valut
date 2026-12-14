<?php
require_once __DIR__ . '/../config/db.php';
requireAdmin();
$siteTitle = getSiteTitle($pdo);

$categories = $pdo->query("SELECT id, name, slug FROM categories ORDER BY id ASC")->fetchAll();
$catByName = [];
$ytCatId = 1;
foreach ($categories as $c) {
    $catByName[strtolower($c['name'])] = (int)$c['id'];
    $catByName[strtolower($c['slug'])] = (int)$c['id'];
    if ($c['slug'] === 'youtube') {
        $ytCatId = (int)$c['id'];
    }
}

// Full .SQL Database Dump Handler
if (isset($_GET['export']) && $_GET['export'] === 'sql') {
    $dateTag = date('Y-m-d_His');
    header('Content-Type: application/sql; charset=utf-8');
    header("Content-Disposition: attachment; filename=digital_vault_full_{$dateTag}.sql");

    $tables = ['categories', 'admins', 'vault_items'];
    echo "-- RS Digital Vault Full SQL Backup\n";
    echo "-- Generated: " . date('Y-m-d H:i:s') . "\n\n";
    echo "SET FOREIGN_KEY_CHECKS=0;\n\n";

    foreach ($tables as $tbl) {
        $createStmt = $pdo->query("SHOW CREATE TABLE `{$tbl}`")->fetch(PDO::FETCH_NUM);
        echo "DROP TABLE IF EXISTS `{$tbl}`;\n";
        echo $createStmt[1] . ";\n\n";

        $rows = $pdo->query("SELECT * FROM `{$tbl}`")->fetchAll(PDO::FETCH_ASSOC);
        if (!empty($rows)) {
            $cols = '`' . implode('`, `', array_keys($rows[0])) . '`';
            foreach ($rows as $row) {
                $vals = array_map(function ($v) use ($pdo) {
                    return $v === null ? 'NULL' : $pdo->quote((string)$v);
                }, array_values($row));
                echo "INSERT INTO `{$tbl}` ({$cols}) VALUES (" . implode(', ', $vals) . ");\n";
            }
            echo "\n";
        }
    }
    echo "SET FOREIGN_KEY_CHECKS=1;\n";
    exit;
}

$msg = '';
$msgType = 'success';

function urlExists(PDO $pdo, string $url): bool {
    $stmt = $pdo->prepare("SELECT id FROM vault_items WHERE handle_or_url = ? LIMIT 1");
    $stmt->execute([$url]);
    return (bool)$stmt->fetch();
}

// JSON OR CSV FILE UPLOAD HANDLER
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['form_type'] ?? '') === 'file_upload') {
    $defaultCatId = (int)($_POST['category_id'] ?? $ytCatId);
    $defaultLinked = trim($_POST['linked_account'] ?? '');
    $defaultVisibility = ($_POST['visibility'] ?? 'public') === 'private' ? 'private' : 'public';

    if (!isset($_FILES['import_file']) || $_FILES['import_file']['error'] !== UPLOAD_ERR_OK) {
        $msg = 'Valid JSON ya CSV file select karein.';
        $msgType = 'error';
    } else {
        $fileName = $_FILES['import_file']['name'];
        $tmpPath = $_FILES['import_file']['tmp_name'];
        $ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

        $added = 0;
        $skipped = 0;

        $insertStmt = $pdo->prepare("
            INSERT INTO vault_items (category_id, title, handle_or_url, linked_account, account_status, visibility, notes, is_pinned)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ");

        if ($ext === 'json') {
            $rawJson = file_get_contents($tmpPath);
            $decoded = json_decode($rawJson, true);

            if (!is_array($decoded)) {
                $msg = 'Invalid JSON file format.';
                $msgType = 'error';
            } else {
                foreach ($decoded as $item) {
                    if (!is_array($item)) continue;
                    $url = trim($item['handle_or_url'] ?? $item['url'] ?? $item['handle'] ?? '');
                    $title = trim($item['title'] ?? $item['name'] ?? $url);

                    if ($url === '' || urlExists($pdo, $url)) {
                        $skipped++;
                        continue;
                    }

                    $catId = $defaultCatId;
                    if (!empty($item['category'])) {
                        $cKey = strtolower(trim($item['category']));
                        if (isset($catByName[$cKey])) {
                            $catId = $catByName[$cKey];
                        }
                    }

                    $linked = trim($item['linked_account'] ?? '') ?: ($defaultLinked ?: null);
                    $status = in_array($item['account_status'] ?? '', ['Active', 'Locked', 'Migrated']) ? $item['account_status'] : 'Active';
                    $vis = in_array($item['visibility'] ?? '', ['public', 'private']) ? $item['visibility'] : $defaultVisibility;
                    $notes = trim($item['notes'] ?? '') ?: 'Imported via JSON';
                    $pinned = !empty($item['is_pinned']) ? 1 : 0;

                    $insertStmt->execute([$catId, $title ?: $url, $url, $linked, $status, $vis, $notes, $pinned]);
                    $added++;
                }
                $msg = "JSON Import: {$added} added, {$skipped} duplicates skipped.";
            }
        } elseif ($ext === 'csv') {
            $handle = fopen($tmpPath, 'r');
            while (($data = fgetcsv($handle)) !== false) {
                if (count($data) < 2) continue;

                if (count($data) >= 3 && stripos($data[1], 'http') === 0) {
                    $url = trim($data[1]);
                    $title = trim($data[2]);
                } elseif (stripos($data[0], 'http') === 0) {
                    $url = trim($data[0]);
                    $title = trim($data[1] ?: $url);
                } elseif (stripos($data[1], 'http') === 0) {
                    $url = trim($data[1]);
                    $title = trim($data[0] ?: $url);
                } else {
                    continue;
                }

                if ($url === '' || urlExists($pdo, $url)) {
                    $skipped++;
                    continue;
                }

                $insertStmt->execute([$defaultCatId, $title ?: $url, $url, $defaultLinked ?: null, 'Active', $defaultVisibility, 'Imported via CSV', 0]);
                $added++;
            }
            fclose($handle);
            $msg = "CSV Import: {$added} added, {$skipped} duplicates skipped.";
        } else {
            $msg = 'Sirf .json ya .csv file hi upload karein.';
            $msgType = 'error';
        }
    }
}

// BULK TEXT PASTE HANDLER
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['form_type'] ?? '') === 'bulk_paste') {
    $targetCatId = (int)($_POST['category_id'] ?? 1);
    $linkedAccount = trim($_POST['linked_account'] ?? '');
    $visibility = ($_POST['visibility'] ?? 'public') === 'private' ? 'private' : 'public';
    $rawLines = explode("\n", $_POST['bulk_lines'] ?? '');

    $added = 0;
    $skipped = 0;
    $insertStmt = $pdo->prepare("
        INSERT INTO vault_items (category_id, title, handle_or_url, linked_account, account_status, visibility, notes, is_pinned)
        VALUES (?, ?, ?, ?, 'Active', ?, 'Bulk Paste Import', 0)
    ");

    foreach ($rawLines as $line) {
        $line = trim($line);
        if ($line === '') continue;

        if (strpos($line, '|') !== false) {
            [$title, $url] = array_map('trim', explode('|', $line, 2));
        } else {
            $url = $line;
            $title = preg_replace('#^https?://(www\.)?#i', '', $url);
        }

        if ($url === '' || urlExists($pdo, $url)) {
            $skipped++;
            continue;
        }

        $insertStmt->execute([$targetCatId, $title ?: $url, $url, $linkedAccount ?: null, $visibility]);
        $added++;
    }
    $msg = "Bulk Paste: {$added} added, {$skipped} duplicates skipped.";
}
?>
<!DOCTYPE html>
<html lang="en" class="dark" data-panel="admin">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Import & Export — <?= htmlspecialchars($siteTitle) ?></title>
    <link rel="icon" type="image/svg+xml" href="../assets/favicon.svg">
    <script>window.VAULT_PANEL = "admin";</script>
    <script src="../assets/js/theme.js?v=3"></script>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = { darkMode: 'class' };
    </script>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body class="bg-mesh min-h-screen w-full flex flex-col">

    <!-- Floating Rounded Navigation -->
    <div class="sticky top-3 z-30 w-full px-3 sm:px-6 lg:px-10">
        <header class="glass-nav w-full rounded-full px-4 sm:px-6 h-14 sm:h-16 flex items-center justify-between gap-2">
            <div class="flex items-center gap-2.5 min-w-0">
                <a href="index.php" class="px-3.5 py-1.5 rounded-full text-xs sm:text-sm font-medium glass-card text-adaptive-primary transition">
                    ← Dashboard
                </a>
                <h1 class="text-sm sm:text-base font-bold text-adaptive-primary truncate">Export, Import & Backup</h1>
            </div>

            <div class="flex items-center gap-2">
                <div class="relative" id="colorPickerWrap">
                    <button type="button" onclick="toggleColorPicker()" title="Choose Admin Accent Color" class="px-2.5 sm:px-3 py-1.5 rounded-full text-xs font-medium glass-card text-adaptive-primary flex items-center gap-1.5 transition">
                        <span id="activeColorDot" class="w-3 h-3 rounded-full border border-white/50" style="background-color: #c084fc;"></span>
                        <span class="hidden sm:inline">Colors</span>
                    </button>
                    <div id="colorPickerPopover" class="hidden absolute right-0 mt-2.5 w-64 sm:w-72 z-50 glass-nav rounded-3xl p-3 shadow-2xl">
                        <p class="text-[11px] font-semibold text-adaptive-muted uppercase tracking-wider px-2 mb-2">Admin 14 Themes</p>
                        <div id="colorSwatchGrid" class="grid grid-cols-2 gap-1 max-h-64 overflow-y-auto"></div>
                    </div>
                </div>
                <button onclick="toggleTheme()" class="px-3 py-1.5 rounded-full text-xs font-medium glass-card text-adaptive-primary flex items-center gap-1.5">
                    <span id="themeIcon">☀️</span>
                    <span id="themeLabel" class="hidden sm:inline">Light</span>
                </button>
                <a href="settings.php" class="px-3 py-1.5 rounded-full text-xs font-medium glass-card text-adaptive-primary">Settings</a>
            </div>
        </header>
    </div>

    <main class="flex-1 w-full px-4 sm:px-6 lg:px-10 py-6 sm:py-8 space-y-6">

        <!-- Section 1: Multi-Format Category-Wise & Full Export (PDF, HTML, CSV, JSON, TXT + SQL) -->
        <section class="glass-card rounded-3xl p-5 sm:p-7">
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3 mb-5">
                <div>
                    <h2 class="text-base sm:text-lg font-bold text-adaptive-primary">1. Export Vault (PDF, HTML, CSV, JSON, TXT)</h2>
                    <p class="text-xs sm:text-sm text-adaptive-muted mt-1">All Categories ya kisi ek Category ke accounts ko 5 formats mein download karein.</p>
                </div>
                <a href="?export=sql" onclick="showToast('Downloading Full .SQL Database...')" class="self-start lg:self-auto px-4 py-2 rounded-full text-xs font-semibold glass-card accent-text transition shrink-0">
                    🗄️ Download Full .SQL Dump
                </a>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 mb-5">
                <div>
                    <label class="block text-xs font-medium text-adaptive-secondary mb-1 pl-1">Select Category Scope</label>
                    <select id="exportCategorySelect" class="glass-input w-full px-4 py-2.5 rounded-2xl text-sm focus:outline-none">
                        <option value="all" class="bg-slate-900 text-white">All Categories (Complete Vault)</option>
                        <?php foreach ($categories as $c): ?>
                            <option value="<?= htmlspecialchars($c['slug']) ?>" class="bg-slate-900 text-white"><?= htmlspecialchars($c['name']) ?> Only</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-medium text-adaptive-secondary mb-1 pl-1">Visibility Filter</label>
                    <select id="exportVisibilitySelect" class="glass-input w-full px-4 py-2.5 rounded-2xl text-sm focus:outline-none">
                        <option value="all" class="bg-slate-900 text-white">All (Public + Private)</option>
                        <option value="public" class="bg-slate-900 text-white">Public Links Only</option>
                        <option value="private" class="bg-slate-900 text-white">Private Vault Only</option>
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-2.5">
                <button type="button" onclick="triggerVaultExport('pdf')" class="px-4 py-3 rounded-2xl text-xs sm:text-sm font-semibold accent-gradient text-slate-950 hover:opacity-95 transition flex items-center justify-center gap-1.5">
                    <span>📄</span><span>Export PDF</span>
                </button>
                <button type="button" onclick="triggerVaultExport('html')" class="px-4 py-3 rounded-2xl text-xs sm:text-sm font-semibold glass-card text-adaptive-primary transition flex items-center justify-center gap-1.5">
                    <span>🌐</span><span>Export HTML</span>
                </button>
                <button type="button" onclick="triggerVaultExport('csv')" class="px-4 py-3 rounded-2xl text-xs sm:text-sm font-semibold glass-card text-adaptive-primary transition flex items-center justify-center gap-1.5">
                    <span>📊</span><span>Export CSV</span>
                </button>
                <button type="button" onclick="triggerVaultExport('json')" class="px-4 py-3 rounded-2xl text-xs sm:text-sm font-semibold glass-card text-adaptive-primary transition flex items-center justify-center gap-1.5">
                    <span>{ }</span><span>Export JSON</span>
                </button>
                <button type="button" onclick="triggerVaultExport('txt')" class="col-span-2 sm:col-span-1 px-4 py-3 rounded-2xl text-xs sm:text-sm font-semibold glass-card text-adaptive-primary transition flex items-center justify-center gap-1.5">
                    <span>📝</span><span>Export TXT</span>
                </button>
            </div>
        </section>

        <!-- Section 2 & 3 Grid -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">

            <!-- JSON & CSV File Upload -->
            <section class="glass-card rounded-3xl p-5 sm:p-7">
                <h2 class="text-base sm:text-lg font-bold text-adaptive-primary mb-1">2. JSON & CSV File Upload (Restore / Takeout)</h2>
                <p class="text-xs text-adaptive-muted mb-5">Apna exported <code class="accent-text">.json</code> backup file ya Google Takeout ka <code class="accent-text">subscriptions.csv</code> upload karke restore karein.</p>

                <form method="POST" enctype="multipart/form-data" class="space-y-4">
                    <input type="hidden" name="form_type" value="file_upload">

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-medium text-adaptive-secondary mb-1 pl-1">Default Category (For CSV)</label>
                            <select name="category_id" class="glass-input w-full px-4 py-2.5 rounded-2xl text-sm focus:outline-none">
                                <?php foreach ($categories as $c): ?>
                                    <option value="<?= $c['id'] ?>" <?= $c['id'] == $ytCatId ? 'selected' : '' ?> class="bg-slate-900 text-white"><?= htmlspecialchars($c['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-adaptive-secondary mb-1 pl-1">Default Visibility</label>
                            <select name="visibility" class="glass-input w-full px-4 py-2.5 rounded-2xl text-sm focus:outline-none">
                                <option value="public" class="bg-slate-900 text-white">Public</option>
                                <option value="private" class="bg-slate-900 text-white">Private (Admin Only)</option>
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-adaptive-secondary mb-1 pl-1">Default Linked Email / ID (Optional)</label>
                        <input type="text" name="linked_account" placeholder="e.g. Main YouTube Gmail" class="glass-input w-full px-4 py-2.5 rounded-2xl text-sm focus:outline-none">
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-adaptive-secondary mb-1 pl-1">Select JSON or CSV File *</label>
                        <input type="file" name="import_file" accept=".json,.csv,application/json,text/csv" required class="glass-input w-full px-4 py-2.5 rounded-2xl text-xs sm:text-sm file:mr-3 file:py-1.5 file:px-3 file:rounded-full file:border-0 file:text-xs file:font-semibold file:bg-cyan-500/20 file:text-cyan-600 dark:file:text-cyan-300">
                    </div>

                    <button type="submit" class="w-full py-3 rounded-full text-sm font-semibold accent-gradient text-slate-950 hover:opacity-95 transition">
                        Upload & Import JSON / CSV
                    </button>
                </form>
            </section>

            <!-- Bulk Paste Lines -->
            <section class="glass-card rounded-3xl p-5 sm:p-7">
                <h2 class="text-base sm:text-lg font-bold text-adaptive-primary mb-1">3. Quick Bulk Paste Import</h2>
                <p class="text-xs text-adaptive-muted mb-5">Har line mein <code class="accent-text">Name | URL</code> ya seedha URL / <code class="accent-text">@handle</code> paste karein.</p>

                <form method="POST" class="space-y-4">
                    <input type="hidden" name="form_type" value="bulk_paste">

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-medium text-adaptive-secondary mb-1 pl-1">Target Category</label>
                            <select name="category_id" class="glass-input w-full px-4 py-2.5 rounded-2xl text-sm focus:outline-none">
                                <?php foreach ($categories as $c): ?>
                                    <option value="<?= $c['id'] ?>" class="bg-slate-900 text-white"><?= htmlspecialchars($c['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-adaptive-secondary mb-1 pl-1">Visibility</label>
                            <select name="visibility" class="glass-input w-full px-4 py-2.5 rounded-2xl text-sm focus:outline-none">
                                <option value="public" class="bg-slate-900 text-white">Public</option>
                                <option value="private" class="bg-slate-900 text-white">Private (Admin Only)</option>
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-adaptive-secondary mb-1 pl-1">Linked Account / Email (Optional)</label>
                        <input type="text" name="linked_account" placeholder="e.g. Personal Instagram ID" class="glass-input w-full px-4 py-2.5 rounded-2xl text-sm focus:outline-none">
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-adaptive-secondary mb-1 pl-1">Paste Links / Handles (1 per line) *</label>
                        <textarea name="bulk_lines" rows="4" required placeholder="CodeWithHarry | https://youtube.com/@CodeWithHarry&#10;https://github.com/Rohitkumarsaw&#10;@allautomation.in" class="glass-input w-full px-4 py-2.5 rounded-2xl text-xs sm:text-sm font-mono focus:outline-none"></textarea>
                    </div>

                    <button type="submit" class="w-full py-3 rounded-full text-sm font-semibold accent-gradient text-slate-950 hover:opacity-95 transition">
                        Import Pasted List
                    </button>
                </form>
            </section>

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
                        <p class="text-xs text-adaptive-muted mt-0.5">Multi-Format Export (PDF, HTML, CSV, JSON, TXT) & Backup Suite</p>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2 w-full md:w-auto justify-between md:justify-end">
                    <div class="flex items-center gap-1.5 flex-wrap">
                        <a href="index.php" class="btn-subtle px-3 py-1.5 rounded-full text-xs font-medium transition">Dashboard</a>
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

    <!-- Liquid Glass Toast -->
    <div id="toast" class="fixed bottom-5 right-5 z-50 px-4 py-3 rounded-2xl glass-card text-xs sm:text-sm shadow-2xl opacity-0 translate-y-2 pointer-events-none"></div>

    <script>
        let toastTimer = null;
        function showToast(msg, type = 'success') {
            const toast = document.getElementById('toast');
            if (!toast) return;
            if (toastTimer) clearTimeout(toastTimer);
            const icon = type === 'error' ? '⚠' : '✓';
            const borderClass = type === 'error' ? 'border-red-500/50 text-red-600 dark:text-red-300' : 'border-cyan-500/50 text-cyan-700 dark:text-cyan-200';
            toast.className = `fixed bottom-5 right-5 z-50 px-4 py-3 rounded-2xl glass-card border ${borderClass} text-xs sm:text-sm font-medium shadow-2xl flex items-center gap-2 max-w-[90vw] transition-all duration-200 opacity-100 translate-y-0`;
            toast.innerHTML = `<span class="font-bold">${icon}</span><span>${msg}</span>`;
            toastTimer = setTimeout(() => {
                toast.classList.remove('opacity-100', 'translate-y-0');
                toast.classList.add('opacity-0', 'translate-y-2', 'pointer-events-none');
            }, 3000);
        }

        function triggerVaultExport(format) {
            const cat = encodeURIComponent(document.getElementById('exportCategorySelect').value);
            const vis = encodeURIComponent(document.getElementById('exportVisibilitySelect').value);
            showToast(`Exporting ${format.toUpperCase()}...`);
            window.location.href = `export_handler.php?format=${format}&category=${cat}&visibility=${vis}`;
        }

        function updateThemeIcon() {
            const isDark = document.documentElement.classList.contains('dark');
            document.getElementById('themeIcon').textContent = isDark ? '☀️' : '🌙';
            document.getElementById('themeLabel').textContent = isDark ? 'Light' : 'Dark';
        }
        function toggleTheme() {
            document.documentElement.classList.toggle('dark');
            const isDark = document.documentElement.classList.contains('dark');
            localStorage.setItem(THEME_STORAGE_KEY, isDark ? 'dark' : 'light');
            updateThemeIcon();
            showToast(isDark ? 'Dark mode enabled' : 'Light mode enabled');
        }
        updateThemeIcon();
        <?php if ($msg): ?>
        showToast(<?= json_encode($msg) ?>, <?= json_encode($msgType) ?>);
        <?php endif; ?>
    </script>
</body>
</html>
