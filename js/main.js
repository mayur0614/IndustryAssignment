/**
 * js/main.js — Smart Student Internship Portal
 * Client-side validation, dynamic UI updates, and utilities.
 */

"use strict";

/* ============================================================
   Utility helpers
   ============================================================ */

/**
 * Show an alert message inside a target element.
 * @param {string} containerId - ID of the container element
 * @param {string} message     - Message text
 * @param {'success'|'danger'|'info'} type - Bootstrap alert type
 */
function showAlert(containerId, message, type = 'danger') {
    const el = document.getElementById(containerId);
    if (!el) return;
    el.innerHTML = `
        <div class="alert alert-${type} d-flex align-items-center gap-2 fade-in-up" role="alert">
            <span>${type === 'success' ? '✅' : type === 'info' ? 'ℹ️' : '❌'}</span>
            <span>${message}</span>
        </div>`;
    el.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
}

/** Clear alert container */
function clearAlert(containerId) {
    const el = document.getElementById(containerId);
    if (el) el.innerHTML = '';
}

/** Show/hide loading spinner on a button */
function setLoading(btn, loading) {
    if (loading) {
        btn.dataset.origText = btn.innerHTML;
        btn.innerHTML = `<span class="spinner-border spinner-border-sm me-2"></span>Please wait…`;
        btn.disabled = true;
    } else {
        btn.innerHTML = btn.dataset.origText || btn.innerHTML;
        btn.disabled = false;
    }
}

/* ============================================================
   Validation helpers
   ============================================================ */

function isValidEmail(email) {
    return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email.trim());
}
function isValidPhone(phone) {
    return /^[0-9]{7,15}$/.test(phone.trim());
}
function markField(input, valid, msg = '') {
    input.classList.toggle('is-invalid', !valid);
    input.classList.toggle('is-valid', valid);
    const fb = input.nextElementSibling;
    if (fb && fb.classList.contains('invalid-feedback')) {
        fb.textContent = msg;
    }
}
function resetField(input) {
    input.classList.remove('is-invalid', 'is-valid');
}

/* ============================================================
   Student Registration Form Validation
   ============================================================ */
(function initRegisterForm() {
    const form = document.getElementById('registerForm');
    if (!form) return;

    form.addEventListener('submit', function (e) {
        e.preventDefault();
        clearAlert('formAlert');
        let valid = true;

        const name     = form.querySelector('#name');
        const email    = form.querySelector('#email');
        const password = form.querySelector('#password');
        const confirm  = form.querySelector('#confirm_password');
        const phone    = form.querySelector('#phone');
        const skills   = form.querySelector('#skills');

        // Name
        if (!name.value.trim()) {
            markField(name, false, 'Name is required.');
            valid = false;
        } else { markField(name, true); }

        // Email
        if (!isValidEmail(email.value)) {
            markField(email, false, 'Please enter a valid email address.');
            valid = false;
        } else { markField(email, true); }

        // Password
        if (password.value.length < 6) {
            markField(password, false, 'Password must be at least 6 characters.');
            valid = false;
        } else { markField(password, true); }

        // Confirm password
        if (confirm.value !== password.value) {
            markField(confirm, false, 'Passwords do not match.');
            valid = false;
        } else if (confirm.value) { markField(confirm, true); }

        // Phone
        if (!isValidPhone(phone.value)) {
            markField(phone, false, 'Enter a valid phone number (digits only, 7–15 chars).');
            valid = false;
        } else { markField(phone, true); }

        // Skills
        if (!skills.value.trim()) {
            markField(skills, false, 'Please enter at least one skill.');
            valid = false;
        } else { markField(skills, true); }

        if (valid) {
            setLoading(form.querySelector('[type=submit]'), true);
            form.submit();
        } else {
            showAlert('formAlert', 'Please fix the errors above before submitting.');
        }
    });
})();

/* ============================================================
   Login Form Validation
   ============================================================ */
(function initLoginForm() {
    const form = document.getElementById('loginForm');
    if (!form) return;

    form.addEventListener('submit', function (e) {
        e.preventDefault();
        clearAlert('formAlert');
        let valid = true;

        const email    = form.querySelector('#email');
        const password = form.querySelector('#password');

        if (!isValidEmail(email.value)) {
            markField(email, false, 'Please enter a valid email address.');
            valid = false;
        } else { markField(email, true); }

        if (!password.value.trim()) {
            markField(password, false, 'Password is required.');
            valid = false;
        } else { markField(password, true); }

        if (valid) {
            setLoading(form.querySelector('[type=submit]'), true);
            form.submit();
        } else {
            showAlert('formAlert', 'Please fill in all fields correctly.');
        }
    });
})();

/* ============================================================
   Application Form Validation
   ============================================================ */
(function initApplyForm() {
    const form = document.getElementById('applyForm');
    if (!form) return;

    // File name preview
    const fileInput = form.querySelector('#resume');
    if (fileInput) {
        fileInput.addEventListener('change', function () {
            const label = document.getElementById('fileLabel');
            if (label && this.files.length) {
                label.textContent = '📎 ' + this.files[0].name;
            }
        });
    }

    form.addEventListener('submit', function (e) {
        e.preventDefault();
        clearAlert('formAlert');
        let valid = true;

        const company    = form.querySelector('#company_name');
        const role       = form.querySelector('#role');
        const skills     = form.querySelector('#skills');
        const experience = form.querySelector('#experience');

        if (!company.value.trim()) {
            markField(company, false, 'Company name is required.');
            valid = false;
        } else { markField(company, true); }

        if (!role.value.trim()) {
            markField(role, false, 'Role / position is required.');
            valid = false;
        } else { markField(role, true); }

        if (!skills.value.trim()) {
            markField(skills, false, 'Skills field is required.');
            valid = false;
        } else { markField(skills, true); }

        if (!experience.value.trim()) {
            markField(experience, false, 'Please describe your experience.');
            valid = false;
        } else { markField(experience, true); }

        if (fileInput && !fileInput.files.length) {
            showAlert('formAlert', 'Please upload your resume (PDF or Word).');
            valid = false;
        }

        if (valid) {
            setLoading(form.querySelector('[type=submit]'), true);
            form.submit();
        } else {
            if (valid === false && !document.getElementById('formAlert').innerHTML) {
                showAlert('formAlert', 'Please fix the errors above.');
            }
        }
    });
})();

/* ============================================================
   Recruiter — Status Update (inline select change)
   ============================================================ */
(function initStatusUpdate() {
    document.querySelectorAll('.status-select').forEach(function (sel) {
        sel.addEventListener('change', function () {
            const appId  = this.dataset.appId;
            const status = this.value;
            const badge  = document.getElementById('badge_' + appId);
            const row    = this.closest('tr');

            fetch('../recruiter/update_status.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ app_id: appId, status: status })
            })
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    // Update badge without page reload
                    if (badge) {
                        const classMap = {
                            Pending:  'badge-pending',
                            Selected: 'badge-selected',
                            Rejected: 'badge-rejected'
                        };
                        badge.className = 'status-badge ' + (classMap[status] || '');
                        badge.textContent = status;
                    }
                    showToast('Status updated to ' + status, 'success');
                } else {
                    showToast('Failed to update status.', 'error');
                }
            })
            .catch(() => showToast('Network error.', 'error'));
        });
    });
})();

/* ============================================================
   Toast notification (lightweight, no extra library)
   ============================================================ */
function showToast(message, type = 'success') {
    let container = document.getElementById('toastContainer');
    if (!container) {
        container = document.createElement('div');
        container.id = 'toastContainer';
        container.style.cssText =
            'position:fixed;top:1rem;right:1rem;z-index:9999;display:flex;flex-direction:column;gap:.5rem;';
        document.body.appendChild(container);
    }

    const colors = { success: '#059669', error: '#DC2626', info: '#2563EB' };
    const toast  = document.createElement('div');
    toast.style.cssText = `
        background:#fff;border:1px solid #E2E8F0;border-left:4px solid ${colors[type] || colors.info};
        border-radius:10px;padding:.7rem 1rem;font-size:.85rem;font-weight:500;
        box-shadow:0 4px 16px rgba(0,0,0,.1);min-width:220px;
        animation:fadeInUp .3s ease;font-family:'Plus Jakarta Sans',sans-serif;
    `;
    toast.textContent = message;
    container.appendChild(toast);

    setTimeout(() => {
        toast.style.opacity = '0';
        toast.style.transition = 'opacity .3s';
        setTimeout(() => toast.remove(), 300);
    }, 3000);
}

/* ============================================================
   Search / Filter (client-side, recruiter dashboard)
   ============================================================ */
(function initSearch() {
    const searchInput  = document.getElementById('searchInput');
    const filterRole   = document.getElementById('filterRole');
    const filterStatus = document.getElementById('filterStatus');
    const tableBody    = document.getElementById('appTableBody');

    if (!tableBody) return;

    function filterTable() {
        const query  = (searchInput  ? searchInput.value.toLowerCase()  : '');
        const role   = (filterRole   ? filterRole.value.toLowerCase()   : '');
        const status = (filterStatus ? filterStatus.value.toLowerCase() : '');

        tableBody.querySelectorAll('tr').forEach(function (row) {
            const text    = row.textContent.toLowerCase();
            const rowRole = (row.dataset.role   || '').toLowerCase();
            const rowStat = (row.dataset.status || '').toLowerCase();

            const matchQ = !query  || text.includes(query);
            const matchR = !role   || rowRole.includes(role);
            const matchS = !status || rowStat === status;

            row.style.display = (matchQ && matchR && matchS) ? '' : 'none';
        });
    }

    if (searchInput)  searchInput.addEventListener('input',  filterTable);
    if (filterRole)   filterRole.addEventListener('change',  filterTable);
    if (filterStatus) filterStatus.addEventListener('change', filterTable);
})();

/* ============================================================
   Toggle password visibility
   ============================================================ */
document.querySelectorAll('.toggle-password').forEach(function (btn) {
    btn.addEventListener('click', function () {
        const target = document.querySelector(this.dataset.target);
        if (!target) return;
        const isPass = target.type === 'password';
        target.type = isPass ? 'text' : 'password';
        this.textContent = isPass ? '🙈' : '👁️';
    });
});

// ============================================================
// Dark Mode Toggle — Module 12 (Dange Nupur)
// ============================================================
function toggleTheme() {
    const html = document.documentElement;
    const current = html.getAttribute('data-theme');
    const next = current === 'dark' ? 'light' : 'dark';
    html.setAttribute('data-theme', next);
    const btn = document.getElementById('themeToggle') || document.querySelector('[onclick="toggleTheme()"]');
    if (btn) btn.textContent = next === 'dark' ? '☀️' : '🌙';
    sessionStorage.setItem('theme', next);
}

// Restore theme on load
(function() {
    const saved = sessionStorage.getItem('theme');
    if (saved) {
        document.documentElement.setAttribute('data-theme', saved);
        const btn = document.querySelector('[onclick="toggleTheme()"]');
        if (btn) btn.textContent = saved === 'dark' ? '☀️' : '🌙';
    }
})();

// ============================================================
// Notification Bell Auto-Polling (every 30s) — Module 3 (Borade Pranjal)
// ============================================================
function pollNotifications() {
    fetch('../api/notifications.php')
        .then(r => r.json())
        .then(data => {
            const badges = document.querySelectorAll('.notif-badge');
            badges.forEach(b => {
                b.textContent = data.count;
                b.style.display = data.count > 0 ? 'inline' : 'none';
            });
        })
        .catch(() => {});
}
if (document.querySelector('.notif-badge')) {
    setInterval(pollNotifications, 30000);
}
