/**
 * UniConnect - Core Frontend Utilities, Theme Toggle, Modals & Fetch API Wrapper
 */
(function () {
    'use strict';

    const csrfMeta = document.querySelector('meta[name="csrf-token"]');
    const baseMeta = document.querySelector('meta[name="base-url"]');
    const CSRF_TOKEN = csrfMeta ? csrfMeta.getAttribute('content') : '';
    const BASE_URL = baseMeta ? baseMeta.getAttribute('content') : '';

    function url(path) {
        const clean = String(path || '').replace(/^\/+/, '');
        return BASE_URL + (clean ? '/' + clean : '/');
    }

    function escapeHtml(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function toast(message, type = 'info') {
        const container = document.getElementById('toastContainer');
        if (!container) return;
        const el = document.createElement('div');
        el.className = 'toast toast-' + type;
        el.textContent = message;
        container.appendChild(el);
        setTimeout(() => {
            el.style.opacity = '0';
            setTimeout(() => el.remove(), 220);
        }, 3200);
    }

    async function api(endpoint, options = {}) {
        const headers = new Headers(options.headers || {});
        if (CSRF_TOKEN && !headers.has('X-CSRF-Token')) {
            headers.set('X-CSRF-Token', CSRF_TOKEN);
        }
        if (options.body && !(options.body instanceof FormData) && !headers.has('Content-Type')) {
            headers.set('Content-Type', 'application/json');
        }
        const response = await fetch(url(endpoint), {
            credentials: 'same-origin',
            ...options,
            headers,
        });
        const data = await response.json().catch(() => ({ success: false, message: 'Invalid server response' }));
        if (!response.ok && data.success !== false) {
            data.success = false;
        }
        return data;
    }

    function openModal(id) {
        const modal = document.getElementById(id);
        if (modal) modal.hidden = false;
    }

    function closeModal(id) {
        const modal = document.getElementById(id);
        if (modal) modal.hidden = true;
    }

    function openReportModal(targetType, targetId) {
        const typeEl = document.getElementById('reportTargetType');
        const idEl = document.getElementById('reportTargetId');
        const form = document.getElementById('reportForm');
        if (form) form.reset();
        if (typeEl) typeEl.value = targetType;
        if (idEl) idEl.value = targetId;
        openModal('reportModal');
    }

    // Theme Toggle
    function initTheme() {
        const btn = document.getElementById('themeToggleBtn');
        const icon = document.getElementById('themeIcon');
        const syncIcon = (theme) => {
            if (!icon) return;
            icon.className = theme === 'dark' ? 'fa-solid fa-sun' : 'fa-solid fa-moon';
        };
        syncIcon(document.documentElement.getAttribute('data-theme') || 'light');

        if (btn) {
            btn.addEventListener('click', () => {
                const current = document.documentElement.getAttribute('data-theme') || 'light';
                const next = current === 'dark' ? 'light' : 'dark';
                document.documentElement.setAttribute('data-theme', next);
                localStorage.setItem('uniconnect_theme', next);
                syncIcon(next);
            });
        }
    }

    // User Dropdown & Mobile Sidebar
    function initNavigation() {
        const userBtn = document.getElementById('userMenuBtn');
        const userMenu = document.getElementById('userDropdownMenu');
        if (userBtn && userMenu) {
            userBtn.addEventListener('click', (e) => {
                e.stopPropagation();
                userMenu.hidden = !userMenu.hidden;
            });
            document.addEventListener('click', (e) => {
                if (!userMenu.hidden && !userMenu.contains(e.target)) {
                    userMenu.hidden = true;
                }
            });
        }

        const mobileBtn = document.getElementById('mobileMenuBtn');
        const sidebar = document.getElementById('leftSidebar');
        const overlay = document.getElementById('sidebarOverlay');
        if (mobileBtn && sidebar) {
            mobileBtn.addEventListener('click', () => sidebar.classList.toggle('open'));
        }
        if (overlay && sidebar) {
            overlay.addEventListener('click', () => sidebar.classList.remove('open'));
        }
    }

    // Global Report Form
    function initReportForm() {
        const form = document.getElementById('reportForm');
        if (!form) return;
        form.addEventListener('submit', async (e) => {
            e.preventDefault();
            const payload = {
                action: 'report',
                target_type: document.getElementById('reportTargetType').value,
                target_id: parseInt(document.getElementById('reportTargetId').value, 10),
                reason: document.getElementById('reportReason').value,
                details: document.getElementById('reportDetails').value,
            };
            const res = await api('api/posts.php', {
                method: 'POST',
                body: JSON.stringify(payload),
            });
            if (res.success) {
                closeModal('reportModal');
                toast('Report submitted to moderators. Thank you.', 'success');
            } else {
                toast(res.message || 'Could not submit report.', 'error');
            }
        });
    }

    document.addEventListener('DOMContentLoaded', () => {
        initTheme();
        initNavigation();
        initReportForm();
    });

    window.UniConnect = {
        url,
        api,
        toast,
        escapeHtml,
        openModal,
        closeModal,
        openReportModal,
        csrfToken: CSRF_TOKEN,
    };
})();
