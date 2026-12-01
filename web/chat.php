<?php
require_once __DIR__ . "/../includes/config.php";
require_once __DIR__ . "/includes/language_switch.php";

if (!isset($_SESSION['user'])) {
    header("Location: login.php?page=login");
    exit;
}

$conversationId = isset($_GET['conversation_id'])
    ? filter_var($_GET['conversation_id'], FILTER_VALIDATE_INT)
    : null;
$recipientId = isset($_GET['recipient_id'])
    ? filter_var($_GET['recipient_id'], FILTER_VALIDATE_INT)
    : null;

if (
    $conversationId === false || ($conversationId !== null && $conversationId < 1) ||
    $recipientId === false || ($recipientId !== null && $recipientId < 1) ||
    ($conversationId !== null && $recipientId !== null) ||
    ($recipientId !== null && $recipientId === (int)($_SESSION['user']['userid'] ?? 0))
) {
    http_response_code(400);
    exit('Invalid chat target.');
}

if ($recipientId !== null) {
    require_once __DIR__ . "/includes/chat_helpers.php";
    $existingConversationId = findDirectConversationId(
        (int)$_SESSION['user']['userid'],
        $recipientId
    );

    if ($existingConversationId !== null) {
        header('Location: chat.php?conversation_id=' . $existingConversationId);
        exit;
    }
}

include "includes/functions.php";
include "includes/header.php";
include "includes/navbar.php";
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <style>
        #chat-box {
            display: flex;
            flex-direction: column;
            gap: 8px;
            height: 350px;
            border: 1px solid #ccc;
            padding: 10px;
            overflow-y: scroll;
            margin-bottom: 10px;
            background: #f9f9f9;
        }
        .msg {
            display: flex;
            flex-direction: column;
            max-width: 80%;
            overflow-wrap: anywhere;
            padding: 8px 12px;
            border-radius: 12px;
        }
        .msg-own {
            align-self: flex-end;
            background: #004B98;
            color: #fff;
        }
        .msg-other {
            align-self: flex-start;
            background: #fff;
            color: #0A2240;
            border: 1px solid #C8C8C8;
        }
        .time {
            align-self: flex-end;
            margin-top: 4px;
            font-size: 0.75em;
            color: #777;
        }
        .msg-own .time { color: #dcecff; }
        form { display: flex; gap: 5px; }
        input[type="text"] { padding: 8px; border: 1px solid #ccc; }
        #message { flex: 1; }
        button { padding: 8px 15px; cursor: pointer; }
        #send-error { color: #b00020; }
    </style>
</head>
<body>

    <div id="chat-box"></div>

    <form id="chat-form">
        <input type="text" id="message" placeholder="Type a message..." required>
        <button type="submit"><?php echo htmlspecialchars($lang['send'], ENT_QUOTES, 'UTF-8'); ?></button>
    </form>
    <p id="send-error" role="alert"></p>

    <script>
        const chatBox = document.getElementById('chat-box');
        const chatForm = document.getElementById('chat-form');
        const sendError = document.getElementById('send-error');

        // Prevent XSS by escaping user text
        function escapeHTML(str) {
            return str.replace(/[&<>'"]/g, tag => ({
                '&': '&amp;', '<': '&lt;', '>': '&gt;', "'": '&#39;', '"': '&quot;'
            }[tag]));
        }

        // Load messages from fetch.php
        let conversationId = <?php echo json_encode(
            $conversationId,
            JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT
        ); ?>;
        const recipientId = <?php echo json_encode(
            $recipientId,
            JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT
        ); ?>;
        const currentUserId = <?php echo json_encode((int)$_SESSION['user']['userid']); ?>;

        async function loadMessages() {
            try {
                if (!conversationId) {
                    chatBox.textContent = recipientId
                        ? 'Send a message to start this conversation.'
                        : 'No conversation selected.';
                    return;
                }

                const response = await fetch(
                    'processes/fetch.php?conversation_id=' + encodeURIComponent(conversationId)
                );
                const payload = await response.json();

                if (!response.ok || payload.success !== true || !Array.isArray(payload.data)) {
                    throw new Error(payload.message || `Unable to load messages (${response.status})`);
                }

                const isScrolledToBottom =
                    chatBox.scrollHeight - chatBox.clientHeight <= chatBox.scrollTop + 20;

                chatBox.innerHTML = payload.data.length
                    ? payload.data.map(message => {
                        const messageClass = Number(message.sender_id) === currentUserId
                            ? 'msg-own'
                            : 'msg-other';
                        return `<div class="msg ${messageClass}">` +
                            `${escapeHTML(String(message.message_text ?? ''))}` +
                            `<span class="time">${escapeHTML(String(message.sentOn ?? ''))}</span></div>`;
                    }).join('')
                    : 'No messages in this conversation yet.';

                if (isScrolledToBottom) {
                    chatBox.scrollTop = chatBox.scrollHeight;
                }
            } catch (error) {
                const details = error instanceof Error ? error.message : String(error);
                chatBox.textContent = `Unable to load messages: ${details}`;
                console.error('Failed to load chat messages', error);
            }
        }

        // Send message to send.php
        chatForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            const messageInput = document.getElementById('message');
            const sendButton = chatForm.querySelector('button[type="submit"]');
            const message = messageInput.value.trim();

            if (!message) {
                return;
            }

            sendButton.disabled = true;
            sendError.textContent = '';

            try {
                const requestData = { message };
                if (conversationId) {
                    requestData.conversation_id = conversationId;
                } else {
                    requestData.recipient_id = recipientId;
                }

                const response = await fetch('processes/send.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(requestData)
                });
                const payload = await response.json();

                if (!response.ok || payload.success !== true) {
                    throw new Error(payload.message || `Unable to send message (${response.status})`);
                }

                const savedConversationId = Number(payload.data && payload.data.conversation_id);
                if (!Number.isSafeInteger(savedConversationId) || savedConversationId < 1) {
                    throw new Error('The server did not return a valid conversation ID.');
                }

                conversationId = savedConversationId;
                const chatUrl = new URL(window.location.href);
                chatUrl.searchParams.delete('recipient_id');
                chatUrl.searchParams.set('conversation_id', String(conversationId));
                window.history.replaceState({}, '', chatUrl);

                messageInput.value = '';
                await loadMessages();
                chatBox.scrollTop = chatBox.scrollHeight;
            } catch (error) {
                const details = error instanceof Error ? error.message : String(error);
                sendError.textContent = `Unable to send message: ${details}`;
                console.error('Failed to send chat message', error);
            } finally {
                sendButton.disabled = false;
            }
        });

        // Initial load + poll every 2 seconds
        loadMessages();
        setInterval(loadMessages, 2000);
    </script>

</body>
</html>

<?php
    include "includes/footer.php";