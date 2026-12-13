/**
 * UniConnect - Notification & Unread Badge Polling
 */
(function () {
    'use strict';

    async function refreshBadges() {
        if (!document.getElementById('notifBadge') && !document.getElementById('msgBadge')) {
            return;
        }
        try {
            const res = await UniConnect.api('api/notifications.php?action=counts');
            if (!res.success) return;

            const notifBadge = document.getElementById('notifBadge');
            if (notifBadge) {
                const n = Number(res.notifications || 0);
                notifBadge.textContent = n;
                notifBadge.hidden = n <= 0;
            }

            const msgBadge = document.getElementById('msgBadge');
            if (msgBadge) {
                const m = Number(res.messages || 0);
                msgBadge.textContent = m;
                msgBadge.hidden = m <= 0;
            }
        } catch (_) {
            // Silently ignore transient network errors
        }
    }

    document.addEventListener('DOMContentLoaded', () => {
        setInterval(refreshBadges, 15000);
    });

    window.UniConnectNotifications = { refreshBadges };
})();
