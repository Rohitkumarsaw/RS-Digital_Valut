<?php
require_once __DIR__ . '/../config/db.php';

if (isAdminLoggedIn()) {
    header("Location: index.php");
    exit;
}

$siteTitle = getSiteTitle($pdo);
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $error = 'Username aur password dono bharna zaroori hai.';
    } else {
        $stmt = $pdo->prepare("SELECT id, username, password_hash FROM admins WHERE username = ? LIMIT 1");
        $stmt->execute([$username]);
        $admin = $stmt->fetch();

        if ($admin && password_verify($password, $admin['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['vault_admin_id'] = $admin['id'];
            $_SESSION['vault_admin_user'] = $admin['username'];
            header("Location: index.php");
            exit;
        } else {
            $error = 'Galat username ya password.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en" class="dark" data-panel="admin">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login — <?= htmlspecialchars($siteTitle) ?></title>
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
<body class="bg-mesh min-h-screen w-full flex flex-col justify-between p-4 sm:p-6">

    <!-- Top Floating Pill Bar -->
    <div class="w-full max-w-5xl mx-auto">
        <header class="glass-nav rounded-full px-4 sm:px-6 h-14 flex items-center justify-between">
            <a href="../index.php" class="text-xs sm:text-sm font-medium text-adaptive-secondary hover:text-cyan-400 transition flex items-center gap-1.5">
                ← Back to Vault
            </a>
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
                <button onclick="toggleTheme()" class="px-3 py-1.5 rounded-full text-xs font-medium glass-card text-adaptive-primary flex items-center gap-1.5 transition">
                <span id="themeIcon">☀️</span>
                <span id="themeLabel">Light</span>
            </button>
        </header>
    </div>

    <!-- Centered 50% Liquid Glass Login Card -->
    <main class="w-full max-w-md mx-auto my-auto py-8">
        <div class="glass-card rounded-3xl p-6 sm:p-8">
            <div class="text-center mb-6">
                <div class="w-12 h-12 rounded-2xl bg-gradient-to-br from-cyan-400 via-sky-400 to-purple-500 flex items-center justify-center font-bold text-lg text-slate-950 shadow-lg shadow-cyan-500/30 mx-auto mb-3">
                    RV
                </div>
                <h1 class="text-xl sm:text-2xl font-bold text-adaptive-primary"><?= htmlspecialchars($siteTitle) ?></h1>
                <p class="text-xs sm:text-sm text-adaptive-muted mt-1">Admin Control & Private Vault Login</p>
            </div>

            <form method="POST" class="space-y-4">
                <div>
                    <label class="block text-xs font-medium text-adaptive-secondary mb-1.5 pl-1">Admin Username</label>
                    <input type="text" name="username" required autocomplete="username" placeholder="rohit" class="glass-input w-full px-4 py-3 rounded-2xl text-sm focus:outline-none transition">
                </div>

                <div>
                    <label class="block text-xs font-medium text-adaptive-secondary mb-1.5 pl-1">Password</label>
                    <input type="password" name="password" required autocomplete="current-password" placeholder="••••••••" class="glass-input w-full px-4 py-3 rounded-2xl text-sm focus:outline-none transition">
                </div>

                <button type="submit" class="w-full py-3 rounded-2xl text-sm font-semibold bg-gradient-to-r from-cyan-400 to-purple-500 text-slate-950 shadow-lg shadow-cyan-500/25 hover:opacity-95 transition mt-2">
                    Unlock Admin Panel
                </button>
            </form>

            <p class="text-[11px] text-adaptive-muted text-center mt-5">
                Default: <span class="font-mono text-cyan-600 dark:text-cyan-400">rohit</span> / <span class="font-mono text-cyan-600 dark:text-cyan-400">password</span>
            </p>
        </div>
    </main>

    <footer class="w-full max-w-md mx-auto"><div class="glass-card rounded-full px-4 py-2.5 text-center text-[11px] text-adaptive-muted flex items-center justify-center gap-2"><span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span><span>Protected Admin Session • <?= htmlspecialchars($siteTitle) ?></span></div></footer>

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
            }, 2800);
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
        <?php if ($error): ?>
        showToast(<?= json_encode($error) ?>, 'error');
        <?php endif; ?>
    </script>
</body>
</html>
