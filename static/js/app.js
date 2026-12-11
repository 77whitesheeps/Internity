/**
 * Internity - shared front-end helpers, global toast, and dashboard shell behavior (Vanilla ES6+).
 *
 * Every fetch() that mutates data MUST send the CSRF token from
 * <meta name="csrf-token" content="..."> rendered in the layout templates.
 */

const csrfToken = () =>
    document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';

/**
 * Thin wrapper around fetch() for JSON APIs.
 * @param {string} url
 * @param {RequestInit} [options]
 * @returns {Promise<any>}
 */
export async function apiFetch(url, options = {}) {
    const response = await fetch(url, {
        credentials: 'same-origin',
        ...options,
        headers: {
            Accept: 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': csrfToken(),
            ...(options.body && !(options.body instanceof FormData)
                ? { 'Content-Type': 'application/json' }
                : {}),
            ...options.headers,
        },
    });

    const data = await response.json().catch(() => ({}));
    if (!response.ok) {
        const error = new Error(data.message || `Request failed (${response.status})`);
        error.status = response.status;
        error.errors = data.errors ?? {};
        throw error;
    }
    return data;
}

/**
 * Escape untrusted text before injecting into the DOM (XSS protection).
 */
export function escapeHtml(value) {
    const div = document.createElement('div');
    div.textContent = value ?? '';
    return div.innerHTML;
}

/**
 * Display a global Bootstrap Toast notification for async operations.
 */
export function showAppToast(message, isError = false) {
    const toastEl = document.getElementById('appToast') || document.getElementById('placementToast');
    const bodyEl = document.getElementById('appToastBody') || document.getElementById('placementToastBody');
    if (!toastEl || !bodyEl || !window.bootstrap) {
        return;
    }

    toastEl.classList.remove('text-bg-success', 'text-bg-danger');
    toastEl.classList.add(isError ? 'text-bg-danger' : 'text-bg-success');
    bodyEl.textContent = message;

    window.bootstrap.Toast.getOrCreateInstance(toastEl, { delay: 3200 }).show();
}

window.apiFetch = apiFetch;
window.escapeHtml = escapeHtml;
window.showAppToast = showAppToast;

function initDashboardShell() {
    const body = document.body;
    const sidebarToggle = document.getElementById('sidebarToggle');
    const themeToggle = document.getElementById('themeToggle');
    const themeIcon = document.getElementById('themeIcon');
    const backdrop = document.getElementById('sidebarBackdrop');

    document.querySelectorAll('.sidebar-placeholder').forEach((link) => {
        link.addEventListener('click', (event) => {
            event.preventDefault();
            showAppToast('This module is scheduled for a future phase.');
        });
    });

    if (!sidebarToggle || !themeToggle || !themeIcon) {
        return;
    }

    if (localStorage.getItem('internity-sidebar') === 'collapsed') {
        body.classList.add('sidebar-collapsed');
    }

    if (localStorage.getItem('internity-theme') === 'dark') {
        body.classList.add('dark-mode');
        document.documentElement.setAttribute('data-bs-theme', 'dark');
        themeIcon.className = 'bi bi-sun-fill';
    }

    sidebarToggle.addEventListener('click', () => {
        if (window.innerWidth < 992) {
            body.classList.toggle('mobile-sidebar-open');
            return;
        }

        body.classList.toggle('sidebar-collapsed');
        localStorage.setItem(
            'internity-sidebar',
            body.classList.contains('sidebar-collapsed') ? 'collapsed' : 'expanded'
        );
    });

    backdrop?.addEventListener('click', () => {
        body.classList.remove('mobile-sidebar-open');
    });

    themeToggle.addEventListener('click', () => {
        body.classList.toggle('dark-mode');
        const isDark = body.classList.contains('dark-mode');

        document.documentElement.setAttribute('data-bs-theme', isDark ? 'dark' : 'light');
        themeIcon.className = isDark ? 'bi bi-sun-fill' : 'bi bi-moon-stars-fill';
        localStorage.setItem('internity-theme', isDark ? 'dark' : 'light');
    });

    document.addEventListener('click', (event) => {
        if (
            window.innerWidth < 992 &&
            body.classList.contains('mobile-sidebar-open') &&
            !event.target.closest('.dashboard-sidebar') &&
            !event.target.closest('#sidebarToggle')
        ) {
            body.classList.remove('mobile-sidebar-open');
        }
    });
}

document.addEventListener('DOMContentLoaded', initDashboardShell);
