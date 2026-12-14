<?php
require_once __DIR__ . '/../config/db.php';
requireAdmin();

$adminId = (int)$_SESSION['vault_admin_id'];
$msg = '';
$msgType = 'success';

$stmt = $pdo->prepare("SELECT id, username, site_title, password_hash FROM admins WHERE id = ? LIMIT 1");
$stmt->execute([$adminId]);
$admin = $stmt->fetch();

// 1. PROFILE & SITE TITLE UPDATE
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['form_type'] ?? '') === 'profile') {
    $newUsername = trim($_POST['username'] ?? '');
    $newTitle = trim($_POST['site_title'] ?? '');

    if ($newUsername === '' || $newTitle === '') {
        $msg = 'Username aur Site Title dono zaroori hain.';
        $msgType = 'error';
    } else {
        $upd = $pdo->prepare("UPDATE admins SET username = ?, site_title = ? WHERE id = ?");
        $upd->execute([$newUsername, $newTitle, $adminId]);
        $_SESSION['vault_admin_user'] = $newUsername;
        $admin['username'] = $newUsername;
        $admin['site_title'] = $newTitle;
        $msg = 'Profile aur Site Title update ho gaya!';
    }
}

// 2. PASSWORD CHANGE
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['form_type'] ?? '') === 'password') {
    $currentPass = $_POST['current_password'] ?? '';
    $newPass = $_POST['new_password'] ?? '';
    $confirmPass = $_POST['confirm_password'] ?? '';

    if (!password_verify($currentPass, $admin['password_hash'])) {
        $msg = 'Current password galat hai.';
        $msgType = 'error';
    } elseif (strlen($newPass) < 4) {
        $msg = 'Naya password kam se kam 4 characters ka hona chahiye.';
        $msgType = 'error';
    } elseif ($newPass !== $confirmPass) {
        $msg = 'New password aur Confirm password match nahi kar rahe.';
        $msgType = 'error';
    } else {
        $newHash = password_hash($newPass, PASSWORD_DEFAULT);
        $upd = $pdo->prepare("UPDATE admins SET password_hash = ? WHERE id = ?");
        $upd->execute([$newHash, $adminId]);
        $admin['password_hash'] = $newHash;
        $msg = 'Admin password successfully change ho gaya!';
    }
}

// 3. ADD NEW CATEGORY
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['form_type'] ?? '') === 'add_category') {
    $catName = trim($_POST['cat_name'] ?? '');
    $catColor = trim($_POST['cat_color'] ?? '#06b6d4');
    $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $catName), '-'));

    if ($catName === '' || $slug === '') {
        $msg = 'Valid category name dalein.';
        $msgType = 'error';
    } else {
        try {
            $ins = $pdo->prepare("INSERT INTO categories (name, slug, accent_color) VALUES (?, ?, ?)");
            $ins->execute([$catName, $slug, $catColor]);
            $msg = "Category '{$catName}' add ho gayi!";
        } catch (PDOException $e) {
            $msg = 'Yeh category pehle se maujood hai.';
            $msgType = 'error';
        }
    }
}

// 4. DELETE CATEGORY (Only if empty)
if (isset($_GET['del_cat'])) {
    $delId = (int)$_GET['del_cat'];
    $chk = $pdo->prepare("SELECT COUNT(*) FROM vault_items WHERE category_id = ?");
    $chk->execute([$delId]);
    if ((int)$chk->fetchColumn() > 0) {
        $msg = 'Is category mein items saved hain—pehle unhe delete ya move karein.';
        $msgType = 'error';
    } else {
        $del = $pdo->prepare("DELETE FROM categories WHERE id = ?");
        $del->execute([$delId]);
        $msg = 'Empty category delete kar di gayi.';
    }
}

$siteTitle = $admin['site_title'] ?? 'RS Digital Vault';
$categories = $pdo->query("
    SELECT c.*, (SELECT COUNT(*) FROM vault_items v WHERE v.category_id = c.id) AS item_count
    FROM categories c ORDER BY c.id ASC
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en" class="dark" data-panel="admin">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Settings — <?= htmlspecialchars($siteTitle) ?></title>
    <script>
        if (localStorage.getItem(THEME_STORAGE_KEY) === 'light') {
            document.documentElement.classList.remove('dark');
        }
    </script>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = { darkMode: 'class' };
    </script>
    <link rel="icon" type="image/svg+xml" href="../assets/favicon.svg">
    <script>window.VAULT_PANEL = "admin";</script>
    <script src="../assets/js/theme.js?v=3"></script>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body class="bg-mesh min-h-screen w-full flex flex-col">

    <!-- Floating Rounded Navigation -->
    <div class="sticky top-3 z-30 w-full px-3 sm:px-6 lg:px-10">
        <header class="glass-nav w-full rounded-2xl sm:rounded-full px-4 sm:px-6 h-16 flex items-center justify-between gap-2">
            <div class="flex items-center gap-2.5 min-w-0">
                <a href="index.php" class="px-3.5 py-1.5 rounded-full text-xs sm:text-sm font-medium glass-card text-adaptive-primary hover:border-cyan-400 transition">
                    ← Dashboard
                </a>
                <h1 class="text-sm sm:text-base font-bold text-adaptive-primary truncate">Vault Settings</h1>
            </div>

            <div class="flex items-center gap-2">
                <!-- 14-Color Theme Picker -->
                <div class="relative" id="colorPickerWrap">
                    <button type="button" onclick="toggleColorPicker()" title="Choose Admin Accent Color (14 Themes)" class="px-2.5 sm:px-3 py-1.5 rounded-full text-xs font-medium glass-card text-adaptive-primary flex items-center gap-1.5 transition">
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
                <a href="import_export.php" class="px-3 py-1.5 rounded-full text-xs font-medium glass-card text-adaptive-primary">Import/Backup</a>
            </div>
        </header>
    </div>

    <main class="flex-1 w-full px-4 sm:px-6 lg:px-10 py-6 sm:py-8 space-y-6">

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">

            <!-- Profile & Site Title -->
            <section class="glass-card rounded-3xl p-5 sm:p-7">
                <h2 class="text-base sm:text-lg font-bold text-adaptive-primary mb-1">1. Site Title & Admin Username</h2>
                <p class="text-xs text-adaptive-muted mb-5">Apne vault ka naam aur login username update karein.</p>

                <form method="POST" class="space-y-4">
                    <input type="hidden" name="form_type" value="profile">
                    <div>
                        <label class="block text-xs font-medium text-adaptive-secondary mb-1 pl-1">Vault Site Title</label>
                        <input type="text" name="site_title" value="<?= htmlspecialchars($siteTitle) ?>" required class="glass-input w-full px-4 py-2.5 rounded-2xl text-sm focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-adaptive-secondary mb-1 pl-1">Admin Username</label>
                        <input type="text" name="username" value="<?= htmlspecialchars($admin['username']) ?>" required class="glass-input w-full px-4 py-2.5 rounded-2xl text-sm focus:outline-none">
                    </div>
                    <button type="submit" class="w-full py-3 rounded-full text-sm font-semibold bg-gradient-to-r from-cyan-400 to-purple-500 text-slate-950 shadow-lg shadow-cyan-500/20 hover:opacity-95 transition">
                        Save Profile Settings
                    </button>
                </form>
            </section>

            <!-- Change Password -->
            <section class="glass-card rounded-3xl p-5 sm:p-7">
                <h2 class="text-base sm:text-lg font-bold text-adaptive-primary mb-1">2. Change Admin Password</h2>
                <p class="text-xs text-adaptive-muted mb-5">Default password (<code class="text-cyan-600 dark:text-cyan-400">password</code>) ko apne strong password se replace karein.</p>

                <form method="POST" class="space-y-4">
                    <input type="hidden" name="form_type" value="password">
                    <div>
                        <label class="block text-xs font-medium text-adaptive-secondary mb-1 pl-1">Current Password</label>
                        <input type="password" name="current_password" required class="glass-input w-full px-4 py-2.5 rounded-2xl text-sm focus:outline-none">
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-medium text-adaptive-secondary mb-1 pl-1">New Password</label>
                            <input type="password" name="new_password" required class="glass-input w-full px-4 py-2.5 rounded-2xl text-sm focus:outline-none">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-adaptive-secondary mb-1 pl-1">Confirm Password</label>
                            <input type="password" name="confirm_password" required class="glass-input w-full px-4 py-2.5 rounded-2xl text-sm focus:outline-none">
                        </div>
                    </div>
                    <button type="submit" class="w-full py-3 rounded-full text-sm font-semibold bg-gradient-to-r from-cyan-400 to-purple-500 text-slate-950 shadow-lg shadow-purple-500/20 hover:opacity-95 transition">
                        Update Password
                    </button>
                </form>
            </section>

        </div>

        <!-- Manage Categories -->
        <section class="glass-card rounded-3xl p-5 sm:p-7">
            <h2 class="text-base sm:text-lg font-bold text-adaptive-primary mb-1">3. Custom Categories</h2>
            <p class="text-xs text-adaptive-muted mb-5">Nayi platforms (jaise Telegram, Discord, LinkedIn, X/Twitter) ke liye category jodein.</p>

            <form method="POST" class="flex flex-col sm:flex-row items-stretch sm:items-end gap-3 mb-6">
                <input type="hidden" name="form_type" value="add_category">
                <div class="flex-1">
                    <label class="block text-xs font-medium text-adaptive-secondary mb-1 pl-1">Category Name</label>
                    <input type="text" name="cat_name" required placeholder="e.g. Telegram or LinkedIn" class="glass-input w-full px-4 py-2.5 rounded-2xl text-sm focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-medium text-adaptive-secondary mb-1 pl-1">Badge Color</label>
                    <input type="color" name="cat_color" value="#38bdf8" class="glass-input h-10 w-full sm:w-20 px-1.5 py-1 rounded-2xl cursor-pointer">
                </div>
                <button type="submit" class="px-6 py-2.5 rounded-full text-sm font-semibold bg-gradient-to-r from-cyan-400 to-purple-500 text-slate-950 shadow-lg shadow-cyan-500/20">
                    + Add Category
                </button>
            </form>

            <div class="flex flex-wrap gap-2.5">
                <?php foreach ($categories as $c): ?>
                    <div class="glass-card px-4 py-2 rounded-full flex items-center gap-2.5 text-xs sm:text-sm">
                        <span class="w-2.5 h-2.5 rounded-full" style="background-color: <?= htmlspecialchars($c['accent_color']) ?>"></span>
                        <span class="font-medium text-adaptive-primary"><?= htmlspecialchars($c['name']) ?></span>
                        <span class="text-xs text-adaptive-muted">(<?= $c['item_count'] ?>)</span>
                        <?php if ((int)$c['item_count'] === 0): ?>
                            <button type="button" onclick="confirmDeleteCategory(<?= $c['id'] ?>, 'settings.php?del_cat=<?= $c['id'] ?>')" class="text-red-500 hover:text-red-400 font-bold ml-1" title="Delete empty category">×</button>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>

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

    <!-- Liquid Glass Toast -->
    <div id="toast" class="fixed bottom-5 right-5 z-50 px-4 py-3 rounded-2xl glass-card text-xs sm:text-sm shadow-2xl opacity-0 translate-y-2 pointer-events-none"></div>

    <script>
        let toastTimer = null;
        let pendingCatId = null;

        function showToast(msg, type = 'success') {
            const toast = document.getElementById('toast');
            if (!toast) return;
            if (toastTimer) clearTimeout(toastTimer);
            const icon = type === 'error' ? '⚠' : type === 'warn' ? '⏳' : '✓';
            const borderClass = type === 'error'
                ? 'border-red-500/50 text-red-600 dark:text-red-300'
                : type === 'warn'
                ? 'border-amber-500/50 text-amber-700 dark:text-amber-300'
                : 'border-cyan-500/50 text-cyan-700 dark:text-cyan-200';
            toast.className = `fixed bottom-5 right-5 z-50 px-4 py-3 rounded-2xl glass-card border ${borderClass} text-xs sm:text-sm font-medium shadow-2xl flex items-center gap-2 max-w-[90vw] transition-all duration-200 opacity-100 translate-y-0`;
            toast.innerHTML = `<span class="font-bold">${icon}</span><span>${msg}</span>`;
            toastTimer = setTimeout(() => {
                toast.classList.remove('opacity-100', 'translate-y-0');
                toast.classList.add('opacity-0', 'translate-y-2', 'pointer-events-none');
            }, 2800);
        }

        function confirmDeleteCategory(id, url) {
            if (pendingCatId !== id) {
                pendingCatId = id;
                showToast('Tap × again within 3s to delete category', 'warn');
                setTimeout(() => { if (pendingCatId === id) pendingCatId = null; }, 3000);
                return;
            }
            window.location.href = url;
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
