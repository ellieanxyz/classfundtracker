/**
 * Class Fund Tracker — app.js
 * Global JS: theme, sidebar, dropdown, global search, modals, toasts
 */

/* ── SITE URL (injected per-page via <script>const siteUrl='...'</script>) ── */

/* ============================================================
   THEME
   ============================================================ */
const ThemeManager = {
    KEY: 'cft_theme',
    init() {
        const saved = localStorage.getItem(this.KEY) || 'dark';
        this.apply(saved);
        const cb  = document.getElementById('themeCheckbox');
        const btn = document.getElementById('themeToggle');
        if (cb)  cb.addEventListener('change', () => this.apply(cb.checked ? 'light' : 'dark'));
        if (btn) btn.addEventListener('click',  () => {
            const cur = document.documentElement.getAttribute('data-theme');
            this.apply(cur === 'dark' ? 'light' : 'dark');
        });
    },
    apply(theme) {
        document.documentElement.setAttribute('data-theme', theme);
        localStorage.setItem(this.KEY, theme);
        const icon = document.getElementById('themeIcon');
        const cb   = document.getElementById('themeCheckbox');
        if (icon) icon.className = theme === 'dark' ? 'fas fa-sun' : 'fas fa-moon';
        if (cb)   cb.checked = theme === 'light';
    }
};

/* ============================================================
   SIDEBAR
   ============================================================ */
const Sidebar = {
    init() {
        const toggle  = document.getElementById('sidebarToggle');
        const sidebar = document.getElementById('sidebar');
        if (!toggle || !sidebar) return;
        toggle.addEventListener('click', () => sidebar.classList.toggle('open'));
        document.addEventListener('click', e => {
            if (window.innerWidth <= 768 && !sidebar.contains(e.target) && !toggle.contains(e.target))
                sidebar.classList.remove('open');
        });
        // Expand active nav group
        document.querySelectorAll('.nav-group > .nav-item').forEach(item => {
            item.addEventListener('click', e => {
                const group = item.closest('.nav-group');
                if (group && group.querySelector('.nav-sub')) {
                    e.preventDefault();
                    group.classList.toggle('open');
                }
            });
        });
        document.querySelector('.nav-sub-item.active')?.closest('.nav-group')?.classList.add('open');
    }
};

/* ============================================================
   DROPDOWN
   ============================================================ */
const Dropdown = {
    init() {
        document.querySelectorAll('.user-btn').forEach(btn => {
            btn.addEventListener('click', e => {
                e.stopPropagation();
                btn.nextElementSibling?.classList.toggle('show');
            });
        });
        document.addEventListener('click', () =>
            document.querySelectorAll('.dropdown-menu.show').forEach(m => m.classList.remove('show'))
        );
    }
};

/* ============================================================
   GLOBAL TOPBAR SEARCH — true live, no reload
   Searches all rows on the CURRENT page that have data-search attr,
   then falls back to AJAX for cross-page results.
   ============================================================ */
const GlobalSearch = {
    input:   null,
    results: null,
    timer:   null,

    init() {
        this.input   = document.getElementById('globalSearch');
        this.results = document.getElementById('searchResults');
        if (!this.input) return;

        this.input.addEventListener('input', () => {
            clearTimeout(this.timer);
            const q = this.input.value.trim();
            if (!q) { this.hide(); return; }
            this.timer = setTimeout(() => this.search(q), 220);
        });

        document.addEventListener('click', e => {
            if (!this.input.contains(e.target) && !this.results.contains(e.target)) this.hide();
        });
        this.input.addEventListener('keydown', e => { if (e.key === 'Escape') this.hide(); });
    },

    async search(q) {
        try {
            const url = (typeof siteUrl !== 'undefined' ? siteUrl : '') + '/api/live_search.php?type=global&q=' + encodeURIComponent(q);
            const res  = await fetch(url);
            const data = await res.json();
            this.render(data, q);
        } catch { this.hide(); }
    },

    render(data, q) {
        if (!data.length) {
            this.results.innerHTML = '<div class="search-result-item" style="color:var(--text-muted)">No results found.</div>';
            this.results.classList.add('show');
            return;
        }
        this.results.innerHTML = data.map(item => `
            <div class="search-result-item" onclick="location.href='${item.url}'">
                <div class="label">${highlight(item.label, q)}</div>
                <div class="sub">${item.sub}</div>
            </div>
        `).join('');
        this.results.classList.add('show');
    },

    hide() { this.results.classList.remove('show'); }
};

/* ============================================================
   MODALS
   ============================================================ */
const Modal = {
    open(id)  {
        const o = document.getElementById(id);
        if (o) { o.classList.add('show'); document.body.style.overflow = 'hidden'; }
    },
    close(id) {
        const o = document.getElementById(id);
        if (o) { o.classList.remove('show'); document.body.style.overflow = ''; }
    },
    init() {
        document.querySelectorAll('.modal-overlay').forEach(o =>
            o.addEventListener('click', e => { if (e.target === o) this.close(o.id); })
        );
        document.querySelectorAll('[data-modal-close]').forEach(btn =>
            btn.addEventListener('click', () => this.close(btn.closest('.modal-overlay')?.id))
        );
        document.querySelectorAll('[data-modal-open]').forEach(btn =>
            btn.addEventListener('click', () => this.open(btn.dataset.modalOpen))
        );
        document.addEventListener('keydown', e => {
            if (e.key === 'Escape')
                document.querySelectorAll('.modal-overlay.show').forEach(o => this.close(o.id));
        });
    }
};

/* ============================================================
   TOAST
   ============================================================ */
const Toast = {
    container: null,
    init() {
        this.container = document.createElement('div');
        this.container.className = 'toast-container';
        document.body.appendChild(this.container);
    },
    show(message, type = 'success', duration = 3500) {
        const t = document.createElement('div');
        t.className = `toast ${type}`;
        const icon  = type === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle';
        const color = type === 'success' ? 'var(--accent-green)' : 'var(--accent-red)';
        t.innerHTML = `<i class="fas ${icon}" style="color:${color}"></i><span>${message}</span>`;
        this.container.appendChild(t);
        requestAnimationFrame(() => t.classList.add('show'));
        setTimeout(() => { t.classList.remove('show'); setTimeout(() => t.remove(), 300); }, duration);
    }
};

/* ============================================================
   AJAX DELETE
   ============================================================ */
function confirmDelete(url, message) {
    if (!confirm(message || 'Are you sure you want to delete this record?')) return;
    fetch(url, { method: 'POST', headers: { 'X-Requested-With': 'XMLHttpRequest' } })
        .then(r => r.json())
        .then(data => {
            if (data.success) { Toast.show(data.message || 'Deleted!'); setTimeout(() => location.reload(), 800); }
            else Toast.show(data.error || 'Delete failed.', 'error');
        })
        .catch(() => Toast.show('Network error.', 'error'));
}

/* ============================================================
   HELPERS
   ============================================================ */
function highlight(text, q) {
    if (!q) return escHtml(text);
    const regex = new RegExp('(' + q.replace(/[.*+?^${}()|[\]\\]/g,'\\$&') + ')', 'gi');
    return escHtml(text).replace(regex, '<mark style="background:rgba(34,197,94,.25);color:inherit;border-radius:2px">$1</mark>');
}

function escHtml(str) {
    return String(str||'').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}

function formatPeso(amount) {
    return '₱' + parseFloat(amount).toLocaleString('en-PH', { minimumFractionDigits:2, maximumFractionDigits:2 });
}

/* ============================================================
   INIT
   ============================================================ */
document.addEventListener('DOMContentLoaded', () => {
    ThemeManager.init();
    Sidebar.init();
    Dropdown.init();
    GlobalSearch.init();
    Modal.init();
    Toast.init();

    // Flash messages from PHP
    const flash = document.getElementById('flashMessage');
    if (flash) { Toast.show(flash.dataset.message, flash.dataset.type || 'success'); flash.remove(); }
});

window.Modal         = Modal;
window.Toast         = Toast;
window.confirmDelete = confirmDelete;
window.highlight     = highlight;
window.escHtml       = escHtml;
