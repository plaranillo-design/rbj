<?php
session_start();

if (!isset($_SESSION['user_id']) || !in_array(($_SESSION['role'] ?? ''), ['admin', 'superadmin'], true)) {
    header("Location: ../login.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Live Chat - Admin</title>
<link href="https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css" rel="stylesheet">
<link href="assets/admin-enhancements.css" rel="stylesheet">
<style>
* { box-sizing: border-box; }
body { margin: 0; font-family: Arial, sans-serif; background: #f4f6f8; color: #1e2a35; }
.admin-container { display: flex; min-height: 100vh; }
.sidebar {
  width: 220px;
  background: #111;
  color: #fff;
  padding: 20px;
}
.sidebar .logo {
  text-align: center;
  margin-bottom: 20px;
}
.sidebar a {
  display: block;
  color: #fff;
  text-decoration: none;
  padding: 10px;
  margin-bottom: 5px;
}
.sidebar a:hover, .sidebar a.active { background: #444; border-radius: 5px; }
.main {
  flex: 1;
  display: grid;
  grid-template-columns: 340px 1fr;
  gap: 18px;
  padding: 24px;
}
.panel {
  background: #fff;
  border: 1px solid #dfe6ee;
  border-radius: 10px;
  overflow: hidden;
  box-shadow: 0 2px 10px rgba(0,0,0,0.1);
}
.panel-head {
  padding: 13px 14px;
  border-bottom: 1px solid #dfe6ee;
  font-weight: 700;
  color: #c9473c;
  background: #fff;
}
.thread-list {
  max-height: calc(100vh - 130px);
  overflow-y: auto;
}
.thread-item {
  padding: 12px 14px;
  border-bottom: 1px solid #edf1f5;
  cursor: pointer;
}
.thread-item:hover, .thread-item.active { background: #f6f9fc; }
.thread-item .top {
  display: flex;
  justify-content: space-between;
  gap: 8px;
  margin-bottom: 5px;
}
.thread-item .name { font-weight: 700; font-size: 14px; }
.thread-item .time { font-size: 11px; color: #7a8796; }
.thread-item .msg {
  font-size: 12px;
  color: #5f6c7b;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}
.badge {
  background: #c9473c;
  color: #fff;
  border-radius: 999px;
  min-width: 18px;
  height: 18px;
  line-height: 18px;
  text-align: center;
  padding: 0 6px;
  font-size: 11px;
  font-weight: 700;
}
.chat-wrap {
  display: flex;
  flex-direction: column;
  height: calc(100vh - 48px);
}
.chat-feed {
  flex: 1;
  overflow-y: auto;
  padding: 14px;
  background: #f9fbfd;
  display: flex;
  flex-direction: column;
  gap: 9px;
}
.msg {
  margin-bottom: 0;
  max-width: 78%;
  display: flex;
  flex-direction: column;
  gap: 4px;
  align-self: flex-start;
}
.msg-bubble {
  width: fit-content;
  max-width: 100%;
  padding: 9px 11px;
  border-radius: 10px;
  font-size: 13px;
  line-height: 1.45;
}
.msg.user { align-self: flex-start; }
.msg.user .msg-bubble { background: #ffffff; border: 1px solid #d9e2ec; }
.msg.admin { align-self: flex-end; }
.msg.admin .msg-bubble { background: #c9473c; color: #fff; }
.msg-text {
  white-space: pre-wrap;
}
.msg-meta {
  margin-top: 4px;
  display: flex;
  gap: 6px;
  align-items: center;
  justify-content: flex-start;
  font-size: 10px;
  opacity: 0.86;
}
.msg-meta .status {
  font-weight: 700;
}
.msg.admin .msg-meta {
  justify-content: flex-end;
}
.composer {
  display: flex;
  gap: 8px;
  padding: 10px;
  border-top: 1px solid #dfe6ee;
  background: #fff;
}
.composer input {
  flex: 1;
  min-width: 0;
  border: 1px solid #c9d5e2;
  border-radius: 9px;
  padding: 10px;
}
.composer button {
  border: none;
  border-radius: 9px;
  background: #c9473c;
  color: #fff;
  padding: 0 14px;
  cursor: pointer;
}
.empty {
  text-align: center;
  color: #697787;
  padding: 22px;
}
@media (max-width: 980px) {
  .sidebar { display: none; }
  .main { grid-template-columns: 1fr; }
  .thread-list { max-height: 280px; }
  .chat-wrap { height: 62vh; }
}
</style>
</head>
<body>
<div class="admin-container">
  <aside class="sidebar">
    <div class="logo">
      <a href="/rbjsystem/ADMIN/dashboard_admin.php">
        <img src="/rbjsystem/rbjlogo.png" alt="RBJ Logo" style="height: 100px; width: auto; display: block; margin: 0 auto;">
      </a>
    </div>
    <a href="/rbjsystem/ADMIN/dashboard_admin.php">Dashboard</a>
    <a href="/rbjsystem/ADMIN/users_admin.php">Users</a>
    <a href="/rbjsystem/ADMIN/orders_admin.php">Orders</a>
    <a href="/rbjsystem/ADMIN/products_admin.php">Products</a>
      <a href="/rbjsystem/ADMIN/vouchers_admin.php">Vouchers</a>
    <a href="/rbjsystem/ADMIN/feedback_admin.php">Feedbacks</a>
    <a href="/rbjsystem/ADMIN/admin_support.php">Support</a>
    <a href="/rbjsystem/ADMIN/live_chat.php" class="active">Live Chat</a>
    <a href="/rbjsystem/logout.php">Logout</a>
  </aside>

  <main class="main">
    <section class="panel">
      <div class="panel-head">Live Chat Threads</div>
      <div id="threadList" class="thread-list"></div>
    </section>

    <section class="panel chat-wrap">
      <div id="chatHead" class="panel-head">Select a user thread</div>
      <div id="chatFeed" class="chat-feed"></div>
      <form id="chatForm" class="composer">
        <input id="chatInput" type="text" placeholder="Reply to selected user..." maxlength="1000" autocomplete="off">
        <button type="submit"><i class='bx bx-send'></i></button>
      </form>
    </section>
  </main>
</div>

<script>
(function () {
  var api = 'live_chat_api.php';
  var threadList = document.getElementById('threadList');
  var chatHead = document.getElementById('chatHead');
  var chatFeed = document.getElementById('chatFeed');
  var chatForm = document.getElementById('chatForm');
  var chatInput = document.getElementById('chatInput');

  var activeUserId = 0;
  var initialUserId = Number(new URLSearchParams(window.location.search).get('user_id')) || 0;
  var lastMessageId = 0;
  var threads = [];

  function escapeHtml(str) {
    return (str || '').replace(/[&<>"']/g, function (m) {
      return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' })[m];
    });
  }

  function parseDateTime(raw) {
    if (!raw) return null;
    var iso = String(raw).replace(' ', 'T');
    var dt = new Date(iso);
    if (!isNaN(dt.getTime())) return dt;
    dt = new Date(String(raw));
    return isNaN(dt.getTime()) ? null : dt;
  }

  function formatTime(raw) {
    var dt = parseDateTime(raw);
    if (!dt) return '';
    return dt.toLocaleTimeString([], { hour: 'numeric', minute: '2-digit' });
  }

  function formatThreadTime(raw) {
    var dt = parseDateTime(raw);
    if (!dt) return '';
    var now = new Date();
    var sameDay = now.toDateString() === dt.toDateString();
    if (sameDay) return formatTime(raw);
    return dt.toLocaleDateString([], { month: 'short', day: 'numeric' });
  }

  function formatStatus(status) {
    if (status === 'seen') return 'Seen';
    if (status === 'delivered') return 'Delivered';
    return 'Sent';
  }

  function renderThreads() {
    if (!threads.length) {
      threadList.innerHTML = '<div class="empty">No chat threads yet.</div>';
      return;
    }

    threadList.innerHTML = threads.map(function (t) {
      var cls = 'thread-item' + (t.user_id === activeUserId ? ' active' : '');
      var badge = t.unread_count > 0 ? '<span class="badge">' + (t.unread_count > 99 ? '99+' : t.unread_count) + '</span>' : '';
      return (
        '<div class="' + cls + '" data-user-id="' + t.user_id + '">' +
          '<div class="top">' +
            '<span class="name">' + escapeHtml(t.username) + '</span>' +
            '<span class="time">' + escapeHtml(formatThreadTime(t.last_at || '')) + '</span>' +
          '</div>' +
          '<div class="top">' +
            '<span class="msg">' + escapeHtml(t.last_message || '') + '</span>' +
            badge +
          '</div>' +
        '</div>'
      );
    }).join('');
  }

  function appendMessage(msg) {
    var div = document.createElement('div');
    div.className = 'msg ' + (msg.role === 'admin' ? 'admin' : 'user');
    div.dataset.messageId = String(Number(msg.id) || 0);

    var bubble = document.createElement('div');
    bubble.className = 'msg-bubble';

    var text = document.createElement('div');
    text.className = 'msg-text';
    text.textContent = msg.text || '';
    bubble.appendChild(text);
    div.appendChild(bubble);

    var meta = document.createElement('div');
    meta.className = 'msg-meta';

    var timeEl = document.createElement('span');
    timeEl.className = 'time';
    timeEl.textContent = msg.created_time || formatTime(msg.created_at) || '--:--';
    meta.appendChild(timeEl);

    if (msg.role === 'admin') {
      var statusEl = document.createElement('span');
      statusEl.className = 'status';
      statusEl.textContent = formatStatus(msg.delivery_status);
      meta.appendChild(statusEl);
    }

    div.appendChild(meta);
    chatFeed.appendChild(div);
    chatFeed.scrollTop = chatFeed.scrollHeight;
  }

  function updateMessageStatus(update) {
    var id = Number(update && update.id);
    if (!id) return;
    var node = chatFeed.querySelector('.msg.admin[data-message-id="' + id + '"]');
    if (!node) return;
    var statusEl = node.querySelector('.msg-meta .status');
    if (!statusEl) return;
    statusEl.textContent = formatStatus(update.delivery_status);
  }

  async function fetchThreads() {
    try {
      var res = await fetch(api + '?action=threads', { credentials: 'same-origin' });
      if (!res.ok) return;
      var data = await res.json();
      if (!data.ok) return;
      threads = data.threads || [];
      if (initialUserId > 0 && !activeUserId) {
        var matched = threads.find(function (t) { return t.user_id === initialUserId; });
        if (matched) {
          activeUserId = initialUserId;
          chatHead.textContent = 'Chat with ' + matched.username;
          fetchMessages(true);
        }
      }
      renderThreads();
    } catch (e) {}
  }

  async function fetchMessages(reset) {
    if (!activeUserId) return;
    if (reset) {
      lastMessageId = 0;
      chatFeed.innerHTML = '';
    }
    try {
      var res = await fetch(api + '?action=fetch&user_id=' + encodeURIComponent(activeUserId) + '&since_id=' + encodeURIComponent(lastMessageId) + '&client_last_id=' + encodeURIComponent(lastMessageId), { credentials: 'same-origin' });
      if (!res.ok) return;
      var data = await res.json();
      if (!data.ok) return;
      var messages = data.messages || [];
      messages.forEach(function (msg) {
        appendMessage(msg);
        lastMessageId = Math.max(lastMessageId, Number(msg.id) || 0);
      });
      var updates = Array.isArray(data.status_updates) ? data.status_updates : [];
      updates.forEach(updateMessageStatus);
      await markRead();
      await fetchThreads();
    } catch (e) {}
  }

  async function markRead() {
    if (!activeUserId) return;
    try {
      var body = new URLSearchParams();
      body.set('action', 'mark_read');
      body.set('user_id', String(activeUserId));
      await fetch(api, {
        method: 'POST',
        body: body,
        credentials: 'same-origin',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8' }
      });
    } catch (e) {}
  }

  threadList.addEventListener('click', function (e) {
    var item = e.target.closest('.thread-item[data-user-id]');
    if (!item) return;
    activeUserId = Number(item.getAttribute('data-user-id')) || 0;
    var thread = threads.find(function (t) { return t.user_id === activeUserId; });
    chatHead.textContent = thread ? ('Chat with ' + thread.username) : 'Chat';
    renderThreads();
    fetchMessages(true);
  });

  chatForm.addEventListener('submit', async function (e) {
    e.preventDefault();
    if (!activeUserId) return;
    var text = chatInput.value.trim();
    if (!text) return;
    try {
      var body = new URLSearchParams();
      body.set('action', 'send');
      body.set('user_id', String(activeUserId));
      body.set('message', text);
      var res = await fetch(api, {
        method: 'POST',
        body: body,
        credentials: 'same-origin',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8' }
      });
      if (!res.ok) return;
      var data = await res.json();
      if (!data.ok) return;
      chatInput.value = '';
      fetchMessages(false);
    } catch (e) {}
  });

  fetchThreads();
  setInterval(fetchThreads, 3500);
  setInterval(function () { fetchMessages(false); }, 2000);
})();
</script>
</body>
</html>



