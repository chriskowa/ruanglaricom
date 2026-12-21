@push('scripts')
<script>
    // Authentication status
    const isAuthenticated = @json(auth()->check());
    const baseUrl = @json(url('/'));
    const storageBase = @json(asset('storage/'));
    const defaultAvatar = @json(asset('images/avatar/1.jpg'));
    const authId = @json(auth()->id() ?: 0);
    const authAvatar = @json(auth()->user() ? auth()->user()->avatar_url : asset('images/avatar/1.jpg'));
    const authName = @json(auth()->user() ? auth()->user()->name : '');
    const authRole = @json(auth()->user() ? auth()->user()->role : '');
    const chatEnabled = isAuthenticated && authRole !== 'eo';

    // Chatbox toggle
    document.getElementById('chatbox-toggle')?.addEventListener('click', function() {
        document.querySelector('.chatbox').classList.toggle('active');
    });

    // Notification realtime polling
    let notificationCheckInterval;
    
    function formatNotificationDate(dateString) {
        const date = new Date(dateString);
        const day = String(date.getDate()).padStart(2, '0');
        const month = String(date.getMonth() + 1).padStart(2, '0');
        const year = date.getFullYear();
        const hours = String(date.getHours()).padStart(2, '0');
        const minutes = String(date.getMinutes()).padStart(2, '0');
        const seconds = String(date.getSeconds()).padStart(2, '0');
        return `${day}/${month}/${year}, ${hours}.${minutes}.${seconds}`;
    }
    
    function getNotificationUrl(notif) {
        if (notif.reference_type === 'Post' && notif.reference_id) {
            return @json(route("feed.index")) + '#post-' + notif.reference_id;
        }
        if (notif.reference_type === 'EventSubmission' && notif.reference_id && authRole === 'admin') {
            return @json(route('admin.event-submissions.show', ':id')).replace(':id', notif.reference_id);
        }
        if ((notif.reference_type === 'MasterGpx' || notif.type === 'gpx_submission' || notif.type === 'gpx_title_suggestion') && notif.reference_id) {
            if (authRole === 'admin') {
                if (notif.type === 'gpx_title_suggestion') {
                    return @json(route('admin.master-gpx.index', ['tab' => 'suggestions']));
                }
                return @json(route('admin.master-gpx.index'));
            }
            return @json(route('gpx.show', ':id')).replace(':id', notif.reference_id);
        }
        if (notif.reference_type === 'App\\Models\\Marketplace\\MarketplaceOrder' || notif.reference_type === 'MarketplaceOrder' || notif.type === 'marketplace_order_paid' || notif.type === 'marketplace_sale') {
            if (authRole === 'admin' && notif.reference_id) {
                return @json(route('admin.marketplace.orders.show', ':id')).replace(':id', notif.reference_id);
            }
            if (notif.reference_id) {
                return @json(route('marketplace.orders.show', ':id')).replace(':id', notif.reference_id);
            }
        }
        if (notif.reference_type === 'App\\Models\\RunningAnalysis\\AnalysisRequest') {
            if (authRole === 'admin' && notif.reference_id) {
                return @json(route('admin.running-analysis.requests.show', ':id')).replace(':id', notif.reference_id);
            }
            if (notif.reference_id) {
                return @json(route('runner.analysis-requests.index'));
            }
        }
        return @json(route("notifications.index"));
    }
    
    function checkNotifications() {
        if (!isAuthenticated) return;

        fetch(@json(route("notifications.unread", [], false)))
            .then(response => {
                if (response.status === 401) return null;
                return response.json();
            })
            .then(data => {
                if (!data) return;

                const countBadge = document.querySelector('.notification-count');
                const notificationList = document.getElementById('notification-list');
                
                if (data.count > 0) {
                    countBadge.textContent = data.count;
                    countBadge.classList.remove('d-none');
                    
                    // Update notification list
                    if (notificationList && data.notifications && data.notifications.length > 0) {
                        notificationList.innerHTML = '';
                        data.notifications.forEach(notif => {
                            const li = document.createElement('li');
                            const notificationUrl = getNotificationUrl(notif);
                            li.innerHTML = `
                                <div class="timeline-panel">
                                    <div class="media-body">
                                        <h6 class="mb-1">
                                            <a href="${notificationUrl}" class="text-dark text-decoration-none notification-link" data-notification-id="${notif.id}">
                                                ${notif.title}
                                            </a>
                                        </h6>
                                        <small class="d-block">
                                            <a href="${notificationUrl}" class="text-dark text-decoration-none notification-link" data-notification-id="${notif.id}">
                                                ${notif.message}
                                            </a>
                                        </small>
                                        <small class="d-block text-muted">${formatNotificationDate(notif.created_at)}</small>
                                    </div>
                                </div>
                            `;
                            notificationList.appendChild(li);
                        });
                    }
                } else {
                    countBadge.classList.add('d-none');
                    const dropdownMenu = document.getElementById('notification-dropdown-menu');
                    const keepOpenList = dropdownMenu && dropdownMenu.classList.contains('show') && notificationList && notificationList.querySelector('.notification-link');
                    if (notificationList && !keepOpenList) {
                        notificationList.innerHTML = '<li class="text-center p-3"><p class="text-muted mb-0">Tidak ada notifikasi</p></li>';
                    }
                }
            })
            .catch(error => console.error('Error checking notifications:', error));
    }

    let isMarkingHeaderNotifsRead = false;
    function markAllHeaderNotificationsRead() {
        if (!isAuthenticated || isMarkingHeaderNotifsRead) return;
        const countBadge = document.querySelector('.notification-count');
        if (!countBadge || countBadge.classList.contains('d-none')) return;

        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
        if (!csrfToken) return;

        isMarkingHeaderNotifsRead = true;
        fetch(@json(route("notifications.read-all", [], false)), {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': csrfToken,
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            }
        })
        .then(response => {
            if (response.ok) {
                countBadge.textContent = '0';
                countBadge.classList.add('d-none');
            }
        })
        .catch(error => console.error('Error marking notifications as read:', error))
        .finally(() => {
            isMarkingHeaderNotifsRead = false;
        });
    }
    
    // Check notifications every 30 seconds (only when authenticated)
    const notificationDropdownTrigger = document.getElementById('notification-dropdown');
    if (notificationDropdownTrigger) {
        if (isAuthenticated) {
            checkNotifications();
            notificationCheckInterval = setInterval(checkNotifications, 30000);
            notificationDropdownTrigger.addEventListener('show.bs.dropdown', markAllHeaderNotificationsRead);
        }
    }
    
    // Handle notification click - mark as read
    document.addEventListener('click', function(e) {
        if (e.target.closest('.notification-link')) {
            const link = e.target.closest('.notification-link');
            const notificationId = link.dataset.notificationId;
            
            if (notificationId) {
                e.preventDefault(); // Prevent default link behavior
                
                // Mark as read via AJAX first
                fetch(`/notifications/${notificationId}/read`, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                        'Content-Type': 'application/json',
                        'Accept': 'application/json'
                    }
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        // Update count and notification list
                        checkNotifications();
                        // Now navigate to the link
                        window.location.href = link.href;
                    } else {
                        // Navigate anyway if response is not successful
                        window.location.href = link.href;
                    }
                })
                .catch(error => {
                    console.error('Error marking notification as read:', error);
                    // Navigate anyway if there's an error
                    window.location.href = link.href;
                });
            } else {
                // If no notification ID, just navigate normally
                window.location.href = link.href;
            }
        }
    });
    
    // Cleanup on page unload
    window.addEventListener('beforeunload', function() {
        if (notificationCheckInterval) {
            clearInterval(notificationCheckInterval);
        }
        if (chatMessageInterval) {
            clearInterval(chatMessageInterval);
        }
    });

    // ==================== CHAT FUNCTIONALITY ====================
    let currentChatUserId = null;
    let chatMessageInterval = null;
    let lastMessageId = null;

    if (chatEnabled) {

    // Format time for messages
    function formatMessageTime(dateString) {
        const date = new Date(dateString);
        const now = new Date();
        const diffMs = now - date;
        const diffMins = Math.floor(diffMs / 60000);
        const diffHours = Math.floor(diffMs / 3600000);
        const diffDays = Math.floor(diffMs / 86400000);

        if (diffMins < 1) return 'Baru saja';
        if (diffMins < 60) return `${diffMins} menit yang lalu`;
        if (diffHours < 24) return `${diffHours} jam yang lalu`;
        if (diffDays < 7) return `${diffDays} hari yang lalu`;
        
        const day = String(date.getDate()).padStart(2, '0');
        const month = String(date.getMonth() + 1).padStart(2, '0');
        const year = date.getFullYear();
        const hours = String(date.getHours()).padStart(2, '0');
        const minutes = String(date.getMinutes()).padStart(2, '0');
        return `${day}/${month}/${year} ${hours}:${minutes}`;
    }

    // Load conversations
    function loadConversations() {
        fetch(@json(route("chat.conversations")))
            .then(response => {
                if (!response.ok) {
                    throw new Error(`HTTP error! status: ${response.status}`);
                }
                return response.json();
            })
            .then(data => {
                const conversationsList = document.getElementById('chat-conversations-list');
                if (!conversationsList) return;

                if (data.conversations && data.conversations.length > 0) {
                    conversationsList.innerHTML = '';
                    data.conversations.forEach(conv => {
                        const li = document.createElement('li');
                        li.className = 'dz-chat-user';
                        li.dataset.userId = conv.user_id;
                        const avatarUrl = conv.user_avatar;
                        const isAi = conv.user_email === 'ai-coach@ruanglari.com';
                        li.innerHTML = `
                            <div class="d-flex bd-highlight">
                                <div class="img_cont">
                                    <img src="${avatarUrl}" 
                                         class="rounded-circle user_img" alt="${conv.user_name}">
                                    <span class="online_icon ${isAi ? '' : 'offline'}"></span>
                                    ${isAi ? '<span class="position-absolute bottom-0 end-0 bg-neon text-dark font-weight-bold px-1 rounded" style="font-size: 8px; line-height: 1;">AI</span>' : ''}
                                </div>
                                <div class="user_info">
                                    <span>${conv.user_name} ${conv.unread_count > 0 ? '<span class="badge badge-danger">' + conv.unread_count + '</span>' : ''}</span>
                                    <p>${isAi ? 'Always Online' : (conv.last_message ? conv.last_message.substring(0, 30) + (conv.last_message.length > 30 ? '...' : '') : 'Tidak ada pesan')}</p>
                                </div>
                            </div>
                        `;
                        li.addEventListener('click', function() {
                            openChat(conv.user_id, conv.user_name, conv.user_avatar, conv.user_email);
                        });
                        conversationsList.appendChild(li);
                    });
                } else {
                    conversationsList.innerHTML = '<li class="text-center p-3"><p class="text-muted mb-0">Belum ada percakapan</p></li>';
                }
            })
            .catch(error => {
                console.error('Error loading conversations:', error);
                const conversationsList = document.getElementById('chat-conversations-list');
                if (conversationsList) {
                    conversationsList.innerHTML = '<li class="text-center p-3"><p class="text-danger mb-0">Gagal memuat percakapan. Silakan refresh halaman.</p></li>';
                }
            });
    }

    // Open chat with user
    function openChat(userId, userName, userAvatar, userEmail = null) {
        currentChatUserId = userId;
        lastMessageId = null;

        const isAi = userEmail === 'ai-coach@ruanglari.com';

        // Update chat header
        document.getElementById('chat-with-name').textContent = userName;
        const statusEl = document.getElementById('chat-with-status');
        if (statusEl) {
            statusEl.textContent = isAi ? 'Always Online' : 'Online';
            statusEl.className = isAi ? 'mb-0 text-neon' : 'mb-0 text-success';
        }
        document.getElementById('chat-view-profile').href = @json(route("profile.show")) + '?user=' + userId;

        // Show chat history box, hide contacts box
        document.querySelector('.dz-chat-user-box').classList.add('d-none');
        document.querySelector('.dz-chat-history-box').classList.remove('d-none');

        // Load messages
        loadMessages(userId);

        // Start polling for new messages
        if (chatMessageInterval) {
            clearInterval(chatMessageInterval);
        }
        chatMessageInterval = setInterval(() => {
            loadMessages(userId, true);
        }, 3000); // Poll every 3 seconds
    }

    // Load messages
    function loadMessages(userId, silent = false) {
        fetch(`${baseUrl}/api/chat/${userId}/messages`)
            .then(response => {
                if (!response.ok) {
                    throw new Error(`HTTP error! status: ${response.status}`);
                }
                return response.json();
            })
            .then(data => {
                const messagesContainer = document.getElementById('chat-messages-container');
                if (!messagesContainer) return;

                if (data.messages && data.messages.length > 0) {
                    // Only update if there are new messages
                    const latestMessageId = data.messages[data.messages.length - 1].id;
                    if (silent && lastMessageId === latestMessageId) {
                        return; // No new messages
                    }
                    lastMessageId = latestMessageId;

                    messagesContainer.innerHTML = '';
                    data.messages.forEach(msg => {
                        const isOwnMessage = String(msg.sender_id) === String(authId);
                        const messageDiv = document.createElement('div');
                        messageDiv.className = `d-flex ${isOwnMessage ? 'justify-content-end' : 'justify-content-start'} mb-4`;
                        const senderAvatarUrl = msg.sender.avatar_url || msg.sender.avatar;
                        const currentUserAvatarUrl = authAvatar;
                        messageDiv.innerHTML = `
                            ${!isOwnMessage ? `
                                <div class="img_cont_msg">
                                    <img src="${senderAvatarUrl}" 
                                         class="rounded-circle user_img_msg" alt="${msg.sender.name}" style="width: 40px; height: 40px; object-fit: cover;">
                                </div>
                            ` : ''}
                            <div class="${isOwnMessage ? 'msg_cotainer_send' : 'msg_cotainer'}">
                                ${msg.message.replace(/\n/g, '<br>')}
                                <span class="${isOwnMessage ? 'msg_time_send' : 'msg_time'}">${formatMessageTime(msg.created_at)}</span>
                            </div>
                            ${isOwnMessage ? `
                                <div class="img_cont_msg">
                                    <img src="${currentUserAvatarUrl}" 
                                         class="rounded-circle user_img_msg" alt="${authName}" style="width: 40px; height: 40px; object-fit: cover;">
                                </div>
                            ` : ''}
                        `;
                        messagesContainer.appendChild(messageDiv);
                    });

                    // Scroll to bottom
                    const msgBody = document.getElementById('DZ_W_Contacts_Body3');
                    if (msgBody) {
                        msgBody.scrollTop = msgBody.scrollHeight;
                    }
                } else {
                    messagesContainer.innerHTML = '<div class="text-center p-3"><p class="text-muted mb-0">Belum ada pesan. Mulai percakapan!</p></div>';
                }
            })
            .catch(error => {
                console.error('Error loading messages:', error);
                const messagesContainer = document.getElementById('chat-messages-container');
                if (messagesContainer && !silent) {
                    messagesContainer.innerHTML = '<div class="text-center p-3"><p class="text-danger mb-0">Gagal memuat pesan. Silakan refresh halaman.</p></div>';
                }
            });
    }

    // Send message
    function sendMessage() {
        if (!currentChatUserId) {
            alert('Pilih percakapan terlebih dahulu');
            return;
        }

        const messageInput = document.getElementById('chat-message-input');
        const message = messageInput.value.trim();

        if (!message) {
            return;
        }

        // Disable input and button
        messageInput.disabled = true;
        const sendBtn = document.getElementById('chat-send-btn');
        sendBtn.disabled = true;

        fetch(`${baseUrl}/chat/${currentChatUserId}`, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            },
            body: JSON.stringify({ message: message })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                messageInput.value = '';
                // Reload messages
                loadMessages(currentChatUserId);
                // Reload conversations to update last message
                loadConversations();
            } else {
                alert('Gagal mengirim pesan');
            }
        })
        .catch(error => {
            console.error('Error sending message:', error);
            alert('Terjadi kesalahan saat mengirim pesan');
        })
        .finally(() => {
            messageInput.disabled = false;
            sendBtn.disabled = false;
            messageInput.focus();
        });
    }

    // Chat back button
    document.querySelector('.dz-chat-history-back')?.addEventListener('click', function(e) {
        e.preventDefault();
        // Stop polling
        if (chatMessageInterval) {
            clearInterval(chatMessageInterval);
            chatMessageInterval = null;
        }
        currentChatUserId = null;
        lastMessageId = null;

        // Show contacts box, hide chat history box
        document.querySelector('.dz-chat-user-box').classList.remove('d-none');
        document.querySelector('.dz-chat-history-box').classList.add('d-none');

        // Reload conversations
        loadConversations();
    });

    // Send message button
    document.getElementById('chat-send-btn')?.addEventListener('click', sendMessage);

    // Send message on Enter key
    document.getElementById('chat-message-input')?.addEventListener('keypress', function(e) {
        if (e.key === 'Enter' && !e.shiftKey) {
            e.preventDefault();
            sendMessage();
        }
    });

    // Chatbox close button
    document.querySelector('.chatbox-close')?.addEventListener('click', function() {
        document.querySelector('.chatbox').classList.remove('active');
        // Stop polling when chatbox is closed
        if (chatMessageInterval) {
            clearInterval(chatMessageInterval);
            chatMessageInterval = null;
        }
    });

    // Load conversations when chatbox is opened
    document.getElementById('chatbox-toggle')?.addEventListener('click', function() {
        setTimeout(() => {
            if (document.querySelector('.chatbox').classList.contains('active')) {
                loadConversations();
            }
        }, 100);
    });

        // Initial load (always load to update badge)
        loadConversations();
    }
    
    let gPressedAt = 0;
    document.addEventListener('keydown', function(e) {
        const tag = e.target.tagName.toLowerCase();
        const editable = e.target.isContentEditable;
        if (e.key === '/' && tag !== 'input' && tag !== 'textarea' && !editable) {
            e.preventDefault();
            document.getElementById('global-search')?.focus();
            return;
        }
        if (e.key.toLowerCase() === 'g') {
            gPressedAt = Date.now();
            return;
        }
        if (gPressedAt && Date.now() - gPressedAt < 1000) {
            if (e.key.toLowerCase() === 'c') {
                e.preventDefault();
                @auth
                    @if(auth()->user()->isRunner())
                        window.location.href = @json(route('runner.calendar'));
                    @else
                        window.location.href = @json(route('calendar.public'));
                    @endif
                @else
                    window.location.href = @json(route('calendar.public'));
                @endauth
                gPressedAt = 0;
                return;
            }
            if (e.key.toLowerCase() === 'm') {
                if (chatEnabled) {
                    e.preventDefault();
                    window.location.href = @json(route('chat.index'));
                    gPressedAt = 0;
                    return;
                }
            }
        }
    });

    // Global Offline Running Activities Auto-Sync Engine
    @auth
    async function syncGlobalOfflineActivities() {
        if (!navigator.onLine) return;
        const queueKey = 'ruanglari_pending_activities';
        let queue = [];
        try {
            queue = JSON.parse(localStorage.getItem(queueKey) || '[]');
        } catch (e) {
            queue = [];
        }
        if (queue.length === 0) return;

        const remainingQueue = [];
        for (const act of queue) {
            try {
                const res = await fetch(@json(route('activities.store')), {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify(act)
                });
                const data = await res.json();
                if (data.success) {
                    if (typeof Swal !== 'undefined') {
                        const Toast = Swal.mixin({
                            toast: true,
                            position: 'top-end',
                            showConfirmButton: false,
                            timer: 5000,
                            timerProgressBar: true,
                            background: '#0c121e',
                            color: '#fff'
                        });
                        Toast.fire({
                            icon: 'success',
                            title: `Aktivitas "${act.title}" (${act.distance_km} km) berhasil disinkronkan ke profil!`
                        });
                    }
                } else {
                    remainingQueue.push(act);
                }
            } catch (e) {
                remainingQueue.push(act);
            }
        }
        localStorage.setItem(queueKey, JSON.stringify(remainingQueue));
    }

    document.addEventListener('DOMContentLoaded', syncGlobalOfflineActivities);
    window.addEventListener('online', syncGlobalOfflineActivities);
    @endauth
</script>
@endpush
