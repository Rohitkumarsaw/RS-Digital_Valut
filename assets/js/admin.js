let adminItems = [];
let adminCategories = [];
let activeAdminCategory = 'all';
let activeStatusFilter = 'all';
let duplicateOnly = false;
let duplicateIdSet = new Set();
let selectMode = false;
let selectedIds = new Set();
let toastTimer = null;
let pendingDeleteId = null;
let pendingBulkDelete = false;

const adminGrid = document.getElementById('adminItemsGrid');
const adminSearchInput = document.getElementById('adminSearchInput');
const itemModal = document.getElementById('itemModal');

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
    document.documentElement.classList.toggle('dark');
    const isDark = document.documentElement.classList.contains('dark');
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

function normalizeKey(str) {
    return String(str || '')
        .toLowerCase()
        .trim()
        .replace(/^https?:\/\/(www\.|m\.)?/i, '')
        .replace(/\/+$/, '');
}

function detectDuplicates() {
    const map = {};
    duplicateIdSet = new Set();

    adminItems.forEach(item => {
        const key = normalizeKey(item.handle_or_url);
        if (!key) return;
        if (!map[key]) map[key] = [];
        map[key].push(Number(item.id));
    });

    Object.values(map).forEach(ids => {
        if (ids.length > 1) {
            ids.forEach(id => duplicateIdSet.add(id));
        }
    });

    const badge = document.getElementById('dupCountBadge');
    if (badge) badge.textContent = duplicateIdSet.size;
}

function toggleDuplicateFilter() {
    duplicateOnly = !duplicateOnly;
    const btn = document.getElementById('dupToggleBtn');
    if (btn) {
        if (duplicateOnly) {
            btn.classList.add('bg-amber-500/20', 'border-amber-500', 'text-amber-700', 'dark:text-amber-300');
            showToast(duplicateIdSet.size > 0 ? `Showing ${duplicateIdSet.size} duplicate items` : 'No duplicate links found!');
        } else {
            btn.classList.remove('bg-amber-500/20', 'border-amber-500', 'text-amber-700', 'dark:text-amber-300');
        }
    }
    renderAdminItems();
}

function toggleSelectMode() {
    selectMode = !selectMode;
    const btn = document.getElementById('selectModeBtn');
    const bar = document.getElementById('bulkActionBar');
    if (selectMode) {
        btn.classList.add('bg-cyan-500/20', 'border-cyan-500', 'text-cyan-700', 'dark:text-cyan-300');
        bar.classList.remove('hidden');
        showToast('Select mode ON — tap cards to select');
    } else {
        btn.classList.remove('bg-cyan-500/20', 'border-cyan-500', 'text-cyan-700', 'dark:text-cyan-300');
        bar.classList.add('hidden');
        selectedIds.clear();
    }
    updateSelectionUI();
    renderAdminItems();
}

function toggleItemSelection(id) {
    const numId = Number(id);
    if (selectedIds.has(numId)) {
        selectedIds.delete(numId);
    } else {
        selectedIds.add(numId);
    }
    updateSelectionUI();
    renderAdminItems();
}

function selectAllVisible() {
    getFilteredAdminItems().forEach(item => selectedIds.add(Number(item.id)));
    updateSelectionUI();
    renderAdminItems();
}

function clearSelection() {
    selectedIds.clear();
    updateSelectionUI();
    renderAdminItems();
}

function updateSelectionUI() {
    const label = document.getElementById('selectedCountLabel');
    if (label) label.textContent = `${selectedIds.size} Selected`;
}

async function executeBulkAction(bulkType, extra = {}) {
    if (selectedIds.size === 0) {
        showToast('Pehle items select karein', 'warn');
        return;
    }
    const res = await fetch('../api/admin_crud.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
            action: 'bulk_action',
            bulk_type: bulkType,
            ids: Array.from(selectedIds),
            ...extra
        })
    });
    const data = await res.json();
    if (data.status === 'success') {
        selectedIds.clear();
        updateSelectionUI();
        showToast(data.message, 'success');
        loadAdminVault();
    } else {
        showToast(data.message || 'Bulk action failed', 'error');
    }
}

function executeBulkCategoryMove() {
    const catId = document.getElementById('bulkMoveCategorySelect').value;
    executeBulkAction('category', { category_id: catId });
}

function executeBulkDelete() {
    if (selectedIds.size === 0) {
        showToast('Pehle items select karein', 'warn');
        return;
    }
    if (!pendingBulkDelete) {
        pendingBulkDelete = true;
        showToast(`Tap Delete Selected again within 3s (${selectedIds.size} items)`, 'warn');
        setTimeout(() => { pendingBulkDelete = false; }, 3000);
        return;
    }
    pendingBulkDelete = false;
    executeBulkAction('delete');
}

function toggleAdminMenu(menuId, arrowId) {
    const menu = document.getElementById(menuId);
    const arrow = document.getElementById(arrowId);
    if (!menu) return;
    const isHidden = menu.classList.contains('hidden');
    closeAllAdminMenus();
    if (isHidden) {
        menu.classList.remove('hidden');
        if (arrow) arrow.style.transform = 'rotate(180deg)';
    }
}

function closeAllAdminMenus() {
    ['adminCatMenu', 'adminStatusMenu'].forEach(id => {
        const el = document.getElementById(id);
        if (el) el.classList.add('hidden');
    });
    ['adminCatArrow', 'adminStatusArrow'].forEach(id => {
        const el = document.getElementById(id);
        if (el) el.style.transform = 'rotate(0deg)';
    });
}

document.addEventListener('click', (e) => {
    const catWrap = document.getElementById('adminCatDropdownWrap');
    const statusWrap = document.getElementById('adminStatusDropdownWrap');
    if ((!catWrap || !catWrap.contains(e.target)) && (!statusWrap || !statusWrap.contains(e.target))) {
        closeAllAdminMenus();
    }
});

async function loadAdminVault() {
    updateThemeIcon();
    try {
        const res = await fetch('../api/admin_crud.php');
        if (res.status === 401) {
            window.location.href = 'login.php';
            return;
        }
        const data = await res.json();
        if (data.status === 'success') {
            adminCategories = data.categories;
            adminItems = data.items;
            document.getElementById('statTotal').textContent = data.stats.total;
            document.getElementById('statPublic').textContent = data.stats.public;
            document.getElementById('statPrivate').textContent = data.stats.private;
            document.getElementById('statLocked').textContent = data.stats.locked;
            detectDuplicates();
            populateCategorySelect();
            renderAdminCategories();
            renderAdminItems();
        }
    } catch (err) {
        showToast('Failed to load admin data', 'error');
    }
}

function populateCategorySelect() {
    const optionsHtml = adminCategories.map(c =>
        `<option value="${c.id}" class="bg-slate-900 text-white">${escapeHtml(c.name)}</option>`
    ).join('');
    document.getElementById('itemCategory').innerHTML = optionsHtml;
    const bulkSel = document.getElementById('bulkMoveCategorySelect');
    if (bulkSel) bulkSel.innerHTML = optionsHtml;
}

function renderAdminCategories() {
    const menu = document.getElementById('adminCatMenu');
    const selectedText = document.getElementById('adminCatSelectedText');
    if (!menu || !selectedText) return;

    const activeCatObj = adminCategories.find(c => c.slug === activeAdminCategory);
    selectedText.textContent = activeAdminCategory === 'all'
        ? `All Categories (${adminItems.length})`
        : `${activeCatObj ? activeCatObj.name : activeAdminCategory} (${adminItems.filter(i => i.category_slug === activeAdminCategory).length})`;

    let html = `
        <button type="button" onclick="setAdminCategory('all')" class="w-full text-left px-3.5 py-2.5 rounded-xl text-xs sm:text-sm flex items-center justify-between transition ${activeAdminCategory === 'all' ? 'bg-cyan-500/20 text-cyan-700 dark:text-cyan-300 font-semibold' : 'text-adaptive-primary hover:bg-black/5 dark:hover:bg-white/10'}">
            <span>All Categories</span>
            <span class="text-xs font-mono opacity-75">${adminItems.length}</span>
        </button>
    `;

    adminCategories.forEach(cat => {
        const count = adminItems.filter(i => i.category_slug === cat.slug).length;
        const isActive = activeAdminCategory === cat.slug;
        html += `
            <button type="button" onclick="setAdminCategory('${escapeHtml(cat.slug)}')" class="w-full text-left px-3.5 py-2.5 rounded-xl text-xs sm:text-sm flex items-center justify-between gap-2 transition mt-0.5 ${isActive ? 'bg-cyan-500/20 text-cyan-700 dark:text-cyan-300 font-semibold' : 'text-adaptive-primary hover:bg-black/5 dark:hover:bg-white/10'}">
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

function setAdminCategory(slug) {
    activeAdminCategory = slug;
    renderAdminCategories();
    renderAdminItems();
    closeAllAdminMenus();
}

function setAdminStatus(statusVal, labelText) {
    activeStatusFilter = statusVal;
    const labelEl = document.getElementById('adminStatusSelectedText');
    if (labelEl) labelEl.textContent = labelText;
    renderAdminItems();
    closeAllAdminMenus();
}

function getFilteredAdminItems() {
    const q = adminSearchInput.value.trim().toLowerCase();
    const statusF = activeStatusFilter;

    return adminItems.filter(item => {
        const matchDup = !duplicateOnly || duplicateIdSet.has(Number(item.id));
        const matchCat = activeAdminCategory === 'all' || item.category_slug === activeAdminCategory;
        const matchStatus = statusF === 'all' ||
            (statusF === 'private' && item.visibility === 'private') ||
            (statusF === 'public' && item.visibility === 'public') ||
            (statusF === 'Locked' && item.account_status === 'Locked') ||
            (statusF === 'Migrated' && item.account_status === 'Migrated');
        const matchQuery = !q ||
            item.title.toLowerCase().includes(q) ||
            item.handle_or_url.toLowerCase().includes(q) ||
            (item.linked_account && item.linked_account.toLowerCase().includes(q)) ||
            (item.notes && item.notes.toLowerCase().includes(q));
        return matchDup && matchCat && matchStatus && matchQuery;
    });
}

function renderAdminItems() {
    const filtered = getFilteredAdminItems();

    if (filtered.length === 0) {
        adminGrid.innerHTML = `
            <div class="col-span-full glass-card rounded-3xl p-10 text-center">
                <p class="text-adaptive-muted text-sm sm:text-base">${duplicateOnly ? 'Koi duplicate link nahi mila — sabhi entries unique hain!' : 'Koi matching item nahi mila.'}</p>
            </div>
        `;
        return;
    }

    adminGrid.innerHTML = filtered.map(item => {
        const numId = Number(item.id);
        const isUrl = /^https?:\/\//i.test(item.handle_or_url);
        const isDup = duplicateIdSet.has(numId);
        const isSelected = selectedIds.has(numId);

        const visBadge = item.visibility === 'private'
            ? `<span class="text-[11px] px-2.5 py-0.5 rounded-full bg-purple-500/20 text-purple-700 dark:text-purple-300 border border-purple-500/35">Private</span>`
            : `<span class="text-[11px] px-2.5 py-0.5 rounded-full bg-emerald-500/15 text-emerald-700 dark:text-emerald-300 border border-emerald-500/30">Public</span>`;

        const statusBadge = item.account_status === 'Locked'
            ? `<span class="text-[11px] px-2.5 py-0.5 rounded-full bg-red-500/20 text-red-600 dark:text-red-300 border border-red-500/35">Locked</span>`
            : item.account_status === 'Migrated'
            ? `<span class="text-[11px] px-2.5 py-0.5 rounded-full bg-amber-500/20 text-amber-700 dark:text-amber-300 border border-amber-500/35">Migrated</span>`
            : '';

        const dupBadge = isDup
            ? `<span class="text-[11px] px-2.5 py-0.5 rounded-full bg-amber-500/25 text-amber-700 dark:text-amber-300 border border-amber-500/50 font-semibold">Duplicate</span>`
            : '';

        return `
            <div ${selectMode ? `onclick="toggleItemSelection(${numId})"` : ''} class="glass-card rounded-2xl p-4 sm:p-5 flex flex-col justify-between gap-4 ${selectMode ? 'cursor-pointer' : ''} ${isSelected ? 'border-cyan-400 ring-2 ring-cyan-400/40' : ''} ${isDup ? 'border-amber-500/45' : ''}">
                <div>
                    <div class="flex items-start justify-between gap-2 mb-3">
                        <div class="flex items-center gap-1.5 flex-wrap">
                            ${selectMode ? `<input type="checkbox" ${isSelected ? 'checked' : ''} onclick="event.stopPropagation(); toggleItemSelection(${numId})" class="accent-cyan-500 w-4 h-4 rounded mr-1">` : ''}
                            <span class="text-xs font-semibold px-2.5 py-0.5 rounded-full border border-adaptive" style="color: ${escapeHtml(item.accent_color)}; background: rgba(125,125,125,0.08);">
                                ${escapeHtml(item.category_name)}
                            </span>
                            ${visBadge}
                            ${statusBadge}
                            ${dupBadge}
                        </div>
                        <button onclick="event.stopPropagation(); quickAction('toggle_pin', ${numId})" title="Pin / Unpin" class="text-xs px-2.5 py-1 rounded-full border transition ${Number(item.is_pinned) === 1 ? 'bg-cyan-500/20 border-cyan-500/40 text-cyan-700 dark:text-cyan-300 font-semibold' : 'btn-subtle text-adaptive-muted'}">
                            ${Number(item.is_pinned) === 1 ? '📌 Pinned' : 'Pin'}
                        </button>
                    </div>

                    <h3 class="text-base sm:text-lg font-semibold text-adaptive-primary leading-snug mb-1 break-words">
                        ${escapeHtml(item.title)}
                    </h3>
                    <p class="text-xs sm:text-sm text-cyan-700 dark:text-cyan-400 font-mono truncate mb-2" title="${escapeHtml(item.handle_or_url)}">
                        ${escapeHtml(item.handle_or_url)}
                    </p>

                    ${item.linked_account ? `
                        <div class="text-[11px] px-2.5 py-1.5 rounded-xl bg-black/5 dark:bg-white/5 border border-adaptive text-adaptive-secondary mb-2 truncate" title="Linked Recovery Account">
                            🔑 <span class="font-medium">${escapeHtml(item.linked_account)}</span>
                        </div>
                    ` : ''}

                    ${item.notes ? `<p class="text-xs text-adaptive-muted line-clamp-2">${escapeHtml(item.notes)}</p>` : ''}
                </div>

                <div onclick="event.stopPropagation()" class="flex items-center gap-1.5 pt-3 border-t border-adaptive flex-wrap">
                    ${isUrl ? `
                        <a href="${escapeHtml(item.handle_or_url)}" target="_blank" rel="noopener noreferrer" class="px-3 py-1.5 rounded-xl bg-cyan-500/15 hover:bg-cyan-500/25 text-cyan-800 dark:text-cyan-300 text-xs font-semibold border border-cyan-500/35 transition">
                            Open ↗
                        </a>
                    ` : ''}
                    <button onclick="copyText('${escapeHtml(item.handle_or_url)}')" class="btn-subtle px-2.5 py-1.5 rounded-xl text-xs font-medium transition">
                        Copy
                    </button>
                    <button onclick="openEditModal(${numId})" class="btn-subtle px-2.5 py-1.5 rounded-xl text-xs font-medium text-amber-700 dark:text-amber-300 transition">
                        Edit
                    </button>
                    <button onclick="quickAction('toggle_visibility', ${numId})" class="btn-subtle px-2.5 py-1.5 rounded-xl text-xs font-medium transition" title="Switch Public/Private">
                        ${item.visibility === 'public' ? 'Hide' : 'Show'}
                    </button>
                    <button onclick="deleteItem(${numId})" class="ml-auto px-2.5 py-1.5 rounded-xl bg-red-500/15 hover:bg-red-500/25 text-red-600 dark:text-red-300 border border-red-500/30 text-xs font-medium transition">
                        Delete
                    </button>
                </div>
            </div>
        `;
    }).join('');
}

function openAddModal() {
    document.getElementById('modalTitle').textContent = 'Add New Account / Link';
    document.getElementById('itemId').value = '';
    document.getElementById('itemForm').reset();
    document.getElementById('itemVisibility').value = 'public';
    document.getElementById('itemStatus').value = 'Active';
    itemModal.classList.remove('hidden');
    itemModal.classList.add('flex');
}

function openEditModal(id) {
    const item = adminItems.find(i => Number(i.id) === Number(id));
    if (!item) return;
    document.getElementById('modalTitle').textContent = 'Edit Account / Link';
    document.getElementById('itemId').value = item.id;
    document.getElementById('itemCategory').value = item.category_id;
    document.getElementById('itemTitle').value = item.title;
    document.getElementById('itemUrl').value = item.handle_or_url;
    document.getElementById('itemLinked').value = item.linked_account || '';
    document.getElementById('itemStatus').value = item.account_status;
    document.getElementById('itemVisibility').value = item.visibility;
    document.getElementById('itemNotes').value = item.notes || '';
    document.getElementById('itemPinned').checked = Number(item.is_pinned) === 1;
    itemModal.classList.remove('hidden');
    itemModal.classList.add('flex');
}

function closeModal() {
    itemModal.classList.add('hidden');
    itemModal.classList.remove('flex');
}

document.getElementById('itemForm').addEventListener('submit', async (e) => {
    e.preventDefault();
    const payload = {
        action: 'save',
        id: document.getElementById('itemId').value,
        category_id: document.getElementById('itemCategory').value,
        title: document.getElementById('itemTitle').value,
        handle_or_url: document.getElementById('itemUrl').value,
        linked_account: document.getElementById('itemLinked').value,
        account_status: document.getElementById('itemStatus').value,
        visibility: document.getElementById('itemVisibility').value,
        notes: document.getElementById('itemNotes').value,
        is_pinned: document.getElementById('itemPinned').checked ? 1 : 0
    };

    const res = await fetch('../api/admin_crud.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload)
    });
    const data = await res.json();
    if (data.status === 'success') {
        closeModal();
        showToast(data.message, 'success');
        loadAdminVault();
    } else {
        showToast(data.message || 'Error saving item', 'error');
    }
});

async function quickAction(action, id) {
    const res = await fetch('../api/admin_crud.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ action, id })
    });
    const data = await res.json();
    if (data.status === 'success') {
        showToast(data.message, 'success');
        loadAdminVault();
    } else {
        showToast(data.message || 'Action failed', 'error');
    }
}

async function deleteItem(id) {
    if (pendingDeleteId !== id) {
        pendingDeleteId = id;
        showToast('Tap Delete again within 3s to confirm', 'warn');
        setTimeout(() => {
            if (pendingDeleteId === id) pendingDeleteId = null;
        }, 3000);
        return;
    }
    pendingDeleteId = null;
    await quickAction('delete', id);
}

function copyText(text) {
    navigator.clipboard.writeText(text).then(() => showToast('Copied: ' + text));
}

adminSearchInput.addEventListener('input', renderAdminItems);
document.addEventListener('DOMContentLoaded', loadAdminVault);
