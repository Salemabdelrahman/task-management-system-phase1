// Notification System
document.addEventListener('DOMContentLoaded', function() {
    checkNotifications();
    setInterval(checkNotifications, 5000);

    window.markRead = function(id, link) {
        fetch('../backend/api/notifications.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({id: id})
        }).then(() => {
            if(link && link !== 'null') window.location.href = link;
        });
    };
});

let lastCount = 0;
const notifSound = new Audio('https://actions.google.com/sounds/v1/alarms/beep_short.ogg');

function checkNotifications() {
    fetch('../backend/api/notifications.php')
    .then(res => res.json())
    .then(response => {
        if(response.data) {
            updateNotificationUI(response.data);
            
            // Play sound if new notification arrived
            if(response.data.length > lastCount) {
                notifSound.play().catch(e => {
                    console.log('Audio Autoplay Blocked. User interaction required first.', e);
                });
            }
            lastCount = response.data.length;
        }
    })
    .catch(err => console.error('Notification Poll Error:', err));
}

function updateNotificationUI(notifications) {
    const badge = document.querySelector('.notification-badge');
    const list = document.querySelector('.notification-list');
    
    if(!badge || !list) return;

    // Update Badge
    if(notifications.length > 0) {
        badge.innerText = notifications.length;
        badge.style.display = 'block';
    } else {
        badge.style.display = 'none';
        badge.innerText = '0';
    }

    // Update Dropdown List
    list.innerHTML = '';
    if(notifications.length === 0) {
        list.innerHTML = '<li><span class="dropdown-item text-muted text-center small">لا توجد إشعارات جديدة</span></li>';
        return;
    }

    notifications.forEach(n => {
        // Safe link handling
        const linkAction = n.link ? `onclick="markRead(${n.id}, '${n.link}')"` : `onclick="markRead(${n.id}, null)"`;
        
        const html = `
            <li>
                <a class="dropdown-item d-flex align-items-center gap-2" href="#" ${linkAction}>
                    <div class="bg-primary bg-opacity-10 text-primary rounded-circle d-flex align-items-center justify-content-center" style="width:32px;height:32px;flex-shrink:0">
                        <i class="fas fa-bell small"></i>
                    </div>
                    <div class="flex-grow-1">
                        <p class="mb-0 small fw-bold text-wrap text-start" style="font-size:0.85rem">${n.message}</p>
                        <small class="text-muted d-block text-start" style="font-size:0.75rem">${new Date(n.created_at).toLocaleTimeString()}</small>
                    </div>
                </a>
            </li>
        `;
        list.innerHTML += html;
    });
}
