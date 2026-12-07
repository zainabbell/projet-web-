/**
 * HomeCare Technician Dashboard Interactions
 * Uses fetch() + JSON to accept or start interventions asynchronously.
 */
(function () {
    'use strict';

    const esc = window.HomeCare.escapeHtml;
    const buttons = document.querySelectorAll('[data-tech-status-btn]');

    buttons.forEach(function (btn) {
        btn.addEventListener('click', async function () {
            const requestId = parseInt(btn.getAttribute('data-request-id') || '0', 10);
            const nextStatus = btn.getAttribute('data-next-status') || '';
            if (!requestId || !nextStatus) return;

            btn.disabled = true;
            const originalLabel = btn.textContent;
            btn.textContent = 'Saving...';

            try {
                const response = await fetch('index.php?route=api/update-request-status', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-Token': window.HomeCare.getCsrfToken(),
                    },
                    body: JSON.stringify({
                        request_id: requestId,
                        status: nextStatus,
                    }),
                });

                const data = await response.json();
                if (!response.ok || !data.success) {
                    window.alert(data.error || 'Could not update status.');
                    btn.disabled = false;
                    btn.textContent = originalLabel;
                    return;
                }

                const badge = document.getElementById('job-badge-' + requestId);
                if (badge) {
                    badge.className = 'badge ' + esc(data.badge_class);
                    badge.textContent = data.status_label;
                }

                if (data.status === 'confirmed') {
                    btn.setAttribute('data-next-status', 'in_progress');
                    btn.className = 'btn btn-primary btn-sm';
                    btn.textContent = 'Start Work';
                    btn.disabled = false;
                } else {
                    const link = document.createElement('a');
                    link.className = 'btn btn-outline btn-sm';
                    link.href = 'index.php?route=technician/assignment-detail&id=' + requestId;
                    link.textContent = 'Open Report';
                    btn.replaceWith(link);
                }
            } catch (err) {
                window.alert('Network error while updating status.');
                btn.disabled = false;
                btn.textContent = originalLabel;
            }
        });
    });
})();
