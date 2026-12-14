let allItems = [];
let allCategories = [];
let activeCategory = 'all';
let recoveryMode = false;
let recoveredIds = JSON.parse(localStorage.getItem('rs_vault_recovered') || '[]');
let toastTimer = null;
let resetConfirmPending = false;

const itemsGrid = document.getElementById('itemsGrid');
const searchInput = document.getElementById('searchInput');
const totalCountEl = document.getElementById('totalCount');
const recoveryProgressEl = document.getElementById('recoveryProgress');
const recoveryBanner = document.getElementById('recoveryBanner');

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
    toast.innerHTML = `<span class="font-bold">${icon}</span><span>${escapeHtml(msg)}</span>`;

    toastTimer = setTimeout(() => {
        toast.classList.remove('opacity-100', 'translate-y-0');
        toast.classList.add('opacity-0', 'translate-y-2', 'pointer-events-none');
    }, 2600);
}

function updateThemeIcon() {
    const isDark = document.documentElement.classList.contains('dark');
    const iconEl = document.getElementById('themeIcon');
    const labelEl = document.getElementById('themeLabel');
    if (iconEl) iconEl.textContent = isDark ? '☀️' : '🌙';
    if (labelEl) labelEl.textContent = isDark ? 'Light' : 'Dark';
}

function toggleTheme() {
    const html = document.documentElement;
    html.classList.toggle('dark');
    const isDark = html.classList.contains('dark');
    localStorage.setItem(THEME_STORAGE_KEY, isDark ? 'dark' : 'light');
    updateThemeIcon();
    showToast(isDark ? 'Dark mode enabled' : 'Light mode enabled');
}

function escapeHtml(str) {
    if (!str) return '';
    return String(str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}

function toggleUserCatMenu() {
    const menu = document.getElementById('userCatMenu');
    const arrow = document.getElementById('userCatArrow');
    if (!menu) return;
    const isHidden = menu.classList.contains('hidden');
    menu.classList.toggle('hidden');
    if (arrow) arrow.style.transform = isHidden ? 'rotate(180deg)' : 'rotate(0deg)';
}

function closeUserCatMenu() {
    const menu = document.getElementById('userCatMenu');
    const arrow = document.getElementById('userCatArrow');
    if (menu) menu.classList.add('hidden');
    if (arrow) arrow.style.transform = 'rotate(0deg)';
}

document.addEventListener('click', (e) => {
    const wrap = document.getElementById('userCatDropdownWrap');
    if (wrap && !wrap.contains(e.target)) {
        closeUserCatMenu();
    }
});

async function initVault() {
    updateThemeIcon();
    try {
        const res = await fetch('api/public_fetch.php');
        const data = await res.json();
        if (data.status === 'success') {
            allCategories = data.categories;
            allItems = data.items;
            renderCategories();
            renderItems();
        } else {
            showToast('Error loading vault data', 'error');
        }
    } catch (err) {
        showToast('Network error while fetching vault', 'error');
    }
}

function renderCategories() {
    const menu = document.getElementById('userCatMenu');
    const selectedText = document.getElementById('userCatSelectedText');
    if (!menu || !selectedText) return;

    const activeCatObj = allCategories.find(c => c.slug === activeCategory);
    selectedText.textContent = activeCategory === 'all'
        ? `All Categories (${allItems.length})`
        : `${activeCatObj ? activeCatObj.name : activeCategory} (${allItems.filter(i => i.category_slug === activeCategory).length})`;

    let html = `
        <button type="button" onclick="setCategory('all')" class="w-full text-left px-3.5 py-2.5 rounded-xl text-xs sm:text-sm flex items-center justify-between transition ${activeCategory === 'all' ? 'bg-cyan-500/20 text-cyan-700 dark:text-cyan-300 font-semibold' : 'text-adaptive-primary hover:bg-black/5 dark:hover:bg-white/10'}">
            <span>All Categories</span>
            <span class="text-xs font-mono opacity-75">${allItems.length}</span>
        </button>
    `;

    allCategories.forEach(cat => {
        const count = allItems.filter(i => i.category_slug === cat.slug).length;
        const isActive = activeCategory === cat.slug;
        html += `
            <button type="button" onclick="setCategory('${escapeHtml(cat.slug)}')" class="w-full text-left px-3.5 py-2.5 rounded-xl text-xs sm:text-sm flex items-center justify-between gap-2 transition mt-0.5 ${isActive ? 'bg-cyan-500/20 text-cyan-700 dark:text-cyan-300 font-semibold' : 'text-adaptive-primary hover:bg-black/5 dark:hover:bg-white/10'}">
                <span class="flex items-center gap-2 truncate">
                    <span class="w-2.5 h-2.5 rounded-full shrink-0" style="background-color: ${escapeHtml(cat.accent_color)}"></span>
                    <span class="truncate">${escapeHtml(cat.name)}</span>
                </span>
                <span class="text-xs font-mono opacity-75 shrink-0">${count}</span>
            </button>
        `;
    });

    menu.innerHTML = html;
}

function setCategory(slug) {
    activeCategory = slug;
    renderCategories();
    renderItems();
    closeUserCatMenu();
}

function toggleRecoveryMode() {
    recoveryMode = !recoveryMode;
    const btn = document.getElementById('recoveryBtn');
    if (recoveryMode) {
        if (btn) btn.classList.add('bg-emerald-500/20', 'border-emerald-500', 'text-emerald-600', 'dark:text-emerald-300');
        recoveryBanner.classList.remove('hidden');
        showToast('Recovery checklist mode ON');
    } else {
        if (btn) btn.classList.remove('bg-emerald-500/20', 'border-emerald-500', 'text-emerald-600', 'dark:text-emerald-300');
        recoveryBanner.classList.add('hidden');
        showToast('Recovery checklist mode OFF');
    }
    renderItems();
}

function toggleRecoveredItem(id) {
    const idx = recoveredIds.indexOf(id);
    if (idx > -1) {
        recoveredIds.splice(idx, 1);
        showToast('Unmarked item');
    } else {
        recoveredIds.push(id);
        showToast('Marked as re-followed!');
    }
    localStorage.setItem('rs_vault_recovered', JSON.stringify(recoveredIds));
    renderItems();
}

function resetRecoveryProgress() {
    if (!resetConfirmPending) {
        resetConfirmPending = true;
        showToast('Tap Reset again within 3s to clear progress', 'warn');
        setTimeout(() => { resetConfirmPending = false; }, 3000);
        return;
    }
    resetConfirmPending = false;
    recoveredIds = [];
    localStorage.removeItem('rs_vault_recovered');
    renderItems();
    showToast('Recovery checklist reset!');
}

function copyToClipboard(text) {
    navigator.clipboard.writeText(text).then(() => {
        showToast('Copied: ' + text);
    }).catch(() => {
        showToast('Failed to copy', 'error');
    });
}

function renderItems() {
    const query = searchInput.value.trim().toLowerCase();
    const filtered = allItems.filter(item => {
        const matchesCat = activeCategory === 'all' || item.category_slug === activeCategory;
        const matchesQuery = !query ||
            item.title.toLowerCase().includes(query) ||
            item.handle_or_url.toLowerCase().includes(query) ||
            (item.notes && item.notes.toLowerCase().includes(query));
        return matchesCat && matchesQuery;
    });

    totalCountEl.textContent = `${filtered.length} Account${filtered.length === 1 ? '' : 's'}`;
    if (recoveryProgressEl) {
        const doneCount = allItems.filter(i => recoveredIds.includes(Number(i.id))).length;
        recoveryProgressEl.textContent = `${doneCount} / ${allItems.length} Re-followed`;
    }

    if (filtered.length === 0) {
        itemsGrid.innerHTML = `
            <div class="col-span-full glass-card rounded-2xl p-10 text-center">
                <p class="text-adaptive-muted text-base">Koi matching channel, repo, ya account nahi mila.</p>
            </div>
        `;
        return;
    }

    itemsGrid.innerHTML = filtered.map(item => {
        const idNum = Number(item.id);
        const isDone = recoveryMode && recoveredIds.includes(idNum);
        const isUrl = /^https?:\/\//i.test(item.handle_or_url);
        const statusBadge = item.account_status === 'Locked'
            ? `<span class="text-[11px] px-2 py-0.5 rounded bg-red-500/20 text-red-600 dark:text-red-300 border border-red-500/30">Locked ID</span>`
            : item.account_status === 'Migrated'
            ? `<span class="text-[11px] px-2 py-0.5 rounded bg-amber-500/20 text-amber-700 dark:text-amber-300 border border-amber-500/30">Migrated</span>`
            : '';

        return `
            <div class="glass-card rounded-2xl p-4 sm:p-5 flex flex-col justify-between gap-4 ${isDone ? 'item-recovered' : ''}">
                <div>
                    <div class="flex items-start justify-between gap-2 mb-3">
                        <div class="flex items-center gap-2 flex-wrap">
                            <span class="text-xs font-semibold px-2.5 py-1 rounded-full border border-adaptive" style="color: ${escapeHtml(item.accent_color)}; background: rgba(125,125,125,0.08);">
                                ${escapeHtml(item.category_name)}
                            </span>
                            ${Number(item.is_pinned) === 1 ? '<span class="text-[11px] px-2 py-0.5 rounded bg-cyan-500/15 text-cyan-700 dark:text-cyan-300 border border-cyan-500/30">Pinned</span>' : ''}
                            ${statusBadge}
                        </div>
                        ${recoveryMode ? `
                            <label class="inline-flex items-center gap-1.5 cursor-pointer select-none text-xs text-emerald-700 dark:text-emerald-300 bg-emerald-500/15 px-2.5 py-1 rounded-lg border border-emerald-500/35">
                                <input type="checkbox" ${isDone ? 'checked' : ''} onchange="toggleRecoveredItem(${idNum})" class="accent-emerald-500 w-4 h-4 rounded">
                                <span>Done</span>
                            </label>
                        ` : ''}
                    </div>

                    <h3 class="item-title text-base sm:text-lg font-semibold text-adaptive-primary leading-snug mb-1 break-words">
                        ${escapeHtml(item.title)}
                    </h3>
                    <p class="text-xs sm:text-sm text-cyan-700 dark:text-cyan-400 font-mono truncate mb-2" title="${escapeHtml(item.handle_or_url)}">
                        ${escapeHtml(item.handle_or_url)}
                    </p>
                    ${item.notes ? `<p class="text-xs text-adaptive-muted line-clamp-2">${escapeHtml(item.notes)}</p>` : ''}
                </div>

                <div class="flex items-center gap-2 pt-3 border-t border-adaptive">
                    ${isUrl ? `
                        <a href="${escapeHtml(item.handle_or_url)}" target="_blank" rel="noopener noreferrer" class="flex-1 text-center py-2 px-3 rounded-xl bg-cyan-500/15 hover:bg-cyan-500/25 text-cyan-800 dark:text-cyan-300 text-xs sm:text-sm font-semibold border border-cyan-500/35 transition">
                            Open Link ↗
                        </a>
                    ` : ''}
                    <button onclick="copyToClipboard('${escapeHtml(item.handle_or_url)}')" class="${isUrl ? '' : 'flex-1'} btn-subtle py-2 px-3 rounded-xl text-xs sm:text-sm font-medium transition">
                        Copy
                    </button>
                </div>
            </div>
        `;
    }).join('');
}

searchInput.addEventListener('input', renderItems);
document.addEventListener('DOMContentLoaded', initVault);
