<?php
/**
 * UniConnect - Private Messaging Page
 */
require_once __DIR__ . '/../includes/auth.php';

$currentUser = requireLogin();
$pdo         = getDB();
$userId      = (int)$currentUser['id'];
$pageTitle   = 'Messages';
$activeNav   = 'messages';
$extraJs     = ['assets/js/messages.js'];

$initialConv = (int)($_GET['conv'] ?? 0);

// Handle ?to=USER_ID shortcut from profile/friends
if (!empty($_GET['to'])) {
    $peerId = (int)$_GET['to'];
    if ($peerId > 0 && $peerId !== $userId) {
        $stmt = $pdo->prepare('
            SELECT cm1.conversation_id
            FROM conversation_members cm1
            INNER JOIN conversation_members cm2 ON cm2.conversation_id = cm1.conversation_id
            WHERE cm1.user_id = ? AND cm2.user_id = ?
            LIMIT 1
        ');
        $stmt->execute([$userId, $peerId]);
        $found = (int)$stmt->fetchColumn();
        if ($found > 0) {
            $initialConv = $found;
        } else {
            $pdo->exec('INSERT INTO conversations (type) VALUES ("direct")');
            $initialConv = (int)$pdo->lastInsertId();
            $pdo->prepare('INSERT INTO conversation_members (conversation_id, user_id, last_read_at) VALUES (?, ?, NOW()), (?, ?, NULL)')
                ->execute([$initialConv, $userId, $initialConv, $peerId]);
        }
    }
}

$convStmt = $pdo->prepare('
    SELECT c.id, c.updated_at,
           other.id AS peer_id, other.full_name AS peer_name,
           (SELECT content FROM messages m WHERE m.conversation_id = c.id AND m.is_deleted = 0 ORDER BY m.created_at DESC LIMIT 1) AS last_message,
           (SELECT COUNT(*) FROM messages m2
            WHERE m2.conversation_id = c.id AND m2.sender_id != ? AND m2.is_deleted = 0
              AND (cm.last_read_at IS NULL OR m2.created_at > cm.last_read_at)) AS unread_count
    FROM conversations c
    INNER JOIN conversation_members cm ON cm.conversation_id = c.id AND cm.user_id = ?
    INNER JOIN conversation_members cm2 ON cm2.conversation_id = c.id AND cm2.user_id != ?
    INNER JOIN users other ON other.id = cm2.user_id
    ORDER BY c.updated_at DESC
');
$convStmt->execute([$userId, $userId, $userId]);
$conversations = $convStmt->fetchAll();

$peersStmt = $pdo->prepare('SELECT id, full_name FROM users WHERE id != ? AND status = "active" ORDER BY full_name');
$peersStmt->execute([$userId]);
$allPeers = $peersStmt->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<div class="app-shell app-shell-2col">
    <?php include __DIR__ . '/../includes/sidebar.php'; ?>

    <main class="center-feed">
        <div class="card chat-shell" id="chatShell" data-initial-conv="<?= $initialConv ?>">
            <div class="chat-list">
                <div class="chat-list-header">
                    <strong>Conversations</strong>
                    <button type="button" class="btn btn-sm btn-primary" onclick="UniConnect.openModal('newChatModal')">
                        <i class="fa-solid fa-plus"></i> New
                    </button>
                </div>
                <?php if ($conversations): ?>
                    <?php foreach ($conversations as $c): ?>
                        <a href="javascript:void(0)"
                           class="chat-thread-item <?= $initialConv === (int)$c['id'] ? 'active' : '' ?>"
                           data-conv-id="<?= (int)$c['id'] ?>"
                           data-peer-name="<?= e($c['peer_name']) ?>"
                           onclick="UniConnectChat.openConversation(<?= (int)$c['id'] ?>, '<?= e($c['peer_name']) ?>')">
                            <span class="avatar-sm avatar-initials"><?= e(userInitials($c['peer_name'])) ?></span>
                            <div style="min-width:0;flex:1;">
                                <div class="flex items-center justify-between">
                                    <strong class="text-sm"><?= e($c['peer_name']) ?></strong>
                                    <?php if ((int)$c['unread_count'] > 0): ?>
                                        <span class="badge badge-danger"><?= (int)$c['unread_count'] ?></span>
                                    <?php endif; ?>
                                </div>
                                <div class="text-xs text-muted" style="white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
                                    <?= e($c['last_message'] ?? 'Start chatting...') ?>
                                </div>
                            </div>
                        </a>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="empty-state"><p class="text-sm">No conversations yet.</p></div>
                <?php endif; ?>
            </div>

            <div class="chat-main">
                <div class="chat-main-header">
                    <strong id="chatPeerName">Select a conversation</strong>
                    <span class="text-xs text-muted"><i class="fa-solid fa-circle text-success" style="font-size:0.55rem;"></i> Live Polling</span>
                </div>
                <div class="chat-messages" id="chatMessages">
                    <div class="empty-state">
                        <i class="fa-regular fa-comments"></i>
                        <p>Choose a student on the left or start a new chat.</p>
                    </div>
                </div>
                <form class="chat-input-bar" id="chatInputForm" enctype="multipart/form-data" hidden>
                    <label class="icon-btn" title="Attach image" style="cursor:pointer;">
                        <i class="fa-regular fa-image"></i>
                        <input type="file" name="attachment" accept="image/*" hidden>
                    </label>
                    <input type="text" name="content" class="form-control" placeholder="Type a message..." autocomplete="off">
                    <button type="submit" class="btn btn-primary">Send</button>
                </form>
            </div>
        </div>
    </main>
</div>

<!-- New Conversation Modal -->
<div class="modal-backdrop" id="newChatModal" hidden>
    <div class="modal-card">
        <div class="modal-header">
            <h3>Start New Conversation</h3>
            <button type="button" class="icon-btn" onclick="UniConnect.closeModal('newChatModal')">&times;</button>
        </div>
        <div class="form-group">
            <label>Select a Student</label>
            <select id="newChatPeer" class="form-control">
                <?php foreach ($allPeers as $p): ?>
                    <option value="<?= (int)$p['id'] ?>"><?= e($p['full_name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="modal-actions">
            <button type="button" class="btn btn-outline" onclick="UniConnect.closeModal('newChatModal')">Cancel</button>
            <button type="button" class="btn btn-primary" onclick="UniConnectChat.startChatWith(Number(document.getElementById('newChatPeer').value))">Open Chat</button>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
