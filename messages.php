<?php
session_start();

// === ADMIN AUTHENTICATION ===
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true || $_SESSION['user_role'] !== 'admin') {
    header('Location: admin-login.php');
    exit;
}
$admin_name = $_SESSION['user_name'] ?? 'Admin';

// === FILE PATHS ===
$messages_file = 'data/messages.json';
$customers_file = 'data/customers.json';

// Ensure data directory exists
if (!is_dir('data')) mkdir('data', 0755, true);

// Load data
$messages  = file_exists($messages_file) ? json_decode(file_get_contents($messages_file), true) : [];
$customers = file_exists($customers_file) ? json_decode(file_get_contents($customers_file), true) : [];
$messages  = is_array($messages) ? $messages : [];
$customers = is_array($customers) ? $customers : [];

// Build customer lookup map
$customer_map = [];
foreach ($customers as $c) {
    if (!empty($c['email'])) {
        $c['id'] = $c['id'] ?? 'CUST-' . str_pad(count($customer_map) + 1, 4, '0', STR_PAD_LEFT);
        $customer_map[$c['email']] = $c;
    }
}

// === BUILD CONVERSATIONS ===
$conversations = [];
foreach ($messages as $msg) {
    $email = $msg['customer_email'] ?? 'unknown@guest.com';
    if (!isset($conversations[$email])) {
        $cust = $customer_map[$email] ?? null;
        $conversations[$email] = [
            'customer_name'  => $cust['name'] ?? $msg['customer_name'] ?? 'Guest',
            'customer_email' => $email,
            'customer_phone' => $cust['phone'] ?? $msg['customer_phone'] ?? '',
            'customer_id'    => $cust['id'] ?? 'CUST-0000',
            'customer_status'=> $cust['status'] ?? 'offline',
            'last_message'   => $msg['message'],
            'timestamp'      => $msg['timestamp'],
            'unread_count'   => 0,
            'messages'       => []
        ];
    }
    $conversations[$email]['messages'][] = $msg;

    if (strtotime($msg['timestamp']) > strtotime($conversations[$email]['timestamp'])) {
        $conversations[$email]['last_message'] = $msg['message'];
        $conversations[$email]['timestamp']   = $msg['timestamp'];
    }

    if (($msg['from'] ?? '') === 'customer' && empty($msg['read'])) {
        $conversations[$email]['unread_count']++;
    }
}

usort($conversations, fn($a, $b) => strtotime($b['timestamp']) <=> strtotime($a['timestamp']));

// === HANDLE AJAX ACTIONS ===
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    $action = $_POST['action'] ?? '';

    if ($action === 'send_reply') {
        $reply  = trim($_POST['reply'] ?? '');
        $email  = $_POST['customer_email'] ?? '';
        $name   = $_POST['customer_name'] ?? 'Customer';
        $phone  = $_POST['customer_phone'] ?? '';

        if ($reply && filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $new_msg = [
                'id'             => uniqid('msg_'),
                'from'           => 'admin',
                'to'             => 'customer',
                'customer_email' => $email,
                'customer_name'  => $name,
                'customer_phone' => $phone,
                'message'        => $reply,
                'timestamp'      => date('c'),
                'read'           => true,
                'type'           => 'text'
            ];
            $messages[] = $new_msg;
            file_put_contents($messages_file, json_encode($messages, JSON_PRETTY_PRINT));

            $wa_text = urlencode("Hello {$name},\n\n{$reply}\n\nThank you,\nVelvet Vogue Team");
            $wa_url = $phone ? "https://wa.me/" . preg_replace('/\D/', '', $phone) . "?text={$wa_text}" : null;

            echo json_encode(['success' => true, 'wa_url' => $wa_url]);
        } else {
            echo json_encode(['success' => false]);
        }
        exit;
    }

    if ($action === 'mark_read') {
        $email = $_POST['customer_email'] ?? '';
        $updated = false;
        foreach ($messages as &$msg) {
            if (($msg['from'] ?? '') === 'customer' && ($msg['customer_email'] ?? '') === $email && empty($msg['read'])) {
                $msg['read'] = true;
                $updated = true;
            }
        }
        if ($updated) file_put_contents($messages_file, json_encode($messages, JSON_PRETTY_PRINT));
        echo json_encode(['success' => true]);
        exit;
    }
}

// === LOAD CHAT VIA AJAX ===
if (isset($_GET['load']) && !empty($_GET['email'])) {
    $email = $_GET['email'];
    $filtered = array_filter($messages, fn($m) => ($m['customer_email'] ?? '') === $email);
    usort($filtered, fn($a, $b) => strtotime($a['timestamp']) <=> strtotime($b['timestamp']));

    $cust = $customer_map[$email] ?? null;
    $name = $cust['name'] ?? 'Customer';
    $id   = $cust['id'] ?? 'CUST-0000';
    $phone = $cust['phone'] ?? '';
    $status = $cust['status'] ?? 'offline';

    ob_start();
    ?>
    <div class="chat-area-header">
        <button class="back-btn d-lg-none" onclick="showSidebar()">
            <i class="fas fa-arrow-left"></i>
        </button>
        <div class="d-flex align-items-center gap-3 flex-grow-1">
            <div class="contact-avatar"><?= strtoupper(substr($name, 0, 1)) ?></div>
            <div>
                <div class="contact-name"><?= htmlspecialchars($name) ?></div>
                <div class="contact-id text-muted small"><?= $id ?></div>
                <div class="contact-status <?= $status === 'online' ? 'text-success' : 'text-muted' ?>">
                    <?= $status === 'online' ? 'Online' : 'Last seen ' . time_ago($filtered ? end($filtered)['timestamp'] : '') ?>
                </div>
            </div>
        </div>
        <?php if ($phone): ?>
            <a href="https://wa.me/<?= preg_replace('/\D/', '', $phone) ?>" target="_blank" class="text-success" title="WhatsApp">
                <i class="fab fa-whatsapp fa-lg"></i>
            </a>
        <?php endif; ?>
    </div>

    <div class="chat-messages" id="chatMessages">
        <?php if (empty($filtered)): ?>
            <div class="text-center text-muted py-5">
                <i class="fas fa-comments fa-3x mb-3"></i>
                <p>No messages yet. Start the conversation!</p>
            </div>
        <?php else: ?>
            <?php foreach ($filtered as $msg):
                $is_admin = ($msg['from'] ?? '') === 'admin';
                $time = date('h:i A', strtotime($msg['timestamp']));
            ?>
                <div class="message <?= $is_admin ? 'admin' : 'customer' ?>">
                    <?= nl2br(htmlspecialchars($msg['message'])) ?>
                    <div class="message-time"><?= $time ?></div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <div class="chat-input-area">
        <textarea class="message-input" id="messageInput" placeholder="Type your message..." rows="1"></textarea>
        <button class="send-btn" onclick="sendReply()" title="Send">
            <i class="fas fa-paper-plane"></i>
        </button>
    </div>
    <?php
    echo ob_get_clean();
    exit;
}

// === HELPER: Time Ago ===
function time_ago($timestamp) {
    if (!$timestamp) return 'recently';
    $diff = time() - strtotime($timestamp);
    if ($diff < 60) return $diff . 's ago';
    if ($diff < 3600) return floor($diff/60) . 'm ago';
    if ($diff < 86400) return floor($diff/3600) . 'h ago';
    return floor($diff/86400) . 'd ago';
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Messages - Velvet Vogue Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #6f42c1; --primary-light: #f3e8ff; --success: #10b981; --danger: #dc2626;
            --sidebar-bg: #ffffff; --border: #e2e8f0; --text: #1e293b; --muted: #64748b;
            --bg: #f8fafc; --chat-bg: #f0f4f8; --card: #ffffff; --shadow: 0 4px 20px rgba(0,0,0,0.08);
        }
        [data-theme="dark"] {
            --bg: #0f172a; --card: #1e293b; --sidebar-bg: #1e293b; --text: #f1f5f9; --muted: #94a3b8;
            --border: #334155; --chat-bg: #1e293b; --shadow: 0 4px 20px rgba(0,0,0,0.3);
        }
        [data-theme="dark"] body { background: var(--bg); color: var(--text); }
        [data-theme="dark"] .sidebar, [data-theme="dark"] .topbar,
        [data-theme="dark"] .messages-container, [data-theme="dark"] .chat-area-header,
        [data-theme="dark"] .chat-input-area, [data-theme="dark"] .chat-header,
        [data-theme="dark"] .message.customer { background: var(--card); }
        [data-theme="dark"] .message.admin { background: var(--primary); color: white; }
        [data-theme="dark"] .chat-messages { background: var(--chat-bg); }
        [data-theme="dark"] .search-input, [data-theme="dark"] .message-input { background: var(--card); border-color: var(--border); color: var(--text); }

        * { box-sizing: border-box; margin: 0; padding: 0; }
        body, html { height: 100%; font-family: 'Inter', sans-serif; background: var(--bg); }

        .admin-layout { display: flex; height: 100vh; overflow: hidden; }
        .sidebar {
            width: 260px; background: var(--sidebar-bg); border-right: 1px solid var(--border);
            display: flex; flex-direction: column; box-shadow: 0 0 15px rgba(0,0,0,0.05); transition: transform 0.3s ease;
        }

        /* === EXACT HEADER LIKE YOUR IMAGE === */
        .sidebar-header {
            padding: 2rem 1.5rem;
            background: linear-gradient(135deg, #6f42c1, #5b21b6);
            color: white;
            text-align: center;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }
        .sidebar-header h5 {
            margin: 0;
            font-weight: 700;
            font-size: 1.5rem; /* Same as image */
            letter-spacing: -0.5px;
        }
        .sidebar-header p {
            margin: 4px 0 0;
            font-size: 0.95rem; /* Same as image */
            opacity: 0.9;
            font-weight: 400;
        }
        /* ===================================== */

        .nav-link {
            display: flex; align-items: center; gap: 12px; padding: 1rem 1.5rem;
            color: var(--muted); font-weight: 500; border-bottom: 1px solid var(--border); transition: all 0.2s;
            text-decoration: none;
        }
        .nav-link:hover { background: rgba(111,66,193,0.1); }
        .nav-link.active {
            background: var(--primary-light); color: var(--primary); font-weight: 600;
            border-left: 4px solid var(--primary);
        }
        .nav-link i { width: 20px; text-align: center; font-size: 1.1rem; }
        .nav-link.logout { color: var(--danger); border-bottom: none; margin-top: auto; font-weight: 600; }
        .nav-link.logout:hover { background: #fee2e2; color: #b91c1c; }

        .main-content { flex: 1; display: flex; flex-direction: column; }
        .topbar {
            background: var(--card); padding: 1rem 1.5rem; display: flex; justify-content: space-between;
            align-items: center; border-bottom: 1px solid var(--border); box-shadow: 0 1px 3px rgba(0,0,0,0.08);
            position: sticky; top: 0; z-index: 10;
        }
        .page-title { font-size: 1.5rem; font-weight: 600; color: var(--text); margin: 0; }
        .header-actions { display: flex; gap: 0.5rem; align-items: center; }
        .refresh-btn, .theme-toggle {
            background: var(--primary); color: white; border: none; padding: 0.55rem 1rem;
            border-radius: 8px; font-size: 0.9rem; display: flex; align-items: center; gap: 6px; transition: 0.2s;
        }
        .refresh-btn:hover, .theme-toggle:hover { background: #5b21b6; }

        .content-area { flex: 1; padding: 1.5rem; overflow: hidden; }
        .messages-container {
            background: var(--card); border-radius: 16px; overflow: hidden;
            box-shadow: var(--shadow); height: 100%; display: flex;
        }

        .chat-sidebar { width: 380px; border-right: 1px solid var(--border); display: flex; flex-direction: column; }
        .chat-header { padding: 1rem; background: var(--card); border-bottom: 1px solid var(--border); font-weight: 600; color: var(--text); }
        .search-box { padding: 0.75rem 1rem; position: relative; }
        .search-input {
            width: 100%; padding: 0.55rem 0.75rem 0.55rem 2.5rem; border: 1px solid var(--border);
            border-radius: 2rem; font-size: 0.875rem; background: var(--card); color: var(--text); outline: none; transition: 0.2s;
        }
        .search-input:focus { border-color: var(--primary); box-shadow: 0 0 0 3px rgba(111,66,193,0.15); }
        .search-icon { position: absolute; left: 1.75rem; top: 50%; transform: translateY(-50%); color: var(--muted); }

        .chat-list { flex: 1; overflow-y: auto; }
        .chat-item {
            display: flex; padding: 0.9rem 1rem; border-bottom: 1px solid var(--border); cursor: pointer;
            transition: 0.2s; height: 76px; align-items: center;
        }
        .chat-item:hover, .chat-item.active { background: rgba(111,66,193,0.05); }
        .chat-avatar { position: relative; margin-right: 0.75rem; }
        .avatar-img {
            width: 48px; height: 48px; border-radius: 50%; background: var(--primary); color: white;
            font-weight: 700; font-size: 1.1rem; display: flex; align-items: center; justify-content: center;
        }
        .status-dot {
            position: absolute; bottom: 4px; right: 0; width: 12px; height: 12px;
            border-radius: 50%; border: 2.5px solid var(--card); background: #ccc;
        }
        .status-online { background: var(--success); }
        .chat-info { flex: 1; }
        .chat-name { font-weight: 600; font-size: 0.95rem; color: var(--text); }
        .chat-preview { font-size: 0.825rem; color: var(--muted); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; max-width: 190px; }
        .chat-time { font-size: 0.75rem; color: var(--muted); }
        .unread-badge {
            background: var(--danger); color: white; font-size: 0.7rem; min-width: 20px; height: 20px;
            border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: 600;
        }

        .chat-area { flex: 1; display: flex; flex-direction: column; background: var(--chat-bg); }
        .chat-area-header {
            background: var(--card); padding: 0.85rem 1rem; display: flex; align-items: center;
            gap: 0.75rem; border-bottom: 1px solid var(--border); font-weight: 500;
        }
        .contact-avatar {
            width: 42px; height: 42px; border-radius: 50%; background: var(--primary); color: white;
            font-weight: 700; display: flex; align-items: center; justify-content: center;
        }
        .contact-name { font-weight: 600; font-size: 0.95rem; }
        .contact-id, .contact-status { font-size: 0.8rem; color: var(--muted); }

        .chat-messages {
            flex: 1; padding: 1.25rem; overflow-y: auto; display: flex; flex-direction: column; gap: 0.75rem;
        }
        .message {
            max-width: 70%; padding: 0.65rem 0.9rem; border-radius: 1.25rem;
            font-size: 0.9rem; line-height: 1.45; word-wrap: break-word;
        }
        .message.customer {
            align-self: flex-start; background: var(--card); border-bottom-left-radius: 0.35rem;
            box-shadow: 0 1px 2px rgba(0,0,0,0.1); color: var(--text);
        }
        .message.admin {
            align-self: flex-end; background: var(--primary); color: white;
            border-bottom-right-radius: 0.35rem;
        }
        .message-time { font-size: 0.7rem; margin-top: 0.2rem; text-align: right; opacity: 0.8; }

        .chat-input-area {
            background: var(--card); padding: 0.85rem 1rem; display: flex; gap: 0.75rem; border-top: 1px solid var(--border);
        }
        .message-input {
            flex: 1; padding: 0.65rem 1rem; border: 1px solid var(--border); border-radius: 2rem;
            font-size: 0.9rem; outline: none; resize: none; max-height: 100px; transition: 0.2s;
            background: var(--card); color: var(--text);
        }
        .message-input:focus { border-color: var(--primary); }
        .send-btn {
            width: 42px; height: 42px; border-radius: 50%; background: var(--primary);
            color: white; border: none; display: flex; align-items: center; justify-content: center;
            cursor: pointer; transition: 0.2s;
        }
        .send-btn:hover { background: #5b21b6; }

        .no-chat {
            display: flex; flex-direction: column; align-items: center; justify-content: center;
            height: 100%; color: var(--muted); text-align: center; padding: 2rem;
        }
        .no-chat i { font-size: 4.5rem; margin-bottom: 1rem; color: #cbd5e1; }

        .back-btn { display: none; font-size: 1.3rem; color: var(--muted); cursor: pointer; }

        @media (max-width: 992px) {
            .sidebar, .chat-sidebar { position: fixed; top: 0; left: 0; width: 100%; height: 100%; z-index: 1050; transform: translateX(-100%); transition: 0.3s; }
            .sidebar.show, .chat-sidebar.show { transform: translateX(0); }
            .chat-area { width: 100%; }
            .back-btn { display: block !important; }
            .header-actions .d-lg-none { display: flex !important; }
        }
    </style>
</head>
<body data-theme="light">

    <div class="admin-layout">
        <!-- Sidebar -->
        <div class="sidebar" id="sidebar">
            <!-- === EXACT HEADER LIKE YOUR IMAGE === -->
            <div class="sidebar-header">
                <h5>Velvet Vogue</h5>
                <p>Admin Panel</p>
            </div>
            <!-- ===================================== -->

            <a href="admin.php" class="nav-link"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
            <a href="admin-products.php" class="nav-link"><i class="fas fa-box"></i> Products</a>
            <a href="admin-orders.php" class="nav-link"><i class="fas fa-shopping-cart"></i> Orders</a>
            <a href="admin-customers.php" class="nav-link"><i class="fas fa-users"></i> Customers</a>
            <a href="messages.php" class="nav-link active"><i class="fas fa-envelope"></i> Messages</a>
            <a href="admin-logout.php" class="nav-link logout"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </div>

        <!-- Main Content -->
        <div class="main-content">
            <div class="topbar">
                <div class="d-flex align-items-center gap-3">
                    <button class="back-btn d-lg-none" onclick="toggleSidebar()">
                        <i class="fas fa-bars"></i>
                    </button>
                    <h1 class="page-title">Messages</h1>
                </div>
                <div class="header-actions">
                    <button class="btn btn-outline-secondary btn-sm me-2 d-lg-none" id="sidebarToggleMobile">
                        <i class="fas fa-bars"></i>
                    </button>
                    <button class="btn btn-outline-secondary btn-sm" id="themeToggle">
                        <i class="fas fa-moon"></i>
                    </button>
                    <button class="refresh-btn" onclick="location.reload()">
                        <i class="fas fa-sync-alt"></i> Refresh
                    </button>
                </div>
            </div>

            <div class="content-area">
                <div class="messages-container">
                    <!-- Chat List -->
                    <div class="chat-sidebar" id="chatSidebar">
                        <div class="chat-header">Conversations</div>
                        <div class="search-box">
                            <i class="fas fa-search search-icon"></i>
                            <input type="text" class="search-input" placeholder="Search messages..." id="searchInput">
                        </div>
                        <div class="chat-list">
                            <?php if (empty($conversations)): ?>
                                <div class="text-center text-muted py-4">No conversations yet.</div>
                            <?php else: ?>
                                <?php foreach ($conversations as $conv): ?>
                                <div class="chat-item" data-email="<?= htmlspecialchars($conv['customer_email']) ?>"
                                     data-phone="<?= htmlspecialchars($conv['customer_phone']) ?>"
                                     onclick="selectChat(this)">
                                    <div class="chat-avatar">
                                        <div class="avatar-img"><?= strtoupper(substr($conv['customer_name'], 0, 1)) ?></div>
                                        <div class="status-dot <?= $conv['customer_status'] === 'online' ? 'status-online' : '' ?>"></div>
                                    </div>
                                    <div class="chat-info">
                                        <div class="d-flex justify-content-between align-items-center mb-1">
                                            <div class="chat-name"><?= htmlspecialchars($conv['customer_name']) ?></div>
                                            <div class="chat-time"><?= time_ago($conv['timestamp']) ?></div>
                                        </div>
                                        <div class="d-flex justify-content-between align-items-center">
                                            <div class="chat-preview"><?= htmlspecialchars(substr($conv['last_message'], 0, 50)) . (strlen($conv['last_message']) > 50 ? '...' : '') ?></div>
                                            <?php if ($conv['unread_count'] > 0): ?>
                                                <div class="unread-badge"><?= $conv['unread_count'] ?></div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Chat Area -->
                    <div class="chat-area" id="chatArea">
                        <div class="no-chat">
                            <i class="fab fa-whatsapp"></i>
                            <h4>Select a conversation</h4>
                            <p>to start messaging</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        let currentEmail = '', currentPhone = '', currentName = '';

        document.addEventListener('DOMContentLoaded', () => {
            const themeToggle = document.getElementById('themeToggle');
            const body = document.body;
            const savedTheme = localStorage.getItem('theme') || 'light';
            body.setAttribute('data-theme', savedTheme);
            themeToggle.innerHTML = savedTheme === 'dark' ? '<i class="fas fa-sun"></i>' : '<i class="fas fa-moon"></i>';

            themeToggle.addEventListener('click', () => {
                const current = body.getAttribute('data-theme');
                const newTheme = current === 'dark' ? 'light' : 'dark';
                body.setAttribute('data-theme', newTheme);
                localStorage.setItem('theme', newTheme);
                themeToggle.innerHTML = newTheme === 'dark' ? '<i class="fas fa-sun"></i>' : '<i class="fas fa-moon"></i>';
            });

            document.getElementById('sidebarToggleMobile')?.addEventListener('click', toggleSidebar);
        });

        function selectChat(el) {
            document.querySelectorAll('.chat-item').forEach(i => i.classList.remove('active'));
            el.classList.add('active');
            currentEmail = el.dataset.email;
            currentPhone = el.dataset.phone;
            currentName = el.querySelector('.chat-name').textContent.trim();
            loadChat();
            markAsRead();
            if (window.innerWidth <= 992) hideSidebar();
        }

        function loadChat() {
            if (!currentEmail) return;
            fetch(`?load=1&email=${encodeURIComponent(currentEmail)}`)
                .then(r => r.text())
                .then(html => {
                    document.getElementById('chatArea').innerHTML = html;
                    scrollToBottom();
                });
        }

        function sendReply() {
            const input = document.getElementById('messageInput');
            const msg = input.value.trim();
            if (!msg || !currentEmail) return;

            const fd = new FormData();
            fd.append('action', 'send_reply');
            fd.append('customer_email', currentEmail);
            fd.append('customer_name', currentName);
            fd.append('customer_phone', currentPhone);
            fd.append('reply', msg);

            fetch('', { method: 'POST', body: fd })
                .then(r => r.json())
                .then(data => {
                    if (data.success) {
                        input.value = ''; input.style.height = 'auto';
                        loadChat();
                        if (data.wa_url) window.open(data.wa_url, '_blank');
                    }
                });
        }

        function markAsRead() {
            if (!currentEmail) return;
            const fd = new FormData();
            fd.append('action', 'mark_read');
            fd.append('customer_email', currentEmail);
            fetch('', { method: 'POST', body: fd });
        }

        function scrollToBottom() {
            const el = document.getElementById('chatMessages');
            if (el) el.scrollTop = el.scrollHeight;
        }

        document.getElementById('searchInput')?.addEventListener('input', function() {
            const term = this.value.toLowerCase();
            document.querySelectorAll('.chat-item').forEach(item => {
                const name = item.querySelector('.chat-name').textContent.toLowerCase();
                const msg = item.querySelector('.chat-preview').textContent.toLowerCase();
                item.style.display = (name.includes(term) || msg.includes(term)) ? 'flex' : 'none';
            });
        });

        document.addEventListener('keydown', e => {
            if (e.target.id === 'messageInput' && e.key === 'Enter' && !e.shiftKey) {
                e.preventDefault(); sendReply();
            }
        });

        document.addEventListener('input', e => {
            if (e.target.id === 'messageInput') {
                e.target.style.height = 'auto';
                e.target.style.height = Math.min(e.target.scrollHeight, 100) + 'px';
            }
        });

        setInterval(() => currentEmail && loadChat(), 5000);

        function toggleSidebar() { document.getElementById('sidebar').classList.toggle('show'); }
        function hideSidebar() { document.getElementById('chatSidebar').classList.remove('show'); }
        function showSidebar() { document.getElementById('chatSidebar').classList.add('show'); }
    </script>
</body>
</html>