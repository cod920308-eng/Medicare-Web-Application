<?php
session_start();
include('dbconnect.php');

// Check if doctor is logged in
if (!isset($_SESSION['userId'])) {
    header("Location: login.html");
    exit;
}

$doctorId = $_SESSION['userId'];

// Fetch doctor information
$doctorQuery = "SELECT d.*, u.username, u.email_phone 
                FROM doctors d 
                JOIN users u ON d.userId = u.userId 
                WHERE d.userId = ?";
$stmt = $conn->prepare($doctorQuery);
$stmt->bind_param("i", $doctorId);
$stmt->execute();
$doctorInfo = $stmt->get_result()->fetch_assoc();
$stmt->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Doctor Messages - Medicare Plus</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="icon" href="favicon.png">
    
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        :root {
            --primary: #0076ba;
            --primary-dark: #005a8c;
            --text: #2d3748;
            --text-light: #6b7280;
            --border: #e5e7eb;
            --bg-light: #f9fafb;
            --sent-bg: #e3f2fd;
            --received-bg: #ffffff;
            --success: #10b981;
            --danger: #ef4444;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }

        .dashboard-container {
            max-width: 1600px;
            margin: 0 auto;
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            overflow: hidden;
            height: calc(100vh - 40px);
            display: flex;
            flex-direction: column;
        }

        /* Header */
        .dashboard-header {
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
            color: white;
            padding: 20px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        }

        .header-left {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .header-left i {
            font-size: 28px;
        }

        .header-title h1 {
            font-size: 24px;
            font-weight: 600;
        }

        .header-title p {
            font-size: 14px;
            opacity: 0.9;
            margin-top: 2px;
        }

        .header-right {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .doctor-profile {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 8px 16px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 50px;
        }

        .doctor-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            border: 2px solid white;
            object-fit: cover;
        }

        .doctor-name {
            font-weight: 600;
            font-size: 14px;
        }

        .logout-btn {
            background: rgba(255, 255, 255, 0.2);
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 8px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 600;
            transition: all 0.3s;
        }

        .logout-btn:hover {
            background: rgba(255, 255, 255, 0.3);
        }

        /* Main Content */
        .main-content {
            display: flex;
            flex: 1;
            overflow: hidden;
        }

        /* Conversations Sidebar */
        .conversations-sidebar {
            width: 380px;
            background: var(--bg-light);
            border-right: 1px solid var(--border);
            display: flex;
            flex-direction: column;
        }

        .sidebar-header {
            padding: 20px;
            background: white;
            border-bottom: 1px solid var(--border);
        }

        .sidebar-header h2 {
            font-size: 18px;
            color: var(--text);
            margin-bottom: 12px;
        }

        .search-box {
            position: relative;
        }

        .search-box input {
            width: 100%;
            padding: 10px 40px 10px 15px;
            border: 1px solid var(--border);
            border-radius: 8px;
            font-size: 14px;
            outline: none;
        }

        .search-box input:focus {
            border-color: var(--primary);
        }

        .search-box i {
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--text-light);
        }

        .conversations-list {
            flex: 1;
            overflow-y: auto;
            padding: 10px;
        }

        .conversation-item {
            padding: 15px;
            background: white;
            border-radius: 12px;
            margin-bottom: 8px;
            cursor: pointer;
            transition: all 0.3s;
            border: 2px solid transparent;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .conversation-item:hover {
            background: #f0f7ff;
            border-color: var(--primary);
        }

        .conversation-item.active {
            background: var(--primary);
            color: white;
        }

        .conversation-item.active .conversation-name,
        .conversation-item.active .last-message,
        .conversation-item.active .message-time {
            color: white;
        }

        .conversation-avatar {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid var(--primary);
            flex-shrink: 0;
        }

        .conversation-item.active .conversation-avatar {
            border-color: white;
        }

        .conversation-details {
            flex: 1;
            min-width: 0;
        }

        .conversation-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 5px;
        }

        .conversation-name {
            font-weight: 600;
            font-size: 15px;
            color: var(--text);
        }

        .message-time {
            font-size: 12px;
            color: var(--text-light);
        }

        .last-message {
            font-size: 13px;
            color: var(--text-light);
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .unread-badge {
            background: var(--danger);
            color: white;
            border-radius: 50%;
            width: 22px;
            height: 22px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 11px;
            font-weight: bold;
            flex-shrink: 0;
        }

        .conversation-item.active .unread-badge {
            background: white;
            color: var(--primary);
        }

        .no-conversations {
            text-align: center;
            color: var(--text-light);
            padding: 40px 20px;
        }

        .no-conversations i {
            font-size: 48px;
            opacity: 0.3;
            margin-bottom: 15px;
        }

        /* Chat Area */
        .chat-area {
            flex: 1;
            display: flex;
            flex-direction: column;
            background: white;
        }

        .chat-header {
            padding: 20px 30px;
            background: white;
            border-bottom: 1px solid var(--border);
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .chat-user-avatar {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid var(--primary);
        }

        .chat-user-info h3 {
            font-size: 18px;
            color: var(--text);
            margin-bottom: 3px;
        }

        .chat-user-info p {
            font-size: 13px;
            color: var(--text-light);
        }

        .online-status {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            font-size: 12px;
            color: var(--success);
        }

        .online-dot {
            width: 8px;
            height: 8px;
            background: var(--success);
            border-radius: 50%;
            animation: pulse 2s infinite;
        }

        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.5; }
        }

        .chat-messages {
            flex: 1;
            overflow-y: auto;
            padding: 30px;
            background: #f8f9fa;
            display: flex;
            flex-direction: column;
            gap: 15px;
        }

        .message-group {
            display: flex;
            gap: 10px;
            max-width: 70%;
        }

        .message-group.sent {
            align-self: flex-end;
            flex-direction: row-reverse;
        }

        .message-group.received {
            align-self: flex-start;
        }

        .message-avatar {
            width: 35px;
            height: 35px;
            border-radius: 50%;
            object-fit: cover;
            flex-shrink: 0;
        }

        .message-content {
            display: flex;
            flex-direction: column;
            gap: 5px;
        }

        .message-bubble {
            padding: 12px 16px;
            border-radius: 18px;
            font-size: 14.5px;
            line-height: 1.5;
            word-wrap: break-word;
        }

        .message-group.sent .message-bubble {
            background: var(--sent-bg);
            color: #000;
            border-bottom-right-radius: 4px;
        }

        .message-group.received .message-bubble {
            background: var(--received-bg);
            color: var(--text);
            border: 1px solid var(--border);
            border-bottom-left-radius: 4px;
        }

        .message-timestamp {
            font-size: 11px;
            color: var(--text-light);
            padding: 0 5px;
        }

        .message-group.sent .message-timestamp {
            text-align: right;
        }

        .no-chat-selected {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            height: 100%;
            color: var(--text-light);
        }

        .no-chat-selected i {
            font-size: 80px;
            opacity: 0.2;
            margin-bottom: 20px;
        }

        .no-chat-selected h3 {
            font-size: 24px;
            margin-bottom: 10px;
        }

        .no-chat-selected p {
            font-size: 14px;
        }

        /* Chat Input */
        .chat-input-area {
            padding: 20px 30px;
            background: white;
            border-top: 1px solid var(--border);
            display: flex;
            gap: 15px;
            align-items: center;
        }

        .chat-input-wrapper {
            flex: 1;
            display: flex;
            gap: 10px;
            align-items: center;
            background: var(--bg-light);
            border-radius: 25px;
            padding: 5px 5px 5px 20px;
        }

        .chat-input {
            flex: 1;
            border: none;
            background: transparent;
            padding: 10px 0;
            font-size: 14.5px;
            outline: none;
        }

        .send-btn {
            background: var(--primary);
            color: white;
            border: none;
            width: 45px;
            height: 45px;
            border-radius: 50%;
            cursor: pointer;
            font-size: 18px;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.3s;
        }

        .send-btn:hover {
            background: var(--primary-dark);
            transform: scale(1.05);
        }

        .send-btn:disabled {
            background: var(--text-light);
            cursor: not-allowed;
            transform: none;
        }

        /* Loading State */
        .loading-spinner {
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 40px;
        }

        .spinner {
            width: 40px;
            height: 40px;
            border: 4px solid var(--border);
            border-top-color: var(--primary);
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            to { transform: rotate(360deg); }
        }

        /* Scrollbar Styling */
        .conversations-list::-webkit-scrollbar,
        .chat-messages::-webkit-scrollbar {
            width: 6px;
        }

        .conversations-list::-webkit-scrollbar-track,
        .chat-messages::-webkit-scrollbar-track {
            background: transparent;
        }

        .conversations-list::-webkit-scrollbar-thumb,
        .chat-messages::-webkit-scrollbar-thumb {
            background: var(--border);
            border-radius: 10px;
        }

        .conversations-list::-webkit-scrollbar-thumb:hover,
        .chat-messages::-webkit-scrollbar-thumb:hover {
            background: var(--text-light);
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            body {
                padding: 0;
            }

            .dashboard-container {
                border-radius: 0;
                height: 100vh;
            }

            .conversations-sidebar {
                width: 100%;
                display: none;
            }

            .conversations-sidebar.mobile-show {
                display: flex;
            }

            .chat-area.mobile-hide {
                display: none;
            }

            .message-group {
                max-width: 85%;
            }
        }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <!-- Header -->
        <div class="dashboard-header">
            <div class="header-left">
                <i class="fas fa-comments"></i>
                <div class="header-title">
                    <h1>Secure Communication</h1>
                    <p>Manage patient conversations</p>
                </div>
            </div>
            <div class="header-right">
                <div class="doctor-profile">
                    <img src="<?php echo htmlspecialchars($doctorInfo['profile_pic'] ?? 'user.jpg'); ?>" 
                         alt="Doctor" 
                         class="doctor-avatar"
                         onerror="this.src='user.jpg'">
                    <span class="doctor-name">Dr. <?php echo htmlspecialchars($doctorInfo['doc_name'] ?? 'Doctor'); ?></span>
                </div>
                <button class="logout-btn" onclick="window.location.href='logout.php'">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </button>
            </div>
        </div>

        <!-- Main Content -->
        <div class="main-content">
            <!-- Conversations Sidebar -->
            <div class="conversations-sidebar">
                <div class="sidebar-header">
                    <h2>Messages</h2>
                    <div class="search-box">
                        <input type="text" id="searchConversations" placeholder="Search patients...">
                        <i class="fas fa-search"></i>
                    </div>
                </div>
                <div class="conversations-list" id="conversationsList">
                    <div class="loading-spinner">
                        <div class="spinner"></div>
                    </div>
                </div>
            </div>

            <!-- Chat Area -->
            <div class="chat-area" id="chatArea">
                <div class="no-chat-selected">
                    <i class="fas fa-comments"></i>
                    <h3>Welcome to Secure Communication</h3>
                    <p>Select a conversation to start messaging</p>
                </div>
            </div>
        </div>
    </div>

    <script>
        class DoctorMessaging {
            constructor() {
                this.currentChatUserId = null;
                this.currentChatUserName = '';
                this.currentChatUserAvatar = 'user.jpg';
                this.conversations = [];
                this.messageCheckInterval = null;
                this.conversationCheckInterval = null;
                
                this.init();
            }

            init() {
                this.loadConversations();
                
                // Refresh conversations every 10 seconds
                this.conversationCheckInterval = setInterval(() => {
                    this.loadConversations(true);
                }, 10000);

                // Search functionality
                document.getElementById('searchConversations').addEventListener('input', (e) => {
                    this.filterConversations(e.target.value);
                });
            }

            async loadConversations(silent = false) {
                try {
                    const response = await fetch('get_doctor_conversations.php');
                    const data = await response.json();

                    if (data.success) {
                        this.conversations = data.conversations;
                        this.renderConversations();
                    } else {
                        if (!silent) {
                            this.showConversationsError('Failed to load conversations');
                        }
                    }
                } catch (error) {
                    console.error('Error loading conversations:', error);
                    if (!silent) {
                        this.showConversationsError('Network error');
                    }
                }
            }

            renderConversations() {
                const container = document.getElementById('conversationsList');
                
                if (this.conversations.length === 0) {
                    container.innerHTML = `
                        <div class="no-conversations">
                            <i class="fas fa-inbox"></i>
                            <p>No conversations yet</p>
                        </div>`;
                    return;
                }

                container.innerHTML = '';
                
                this.conversations.forEach(conv => {
                    const item = document.createElement('div');
                    item.className = `conversation-item ${conv.user_id === this.currentChatUserId ? 'active' : ''}`;
                    item.onclick = () => this.openChat(conv.user_id, conv.name, conv.avatar);
                    
                    item.innerHTML = `
                        <img src="${this.escapeHtml(conv.avatar)}" 
                             alt="${this.escapeHtml(conv.name)}" 
                             class="conversation-avatar"
                             onerror="this.src='user.jpg'">
                        <div class="conversation-details">
                            <div class="conversation-header">
                                <span class="conversation-name">${this.escapeHtml(conv.name)}</span>
                                <span class="message-time">${this.formatTime(conv.last_message_time)}</span>
                            </div>
                            <div class="last-message">${this.escapeHtml(conv.last_message || 'No messages yet')}</div>
                        </div>
                        ${conv.unread_count > 0 ? `<span class="unread-badge">${conv.unread_count}</span>` : ''}
                    `;
                    
                    container.appendChild(item);
                });
            }

            filterConversations(searchTerm) {
                const items = document.querySelectorAll('.conversation-item');
                const term = searchTerm.toLowerCase();
                
                items.forEach(item => {
                    const name = item.querySelector('.conversation-name').textContent.toLowerCase();
                    item.style.display = name.includes(term) ? 'flex' : 'none';
                });
            }

            showConversationsError(message) {
                document.getElementById('conversationsList').innerHTML = `
                    <div class="no-conversations">
                        <i class="fas fa-exclamation-circle"></i>
                        <p>${this.escapeHtml(message)}</p>
                    </div>`;
            }

            openChat(userId, userName, userAvatar) {
                this.currentChatUserId = userId;
                this.currentChatUserName = userName;
                this.currentChatUserAvatar = userAvatar || 'user.jpg';

                // Update active conversation
                document.querySelectorAll('.conversation-item').forEach(item => {
                    item.classList.remove('active');
                });
                event.currentTarget.classList.add('active');

                // Show chat interface
                this.showChatInterface();
                this.loadMessages();

                // Start auto-refresh for messages
                if (this.messageCheckInterval) {
                    clearInterval(this.messageCheckInterval);
                }
                this.messageCheckInterval = setInterval(() => {
                    this.loadMessages(true);
                }, 3000);
            }

            showChatInterface() {
                const chatArea = document.getElementById('chatArea');
                chatArea.innerHTML = `
                    <div class="chat-header">
                        <img src="${this.escapeHtml(this.currentChatUserAvatar)}" 
                             alt="${this.escapeHtml(this.currentChatUserName)}" 
                             class="chat-user-avatar"
                             onerror="this.src='user.jpg'">
                        <div class="chat-user-info">
                            <h3>${this.escapeHtml(this.currentChatUserName)}</h3>
                            <p class="online-status">
                                <span class="online-dot"></span>
                                Active
                            </p>
                        </div>
                    </div>
                    <div class="chat-messages" id="chatMessages">
                        <div class="loading-spinner">
                            <div class="spinner"></div>
                        </div>
                    </div>
                    <div class="chat-input-area">
                        <div class="chat-input-wrapper">
                            <input type="text" 
                                   id="messageInput" 
                                   class="chat-input" 
                                   placeholder="Type your message..."
                                   autocomplete="off">
                            <button class="send-btn" id="sendBtn">
                                <i class="fas fa-paper-plane"></i>
                            </button>
                        </div>
                    </div>
                `;

                // Attach event listeners
                document.getElementById('sendBtn').addEventListener('click', () => this.sendMessage());
                document.getElementById('messageInput').addEventListener('keypress', (e) => {
                    if (e.key === 'Enter') this.sendMessage();
                });
            }

            async loadMessages(silent = false) {
                if (!this.currentChatUserId) return;

                try {
                    const response = await fetch(`get_messages.php?other_user=${this.currentChatUserId}`);
                    const data = await response.json();

                    if (data.success) {
                        this.renderMessages(data.messages);
                        
                        // Refresh conversations to update unread count
                        if (!silent) {
                            this.loadConversations(true);
                        }
                    } else {
                        if (!silent) {
                            this.showMessagesError('Failed to load messages');
                        }
                    }
                } catch (error) {
                    console.error('Error loading messages:', error);
                    if (!silent) {
                        this.showMessagesError('Network error');
                    }
                }
            }

            renderMessages(messages) {
                const container = document.getElementById('chatMessages');
                
                if (!messages || messages.length === 0) {
                    container.innerHTML = `
                        <div style="text-align:center;color:#999;margin-top:100px;">
                            <i class="fas fa-comments" style="font-size:48px;opacity:0.3;margin-bottom:15px;"></i>
                            <p>No messages yet. Start the conversation!</p>
                        </div>`;
                    return;
                }

                const isScrolledToBottom = container.scrollHeight - container.clientHeight <= container.scrollTop + 1;

                container.innerHTML = '';
                
                messages.forEach(msg => {
                    const messageGroup = document.createElement('div');
                    messageGroup.className = `message-group ${msg.is_sent ? 'sent' : 'received'}`;
                    
                    const avatar = msg.is_sent ? '<?php echo htmlspecialchars($doctorInfo['profile_pic'] ?? 'user.jpg'); ?>' : this.currentChatUserAvatar;
                    
                    messageGroup.innerHTML = `
                        <img src="${this.escapeHtml(avatar)}" 
                             alt="Avatar" 
                             class="message-avatar"
                             onerror="this.src='user.jpg'">
                        <div class="message-content">
                            <div class="message-bubble">${this.escapeHtml(msg.body)}</div>
                            <div class="message-timestamp">${this.formatTimestamp(msg.timestamp)}</div>
                        </div>
                    `;
                    
                    container.appendChild(messageGroup);
                });

                if (isScrolledToBottom || messages.length === 1) {
                    container.scrollTop = container.scrollHeight;
                }
            }

            showMessagesError(message) {
                document.getElementById('chatMessages').innerHTML = `
                    <div style="text-align:center;color:#ef4444;margin-top:100px;">
                        <i class="fas fa-exclamation-circle" style="font-size:48px;opacity:0.5;margin-bottom:15px;"></i>
                        <p>${this.escapeHtml(message)}</p>
                    </div>`;
            }

            async sendMessage() {
                const input = document.getElementById('messageInput');
                const sendBtn = document.getElementById('sendBtn');
                const message = input.value.trim();

                if (!message || !this.currentChatUserId) {
                    if (!message) {
                        alert('Please type a message');
                    }
                    return;
                }

                input.disabled = true;
                sendBtn.disabled = true;

                try {
                    const response = await fetch('send_message.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                        },
                        body: JSON.stringify({
                            to_user: this.currentChatUserId,
                            body: message
                        })
                    });

                    if (!response.ok) {
                        throw new Error(`Server error: ${response.status}`);
                    }

                    const data = await response.json();

                    if (data.success) {
                        input.value = '';
                        await this.loadMessages(true);
                        await this.loadConversations(true);
                    } else {
                        throw new Error(data.message || 'Failed to send message');
                    }
                } catch (error) {
                    console.error('Send message error:', error);
                    alert('Error: ' + error.message);
                } finally {
                    input.disabled = false;
                    sendBtn.disabled = false;
                    input.focus();
                }
            }

            formatTime(timestamp) {
                const date = new Date(timestamp);
                const now = new Date();
                const diff = now - date;

                if (diff < 60000) return 'Just now';
                if (diff < 3600000) return `${Math.floor(diff / 60000)}m ago`;
                if (diff < 86400000 && date.getDate() === now.getDate()) {
                    const hours = date.getHours() % 12 || 12;
                    const minutes = date.getMinutes().toString().padStart(2, '0');
                    const ampm = date.getHours() >= 12 ? 'PM' : 'AM';
                    return `${hours}:${minutes} ${ampm}`;
                }
                if (diff < 172800000) return 'Yesterday';
                
                return date.toLocaleDateString('en-US', { month: 'short', day: 'numeric' });
            }

            formatTimestamp(timestamp) {
                const date = new Date(timestamp);
                const hours = date.getHours() % 12 || 12;
                const minutes = date.getMinutes().toString().padStart(2, '0');
                const ampm = date.getHours() >= 12 ? 'PM' : 'AM';
                return `${hours}:${minutes} ${ampm}`;
            }

            escapeHtml(text) {
                const div = document.createElement('div');
                div.textContent = text;
                return div.innerHTML;
            }
        }

        // Initialize messaging system
        document.addEventListener('DOMContentLoaded', () => {
            window.doctorMessaging = new DoctorMessaging();
        });
    </script>
</body>
</html>