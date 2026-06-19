let activeConversationId = null; // set this from chat.js when a conversation is opened
let notifPermission = false;

document.addEventListener('DOMContentLoaded', () => {
    requestNotificationPermission();
    loadInitialUnreadCounts();
    pollNotifications();
});

function requestNotificationPermission() {
    if ('Notification' in window) {
        Notification.requestPermission().then(perm => {
            notifPermission = perm === 'granted';
        });
    }
}

async function loadInitialUnreadCounts() {
    const res = await fetch('/api/get_unread_counts.php');
    const counts = await res.json();
    counts.forEach(c => updateBadge(c.sender_id, c.unread_count));
}

async function pollNotifications() {
    try {
        const res = await fetch('/api/notify_poll.php');
        const data = await res.json();

        if (data.notifications && data.notifications.length > 0) {
            data.notifications.forEach(n => {
                updateBadge(n.sender_id, n.unread_count);

                // Only pop a browser notification if that sender's chat isn't the open one
                if (n.sender_id != activeConversationId) {
                    showBrowserNotification(n.username, n.last_message);
                }
            });
        }
    } catch (err) {
        console.error('Notification poll failed:', err);
        await new Promise(r => setTimeout(r, 3000)); // back off on error
    }

    pollNotifications(); // immediately re-poll (server holds the connection)
}

function updateBadge(senderId, count) {
    const badge = document.querySelector(`.badge[data-sender-id="${senderId}"]`);
    if (badge) {
        badge.textContent = count;
        badge.style.display = count > 0 ? 'inline-block' : 'none';
    }
}

function showBrowserNotification(sender, message) {
    if (notifPermission && document.hidden) {
        new Notification(`New message from ${sender}`, { body: message });
    }
    // optional: also play a sound or show an in-page toast here
    playNotificationSound();
}

function playNotificationSound() {
    const audio = document.getElementById('notif-sound');
    if (audio) audio.play().catch(() => {});
}

// Call this from chat.js whenever a conversation is opened
function markConversationRead(senderId) {
    activeConversationId = senderId;
    fetch('/api/mark_read.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ sender_id: senderId })
    });
    updateBadge(senderId, 0);
}