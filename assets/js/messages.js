/**
 * UniConnect - Private Messaging (Vanilla JS Fetch Polling)
 */
(function () {
    'use strict';

    let activeConvId = null;
    let lastMsgId = 0;
    let pollTimer = null;

    function appendMessages(messages) {
        const container = document.getElementById('chatMessages');
        if (!container || !messages.length) return;
        const empty = container.querySelector('.empty-state');
        if (empty) empty.remove();

        messages.forEach(m => {
            if (document.getElementById('msg-' + m.id)) return;
            lastMsgId = Math.max(lastMsgId, Number(m.id));
            const row = document.createElement('div');
            row.className = 'msg-row ' + (m.is_mine ? 'mine' : '');
            row.id = 'msg-' + m.id;
            row.innerHTML = `
                <div class="msg-bubble">
                    ${UniConnect.escapeHtml(m.content)}
                    ${m.attachment_path ? `<div class="mt-1"><img src="${UniConnect.escapeHtml(UniConnect.url(m.attachment_path))}" style="max-width:220px;border-radius:8px;"></div>` : ''}
                </div>
                <div class="msg-time">
                    ${UniConnect.escapeHtml(m.time_str)}
                    ${m.is_mine ? `· <button type="button" class="btn-ghost text-xs text-danger" style="border:none;cursor:pointer;padding:0;" onclick="UniConnectChat.deleteMessage(${m.id})">Delete</button>` : ''}
                </div>
            `;
            container.appendChild(row);
        });
        container.scrollTop = container.scrollHeight;
    }

    async function pollMessages() {
        if (!activeConvId) return;
        const res = await UniConnect.api(`api/messages.php?action=messages&conversation_id=${activeConvId}&after_id=${lastMsgId}`);
        if (res.success && res.messages) {
            appendMessages(res.messages);
        }
    }

    async function openConversation(convId, peerName) {
        activeConvId = convId;
        lastMsgId = 0;
        const header = document.getElementById('chatPeerName');
        const container = document.getElementById('chatMessages');
        const inputBar = document.getElementById('chatInputForm');
        if (header) header.textContent = peerName;
        if (container) container.innerHTML = '<div class="empty-state"><p>Loading messages...</p></div>';
        if (inputBar) inputBar.hidden = false;

        document.querySelectorAll('.chat-thread-item').forEach(el => {
            el.classList.toggle('active', Number(el.dataset.convId) === convId);
        });

        await pollMessages();
        if (container && !container.children.length) {
            container.innerHTML = '<div class="empty-state"><p>No messages yet. Say hello!</p></div>';
        }

        if (pollTimer) clearInterval(pollTimer);
        pollTimer = setInterval(pollMessages, 3000);
    }

    async function deleteMessage(msgId) {
        const res = await UniConnect.api('api/messages.php', {
            method: 'POST',
            body: JSON.stringify({ action: 'delete', message_id: msgId }),
        });
        if (res.success) {
            const el = document.getElementById('msg-' + msgId);
            if (el) el.remove();
        }
    }

    async function startChatWith(peerId) {
        const res = await UniConnect.api('api/messages.php', {
            method: 'POST',
            body: JSON.stringify({ action: 'start', peer_id: peerId }),
        });
        if (res.success) {
            window.location.href = UniConnect.url('pages/messages.php?conv=' + res.conversation_id);
        } else {
            UniConnect.toast(res.message || 'Could not start chat.', 'error');
        }
    }

    document.addEventListener('DOMContentLoaded', () => {
        const form = document.getElementById('chatInputForm');
        if (form) {
            form.addEventListener('submit', async (e) => {
                e.preventDefault();
                if (!activeConvId) return;
                const formData = new FormData(form);
                formData.append('action', 'send');
                formData.append('conversation_id', activeConvId);
                const res = await UniConnect.api('api/messages.php', {
                    method: 'POST',
                    body: formData,
                });
                if (res.success) {
                    form.reset();
                    await pollMessages();
                } else {
                    UniConnect.toast(res.message || 'Failed to send.', 'error');
                }
            });
        }

        const initialConv = document.getElementById('chatShell')?.dataset.initialConv;
        if (initialConv && Number(initialConv) > 0) {
            const activeItem = document.querySelector(`.chat-thread-item[data-conv-id="${initialConv}"]`);
            if (activeItem) {
                openConversation(Number(initialConv), activeItem.dataset.peerName);
            }
        }
    });

    window.UniConnectChat = { openConversation, deleteMessage, startChatWith };
})();
