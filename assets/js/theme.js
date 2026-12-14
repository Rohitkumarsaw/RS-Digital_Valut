const VAULT_THEMES = [
    { id: 'cyan',    name: 'Cyan Aurora',     primary: '#22d3ee', secondary: '#a855f7', rgb: '34, 211, 238',  rgb2: '168, 85, 247' },
    { id: 'purple',  name: 'Neon Purple',     primary: '#c084fc', secondary: '#ec4899', rgb: '192, 132, 252', rgb2: '236, 72, 153' },
    { id: 'emerald', name: 'Emerald Matrix',  primary: '#10b981', secondary: '#06b6d4', rgb: '16, 185, 129',  rgb2: '6, 182, 212' },
    { id: 'rose',    name: 'Crimson Rose',    primary: '#fb7185', secondary: '#f97316', rgb: '251, 113, 133', rgb2: '249, 115, 22' },
    { id: 'amber',   name: 'Solar Amber',     primary: '#fbbf24', secondary: '#f59e0b', rgb: '251, 191, 36',  rgb2: '245, 158, 11' },
    { id: 'blue',    name: 'Royal Blue',      primary: '#3b82f6', secondary: '#22d3ee', rgb: '59, 130, 246',  rgb2: '34, 211, 238' },
    { id: 'orange',  name: 'Sunset Orange',   primary: '#fb923c', secondary: '#ef4444', rgb: '251, 146, 60',  rgb2: '239, 68, 68' },
    { id: 'teal',    name: 'Mint Teal',       primary: '#2dd4bf', secondary: '#34d399', rgb: '45, 212, 191',  rgb2: '52, 211, 153' },
    { id: 'indigo',  name: 'Electric Indigo', primary: '#818cf8', secondary: '#c084fc', rgb: '129, 140, 248', rgb2: '192, 132, 252' },
    { id: 'pink',    name: 'Hot Pink',        primary: '#f472b6', secondary: '#a855f7', rgb: '244, 114, 182', rgb2: '168, 85, 247' },
    { id: 'lime',    name: 'Cyber Lime',      primary: '#a3e635', secondary: '#10b981', rgb: '163, 230, 53',  rgb2: '16, 185, 129' },
    { id: 'gold',    name: 'Golden Luxury',   primary: '#eab308', secondary: '#fb923c', rgb: '234, 179, 8',   rgb2: '251, 146, 60' },
    { id: 'silver',  name: 'Frost Silver',    primary: '#cbd5e1', secondary: '#38bdf8', rgb: '203, 213, 225', rgb2: '56, 189, 248' },
    { id: 'violet',  name: 'Deep Violet',     primary: '#a78bfa', secondary: '#6366f1', rgb: '167, 139, 250', rgb2: '99, 102, 241' }
];

const PANEL_ROLE = (window.VAULT_PANEL === 'admin' || /\/admin(\/|$)/i.test(window.location.pathname)) ? 'admin' : 'user';
const THEME_STORAGE_KEY  = PANEL_ROLE === 'admin' ? 'rs_vault_ADMIN_ONLY_mode'  : 'rs_vault_USER_ONLY_mode';
const ACCENT_STORAGE_KEY = PANEL_ROLE === 'admin' ? 'rs_vault_ADMIN_ONLY_color' : 'rs_vault_USER_ONLY_color';
const DEFAULT_ACCENT_ID  = PANEL_ROLE === 'admin' ? 'purple' : 'cyan';

function applyAccentTheme(themeId, silent = true) {
    const theme = VAULT_THEMES.find(t => t.id === themeId) || VAULT_THEMES.find(t => t.id === DEFAULT_ACCENT_ID);
    const root = document.documentElement;
    root.style.setProperty('--accent-primary', theme.primary);
    root.style.setProperty('--accent-secondary', theme.secondary);
    root.style.setProperty('--accent-rgb', theme.rgb);
    root.style.setProperty('--accent-rgb2', theme.rgb2);
    localStorage.setItem(ACCENT_STORAGE_KEY, theme.id);

    const dot = document.getElementById('activeColorDot');
    if (dot) dot.style.backgroundColor = theme.primary;

    renderColorSwatches();
    if (!silent && typeof showToast === 'function') {
        const label = PANEL_ROLE === 'admin' ? 'Admin Panel' : 'User Panel';
        showToast(`${label} Color: ${theme.name}`);
    }
}

function renderColorSwatches() {
    const grid = document.getElementById('colorSwatchGrid');
    if (!grid) return;
    const currentId = localStorage.getItem(ACCENT_STORAGE_KEY) || DEFAULT_ACCENT_ID;

    grid.innerHTML = VAULT_THEMES.map(t => {
        const isActive = t.id === currentId;
        return `
            <button type="button" onclick="applyAccentTheme('${t.id}', false); closeColorPicker();" title="${t.name}" class="flex items-center gap-2 px-2.5 py-2 rounded-xl text-left text-xs transition ${isActive ? 'bg-black/10 dark:bg-white/15 font-semibold text-adaptive-primary ring-1 ring-white/30' : 'text-adaptive-secondary hover:bg-black/5 dark:hover:bg-white/10'}">
                <span class="w-4 h-4 rounded-full shrink-0 border border-white/40 shadow" style="background: linear-gradient(135deg, ${t.primary}, ${t.secondary});"></span>
                <span class="truncate">${t.name}</span>
            </button>
        `;
    }).join('');
}

function toggleColorPicker() {
    const pop = document.getElementById('colorPickerPopover');
    if (pop) pop.classList.toggle('hidden');
}

function closeColorPicker() {
    const pop = document.getElementById('colorPickerPopover');
    if (pop) pop.classList.add('hidden');
}

document.addEventListener('click', (e) => {
    const wrap = document.getElementById('colorPickerWrap');
    if (wrap && !wrap.contains(e.target)) {
        closeColorPicker();
    }
});

(function initVaultAppearance() {
    if (localStorage.getItem(THEME_STORAGE_KEY) === 'light') {
        document.documentElement.classList.remove('dark');
    } else {
        document.documentElement.classList.add('dark');
    }
    const savedAccent = localStorage.getItem(ACCENT_STORAGE_KEY) || DEFAULT_ACCENT_ID;
    applyAccentTheme(savedAccent, true);
})();

document.addEventListener('DOMContentLoaded', () => {
    renderColorSwatches();
    const savedAccent = localStorage.getItem(ACCENT_STORAGE_KEY) || DEFAULT_ACCENT_ID;
    applyAccentTheme(savedAccent, true);
});
