    </div><!-- end page-content -->
</div><!-- end main-content -->

<script>
// Initialize Feather Icons
feather.replace();

// Notification dropdown toggle
document.getElementById('notif-btn')?.addEventListener('click', function(e) {
    e.stopPropagation();
    const dd = document.getElementById('notif-dropdown');
    dd.style.display = dd.style.display === 'none' ? 'block' : 'none';
});
document.addEventListener('click', function() {
    const dd = document.getElementById('notif-dropdown');
    if (dd) dd.style.display = 'none';
});

function markAllRead() {
    fetch('<?= APP_URL ?>/api/notifications.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({action: 'mark_all_read'})
    }).then(() => {
        document.querySelectorAll('.notification-dot').forEach(el => el.remove());
        document.getElementById('notif-dropdown').innerHTML = `
            <div style="padding:24px;text-align:center;color:var(--ink-soft);font-size:14px;">All caught up!</div>`;
    });
}

// Global toast helper
window.Toast = (icon, title, text) => {
    Swal.fire({ icon, title, text, toast: true, position: 'top-end', showConfirmButton: false, timer: 3000, timerProgressBar: true });
};

// AJAX helper
window.ajaxPost = async (url, data) => {
    const res = await fetch(url, {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify(data)
    });
    return res.json();
};

// Delete confirmation
window.confirmDelete = (message, callback) => {
    Swal.fire({
        title: 'Are you sure?',
        text: message || 'This action cannot be undone.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#e11d48',
        cancelButtonColor: '#64748b',
        confirmButtonText: 'Yes, delete it!'
    }).then(result => {
        if (result.isConfirmed) callback();
    });
};
</script>
</body>
</html>
