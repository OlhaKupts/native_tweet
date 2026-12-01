<?php
    $conversationId = isset($_GET['conversation_id']) ? $_GET['conversation_id'] : null;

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
            height: 350px; border: 1px solid #ccc; padding: 10px; 
            overflow-y: scroll; margin-bottom: 10px; background: #f9f9f9; 
        }
        .msg { margin-bottom: 8px; }
        .time { font-size: 0.75em; color: #777; margin-left: 6px; }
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
        <button type="submit">Send</button>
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
        const conversationId = <?php echo json_encode(
            $conversationId,
            JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT
        ); ?>;

        async function loadMessages() {
            try {
                if (!conversationId) {
                    chatBox.textContent = 'No conversation selected.';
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
                    ? payload.data.map(message =>
                        `<div class="msg">${escapeHTML(String(message.message_text ?? ''))}` +
                        `<span class="time">${escapeHTML(String(message.sentOn ?? ''))}</span></div>`
                    ).join('')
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
                const response = await fetch('processes/send.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        conversation_id: conversationId,
                        message
                    })
                });
                const payload = await response.json();

                if (!response.ok || payload.success !== true) {
                    throw new Error(payload.message || `Unable to send message (${response.status})`);
                }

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