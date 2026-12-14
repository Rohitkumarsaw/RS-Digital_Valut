<?php
require_once __DIR__ . '/../config/db.php';

if (isAdminLoggedIn()) {
    header("Location: index.php");
    exit;
}

$siteTitle = getSiteTitle($pdo);
$errorMsg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $errorMsg = 'Username aur password dono enter karein.';
    } else {
        $stmt = $pdo->prepare("SELECT id, username, password_hash FROM admins WHERE username = ? LIMIT 1");
        $stmt->execute([$username]);
        $admin = $stmt->fetch();

        if ($admin && password_verify($password, $admin['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['vault_admin_id'] = (int)$admin['id'];
            $_SESSION['vault_admin_user'] = $admin['username'];
            header("Location: index.php");
            exit;
        } else {
            $errorMsg = 'Invalid username ya password.';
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
    <link rel="icon" type="image/svg+xml" href="../assets/favicon.svg">
    <script>window.VAULT_PANEL = "admin";</script>
    <script src="../assets/js/theme.js?v=3"></script>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = { darkMode: 'class' };
    </script>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body class="bg-mesh min-h-screen w-full flex flex-col justify-between p-4 sm:p-6">

    <!-- Top Floating Rounded Bar (Properly Grouped Right Controls) -->
    <header class="glass-nav w-full max-w-4xl mx-auto rounded-full px-4 sm:px-6 h-14 flex items-center justify-between gap-2">
        <a href="../index.php" class="text-xs sm:text-sm font-medium text-adaptive-secondary hover:text-adaptive-primary flex items-center gap-1.5 transition shrink-0">
            <span>←</span>
            <span>Back to Vault</span>
        </a>

        <div class="flex items-center gap-2 shrink-0">
            <!-- 14-Color Theme Picker -->
            <div class="relative" id="colorPickerWrap">
                <button type="button" onclick="toggleColorPicker()" title="Choose Admin Accent Color" class="px-3 py-1.5 rounded-full text-xs font-medium glass-card text-adaptive-primary flex items-center gap-2 transition">
                    <span id="activeColorDot" class="w-3 h-3 rounded-full border border-white/60 shadow-sm shrink-0" style="background-color: #c084fc;"></span>
                    <span>Colors</span>
                </button>
                <div id="colorPickerPopover" class="hidden absolute right-0 mt-2.5 w-64 sm:w-72 z-50 glass-nav rounded-3xl p-3 shadow-2xl">
                    <p class="text-[11px] font-semibold text-adaptive-muted uppercase tracking-wider px-2 mb-2">Admin 14 Themes</p>
                    <div id="colorSwatchGrid" class="grid grid-cols-2 gap-1 max-h-64 overflow-y-auto"></div>
                </div>
            </div>

            <!-- Light / Dark Switch -->
            <button type="button" onclick="toggleTheme()" class="px-3 py-1.5 rounded-full text-xs font-medium glass-card text-adaptive-primary flex items-center gap-1.5 transition">
                <span id="themeIcon">☀️</span>
                <span id="themeLabel">Light</span>
            </button>
        </div>
    </header>

    <!-- Login Card -->
    <main class="w-full max-w-md mx-auto my-auto py-8">
        <div class="glass-card rounded-3xl p-7 sm:p-9 relative overflow-hidden">
            <div class="absolute inset-x-10 top-0 h-px opacity-80" style="background: linear-gradient(90deg, transparent, var(--accent-primary), var(--accent-secondary), transparent);"></div>

            <div class="text-center mb-7">
                <div class="w-12 h-12 rounded-2xl accent-gradient mx-auto flex items-center justify-center font-bold text-base text-slate-950 mb-3">
                    RV
                </div>
                <h1 class="text-xl sm:text-2xl font-bold text-adaptive-primary tracking-tight"><?= htmlspecialchars($siteTitle) ?></h1>
                <p class="text-xs text-adaptive-muted mt-1">Admin Control & Private Vault Login</p>
            </div>

            <?php if ($errorMsg): ?>
                <div class="mb-5 px-4 py-3 rounded-2xl bg-red-500/15 border border-red-500/40 text-red-600 dark:text-red-300 text-xs font-medium text-center">
                    <?= htmlspecialchars($errorMsg) ?>
                </div>
            <?php endif; ?>

            <form method="POST" autocomplete="off" class="space-y-4">
                <div>
                    <label class="block text-xs font-medium text-adaptive-secondary mb-1.5 pl-1">Admin Username</label>
                    <input type="text" name="username" required autocomplete="username" placeholder="Enter admin username" class="glass-input w-full px-4 py-3 rounded-2xl text-sm placeholder-slate-400 focus:outline-none transition">
                </div>

                <div>
                    <label class="block text-xs font-medium text-adaptive-secondary mb-1.5 pl-1">Password</label>
                    <input type="password" name="password" required autocomplete="current-password" placeholder="Enter password" class="glass-input w-full px-4 py-3 rounded-2xl text-sm placeholder-slate-400 focus:outline-none transition">
                </div>

                <button type="submit" class="w-full py-3.5 rounded-full text-sm font-semibold accent-gradient text-slate-950 hover:opacity-95 transition mt-2">
                    Unlock Admin Panel
                </button>
            </form>
        </div>
    </main>

    <!-- Protected Session Footer -->
    <footer class="w-full max-w-md mx-auto">
        <div class="glass-card rounded-full px-4 py-2.5 text-center text-[11px] text-adaptive-muted flex items-center justify-center gap-2">
            <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
            <span>Protected Admin Session • <?= htmlspecialchars($siteTitle) ?></span>
        </div>
    </footer>

    <script>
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
        }
        updateThemeIcon();
    </script>
</body>
</html>
