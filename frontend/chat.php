<?php
require '../backend/includes/db.php';
require '../backend/includes/auth.php';
require '../backend/includes/functions.php';

requireLogin();
$role = $_SESSION['role'];
$username = $_SESSION['username'];
$userId = $_SESSION['user_id'];
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>الدردشة - نظام إدارة المهام</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.rtl.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .chat-container {
            display: flex;
            height: calc(100vh - 120px);
            background: white;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(0,0,0,0.08);
            border: 1px solid rgba(0,0,0,0.05);
        }
        .contacts-sidebar {
            width: 300px;
            border-left: 1px solid #555;
            display: flex;
            flex-direction: column;
            background: #777; /* User requested grey */
            color: white;
        }
        .contacts-header {
            padding: 1rem;
            border-bottom: 1px solid #666;
            background: #777; /* Unified grey */
        }
        .contacts-header h6 {
            color: white !important;
        }
        .contacts-list {
            flex-grow: 1;
            overflow-y: auto;
            list-style: none;
            padding: 0;
            margin: 0;
        }
        .contact-item {
            padding: 1rem;
            border-bottom: 1px solid #f0f0f0;
            cursor: pointer;
            transition: all 0.2s;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .contact-item:hover {
            background: rgba(255,255,255,0.1);
        }
        .contact-item.active {
            background: rgba(255,255,255,0.2);
            border-right: 4px solid #fff;
        }
        .contact-item .fw-bold {
            color: white;
        }
        .contact-item .text-muted {
            color: rgba(255,255,255,0.7) !important;
        }
        .contacts-list .text-muted {
            color: rgba(255,255,255,0.8) !important;
        }
        .contact-avatar {
            width: 40px; height: 40px;
            background: #e9ecef;
            border-radius: 50%;
            display: flex;
            align-items: center; justify-content: center;
            color: #6c757d;
            font-weight: bold;
        }
        .chat-area {
            flex-grow: 1;
            display: flex;
            flex-direction: column;
            background: #fff;
        }
        .chat-header {
            padding: 0.75rem 1rem;
            border-bottom: 1px solid #e2e8f0;
            background: #f0f2f5; /* WhatsApp header grey */
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .chat-header h6 {
            color: #111b21;
        }
        .messages-box {
            flex-grow: 1;
            padding: 1.5rem;
            overflow-y: auto;
            background-color: #efeae2; /* WhatsApp-like light beige background */
            background-image: url('https://user-images.githubusercontent.com/15075759/28719144-86dc0f70-73b1-11e7-911d-60d70fcded21.png'); /* Classic WhatsApp subtle pattern */
            background-repeat: repeat;
            display: flex;
            flex-direction: column;
        }
        .message-row {
            display: flex;
            margin-bottom: 0.5rem;
            width: 100%;
        }
        .message-row.mine {
            justify-content: flex-end;
        }
        .message-row.theirs {
            justify-content: flex-start;
        }
        .message-bubble {
            max-width: 75%;
            padding: 0.5rem 0.75rem;
            border-radius: 8px;
            position: relative;
            font-size: 0.9rem;
            line-height: 1.4;
            box-shadow: 0 1px 0.5px rgba(0,0,0,0.13);
        }
        .message-row.mine .message-bubble {
            background: #e7ffdb; /* WhatsApp light green for sent */
            color: #111b21;
            border-top-left-radius: 8px;
            border-top-right-radius: 0; /* Tail effect start */
        }
        .message-row.theirs .message-bubble {
            background: #ffffff; /* White for received */
            color: #111b21;
            border-top-left-radius: 0;
            border-top-right-radius: 8px;
            border: none;
        }
        .message-time {
            font-size: 0.7rem;
            opacity: 0.5;
            margin-top: 2px;
            display: block;
            text-align: left;
        }
        .message-row.mine .message-time {
            text-align: right;
        }
        .chat-input-area {
            padding: 1rem;
            border-top: 1px solid #f0f0f0;
            background: white;
            display: flex;
            gap: 10px;
        }
        .empty-state {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            height: 100%;
            color: #aaa;
        }
        .empty-state i { font-size: 3rem; margin-bottom: 1rem; opacity: 0.5; }
    </style>
</head>
<body>
    <div class="dashboard-wrapper">
        <!-- Sidebar -->
        <?php 
        $currentPage = 'chat';
        include 'includes/sidebar.php'; 
        ?>

        <!-- Main Content -->
        <main class="main-content">
            <!-- Navbar -->
            <nav class="top-navbar mb-3">
                <div class="d-flex justify-content-between w-100 align-items-center">
                    <div>
                        <h4 class="mb-0">الدردشة والمراسلات</h4>
                        <small class="text-muted">تواصل مع فريق العمل</small>
                    </div>
                    
                    <div class="dropdown">
                        <a href="#" class="d-flex align-items-center gap-2 text-decoration-none text-dark" data-bs-toggle="dropdown">
                            <div class="text-end">
                                <div class="fw-bold"><?php echo htmlspecialchars($username); ?></div>
                                <small class="text-muted"><?php echo translateRole($role); ?></small>
                            </div>
                            <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center" style="width:40px;height:40px;">
                                <?php echo strtoupper(substr($username,0,1)); ?>
                            </div>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end shadow border-0">
                            <li><h6 class="dropdown-header">حسابي</h6></li>
                            <li><a class="dropdown-item" href="profile.php"><i class="fas fa-user me-2"></i> الملف الشخصي</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item text-danger" href="logout.php"><i class="fas fa-sign-out-alt me-2"></i> تسجيل خروج</a></li>
                        </ul>
                    </div>
                </div>
            </nav>

            <div class="chat-container">
                <!-- Contacts Pane -->
                <div class="contacts-sidebar">
                    <div class="contacts-header">
                        <h6 class="mb-0 fw-bold">جهات الاتصال</h6>
                    </div>
                    <ul class="contacts-list" id="contactsList">
                        <!-- Loaded via JS -->
                        <div class="text-center py-4 text-muted small">جاري التحميل...</div>
                    </ul>
                </div>

                <!-- Chat Pane -->
                <div class="chat-area">
                    <div id="chatDefault" class="empty-state">
                        <i class="fas fa-comments"></i>
                        <p>اختر محادثة للبدء</p>
                    </div>

                    <div id="chatWindow" style="display:none; height:100%; flex-direction:column;">
                        <div class="chat-header">
                            <div class="d-flex align-items-center gap-2">
                                <div class="contact-avatar bg-primary text-white" id="currentChatAvatar">A</div>
                                <div>
                                    <h6 class="mb-0 fw-bold" id="currentChatName">--</h6>
                                    <small class="text-muted" id="currentChatRole">--</small>
                                </div>
                            </div>
                        </div>

                        <div class="messages-box" id="messagesBox">
                            <!-- Loaded via JS -->
                        </div>

                        <div class="chat-input-area">
                            <input type="text" id="messageInput" class="form-control" placeholder="اكتب رسالتك هنا..." onkeydown="if(event.key==='Enter') sendMessage()">
                            <button class="btn btn-primary px-4" onclick="sendMessage()"><i class="fas fa-paper-plane"></i></button>
                        </div>
                    </div>
                </div>
            </div>

        </main>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        let currentUserId = <?php echo $userId; ?>;
        let currentConversationId = null;
        let pollingInterval = null;
        let contactsPollingInterval = null;
        let lastTotalUnread = 0;
        
        // Simple "Ping" notification sound (Base64 MP3)
        const notifySound = new Audio("data:audio/mp3;base64,//uQRAAAAWMSLwUIYAAsYkXgoQwAEaYLWfkWgAI0wWs/ItAAAG1xUAALDkAAXG1iAAQA//uQRAAAAWMSLwUIYAAsYkXgoQwAEaYLWfkWgAI0wWs/ItAAAG1xUAALDkAAXG1iAAQA//uQRAAAAWMSLwUIYAAsYkXgoQwAEaYLWfkWgAI0wWs/ItAAAG1xUAALDkAAXG1iAAQA//uQRAAAAWMSLwUIYAAsYkXgoQwAEaYLWfkWgAI0wWs/ItAAAG1xUAALDkAAXG1iAAQA"); 
        // Note: The above is a placeholder. I will use a real short beep base64 below.
        // Real short "beep"
        const audioCtx = new (window.AudioContext || window.webkitAudioContext)();
        function playNotificationSound() {
            // Use Web Audio API for a nice generated "WhatsApp-like" tone
            const oscillator = audioCtx.createOscillator();
            const gainNode = audioCtx.createGain();
            
            oscillator.type = 'sine';
            oscillator.frequency.setValueAtTime(880, audioCtx.currentTime); // High pitch
            oscillator.frequency.exponentialRampToValueAtTime(440, audioCtx.currentTime + 0.1); // Drop

            gainNode.gain.setValueAtTime(0.5, audioCtx.currentTime);
            gainNode.gain.exponentialRampToValueAtTime(0.01, audioCtx.currentTime + 0.1);

            oscillator.connect(gainNode);
            gainNode.connect(audioCtx.destination);

            oscillator.start();
            oscillator.stop(audioCtx.currentTime + 0.1);
        }


        document.addEventListener('DOMContentLoaded', () => {
            loadContacts();
            // Poll contacts every 5 seconds for new messages/badges
            contactsPollingInterval = setInterval(loadContacts, 5000);
            
            // Allow audio context to resume on interaction
            document.body.addEventListener('click', function() {
                if(audioCtx.state === 'suspended') audioCtx.resume();
            }, {once:true});
        });

        function loadContacts() {
            fetch('../backend/api/chat_contacts.php')
                .then(res => res.json())
                .then(contacts => {
                    const list = document.getElementById('contactsList');
                    // list.innerHTML = ''; // Don't clear to prevent flicker, use diff or just rebuild
                    let html = '';

                    if (!Array.isArray(contacts)) {
                        console.error('Invalid contacts format:', contacts);
                        list.innerHTML = '<div class="text-danger text-center py-4">خطأ في تحميل البيانات</div>';
                        return;
                    }
                    
                    if(contacts.length === 0) {
                        list.innerHTML = '<div class="text-center py-4 text-muted small">لا يوجد جهات اتصال متاحة</div>';
                        return;
                    }

                    let currentTotalUnread = 0;

                    contacts.forEach(user => {
                        const activeClass = (currentChatUser && currentChatUser.id === user.id) ? 'active' : '';
                        const unreadBadge = user.unread_count > 0 
                            ? `<span class="badge bg-success rounded-pill ms-2 shadow-sm scale-in">${user.unread_count}</span>` 
                            : '';
                        
                        if(user.unread_count > 0) currentTotalUnread += parseInt(user.unread_count);

                        html += `
                            <li class="contact-item ${activeClass}" onclick="startChat(${user.id}, '${user.username}', '${user.type}')">
                                <div class="contact-avatar position-relative">
                                    ${user.username.charAt(0).toUpperCase()}
                                    ${user.unread_count > 0 ? '<span class="position-absolute top-0 start-100 translate-middle p-1 bg-danger border border-light rounded-circle"><span class="visually-hidden">New alerts</span></span>' : ''}
                                </div>
                                <div class="flex-grow-1">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div class="fw-bold">${user.username}</div>
                                        ${unreadBadge}
                                    </div>
                                    <small class="text-muted" style="font-size:0.75rem">${translateRole(user.type || 'employee')}</small>
                                </div>
                            </li>
                        `;
                    });

                    // Only update DOM if changed significantly or just always update for simplicity
                    list.innerHTML = html;

                    // Sound Logic
                    if(currentTotalUnread > lastTotalUnread) {
                        playNotificationSound();
                    }
                    lastTotalUnread = currentTotalUnread;
                })
                .catch(err => console.error(err));
        }

        let currentChatUser = null;

        function startChat(targetId, name, role) {
            currentChatUser = { id: targetId, name: name };
            
            // UI Update
            document.getElementById('chatDefault').style.display = 'none';
            document.getElementById('chatWindow').style.display = 'flex';
            document.getElementById('currentChatName').textContent = name;
            document.getElementById('currentChatRole').textContent = translateRole(role);
            document.getElementById('currentChatAvatar').textContent = name.charAt(0).toUpperCase();

            // Clear previous chat
            document.getElementById('messagesBox').innerHTML = '<div class="text-center py-3"><div class="spinner-border spinner-border-sm"></div></div>';
            
            // Stop previous polling
            if(pollingInterval) clearInterval(pollingInterval);

            // Get Conversation ID
            fetch('../backend/api/get_conversation_id.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({ target_user_id: targetId })
            })
            .then(res => res.json())
            .then(data => {
                if(data.error) {
                    alert(data.error);
                    return;
                }
                currentConversationId = data.conversation_id;
                markAsRead(currentConversationId); // Mark as read immediately
                loadMessages();
                pollingInterval = setInterval(() => {
                    loadMessages();
                    markAsRead(currentConversationId); // Keep marking as read while open
                }, 3000); 
            });
        }

        function markAsRead(convId) {
            if(!convId) return;
            fetch('../backend/api/messages.php', {
                method: 'PUT',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({ conversation_id: convId })
            }).then(() => {
                // Should we decrement local counter? 
                // The next poll of loadContacts will handle it.
            });
        }

        function loadMessages() {
            if(!currentConversationId) return;

            fetch(`../backend/api/messages.php?conversation_id=${currentConversationId}`)
            .then(res => res.json())
            .then(messages => {
                const box = document.getElementById('messagesBox');
                // Check if user is near bottom to auto-scroll
                // const isNearBottom = box.scrollHeight - box.scrollTop - box.clientHeight < 100;

                let html = '';
                if(messages.length === 0) {
                    html = '<div class="text-center text-muted mt-5 small">ابدأ المحادثة الآن...</div>';
                } else {
                    messages.forEach(msg => {
                        const isMine = msg.sender_id == currentUserId;
                        const msgClass = isMine ? 'mine' : 'theirs';
                        // Double check icon?
                        const statusIcon = isMine ? (msg.is_read == 1 ? '<i class="fas fa-check-double text-primary small ms-1"></i>' : '<i class="fas fa-check small ms-1"></i>') : '';

                        html += `
                            <div class="message-row ${msgClass}">
                                <div class="message-bubble">
                                    <div class="text">${msg.message}</div>
                                    <div class="d-flex justify-content-end align-items-center mt-1">
                                        <span class="message-time ms-1">${formatTime(msg.created_at)}</span>
                                        ${statusIcon}
                                    </div>
                                </div>
                            </div>
                        `;
                    });
                }
                
                if(box.innerHTML !== html) {
                     box.innerHTML = html;
                     box.scrollTop = box.scrollHeight; // Always scroll to bottom for now
                }
            });
        }

        function sendMessage() {
            const input = document.getElementById('messageInput');
            const txt = input.value.trim();
            if(!txt || !currentConversationId) return;

            input.value = ''; // Clear early

            fetch('../backend/api/messages.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({
                    conversation_id: currentConversationId,
                    message: txt
                })
            })
            .then(res => res.json())
            .then(data => {
                if(data.success) {
                    playNotificationSound(); // Play sound for self? No usually.
                    loadMessages(); 
                } else {
                    alert('Error sending message');
                }
            });
        }

        function formatTime(sqlDate) {
            const d = new Date(sqlDate);
            return d.toLocaleTimeString([], {hour: '2-digit', minute:'2-digit'});
        }

        function translateRole(r){
             const map = {'admin':'مدير عام', 'manager':'مدير قسم', 'employee':'موظف'};
             return map[r]||r;
        }
    </script>
</body>
</html>
