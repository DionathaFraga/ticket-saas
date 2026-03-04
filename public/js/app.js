/**
 * TicketSaaS - Main JavaScript
 */

// CSRF Token
function getCsrf() {
    const el = document.querySelector('input[name="_csrf"]');
    return el ? el.value : '';
}

// Notifications polling
function pollNotifications() {
    fetch('/api/notifications')
        .then(r => r.json())
        .then(data => {
            const badge = document.querySelector('.notification-badge');
            if (badge) {
                badge.textContent = data.count;
                badge.style.display = data.count > 0 ? 'flex' : 'none';
            }
        })
        .catch(() => {});
}

// Mark all notifications as read
function markAllRead() {
    fetch('/notifications/read', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: '_csrf=' + getCsrf()
    }).then(() => pollNotifications());
}

// Auto-dismiss alerts after 5 seconds
document.querySelectorAll('.alert').forEach(alert => {
    setTimeout(() => {
        alert.style.transition = 'opacity 0.5s';
        alert.style.opacity = '0';
        setTimeout(() => alert.remove(), 500);
    }, 5000);
});

// Global search
const globalSearch = document.getElementById('globalSearch');
if (globalSearch) {
    globalSearch.addEventListener('keypress', function(e) {
        if (e.key === 'Enter') {
            window.location.href = '/tickets?search=' + encodeURIComponent(this.value);
        }
    });
}

// Select all checkboxes
const selectAll = document.getElementById('selectAll');
if (selectAll) {
    selectAll.addEventListener('change', function() {
        document.querySelectorAll('input[name="selected[]"]').forEach(cb => {
            cb.checked = this.checked;
        });
    });
}

// Poll notifications every 30s
if (document.querySelector('.notification-badge')) {
    setInterval(pollNotifications, 30000);
}

// Confirm delete actions
document.querySelectorAll('[data-confirm]').forEach(el => {
    el.addEventListener('click', function(e) {
        if (!confirm(this.dataset.confirm || 'Tem certeza?')) {
            e.preventDefault();
        }
    });
});

// Global dropdown close on outside click
document.addEventListener('click', function(e) {
    if (!e.target.closest('.dropdown')) {
        document.querySelectorAll('.dropdown-menu.show').forEach(function(m) {
            m.classList.remove('show');
            m.style.removeProperty('bottom');
            m.style.removeProperty('top');
        });
    }
});

// Smart dropdown positioning - flip up if near bottom of viewport
document.addEventListener('click', function(e) {
    var btn = e.target.closest('.dropdown button, .dropdown .dropdown-toggle');
    if (!btn) return;
    var menu = btn.parentElement.querySelector('.dropdown-menu');
    if (!menu) return;

    // Wait for show class to be applied
    setTimeout(function() {
        if (!menu.classList.contains('show')) return;
        var rect = menu.getBoundingClientRect();
        var viewportH = window.innerHeight;
        // If dropdown goes below viewport, flip it up
        if (rect.bottom > viewportH && rect.top > rect.height) {
            menu.style.top = 'auto';
            menu.style.bottom = '100%';
        }
    }, 10);
}, true);

// Sidebar active state
const currentPath = window.location.pathname;
document.querySelectorAll('.nav-link[href]').forEach(link => {
    if (link.getAttribute('href') === currentPath) {
        link.classList.add('active');
    }
});

console.log('TicketSaaS loaded');
