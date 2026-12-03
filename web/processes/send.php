<?php
session_start();
header('Content-Type: application/json; charset=UTF-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed.']);
    exit;
}

$senderId = filter_var($_SESSION['user']['userid'] ?? null, FILTER_VALIDATE_INT);
if ($senderId === false || $senderId === null || $senderId < 1) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'You must be logged in to send messages.']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
if (!is_array($data) || json_last_error() !== JSON_ERROR_NONE) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid JSON request body.']);
    exit;
}

$conversationId = array_key_exists('conversation_id', $data) && $data['conversation_id'] !== null
    ? filter_var($data['conversation_id'], FILTER_VALIDATE_INT)
    : null;
$recipientId = array_key_exists('recipient_id', $data) && $data['recipient_id'] !== null
    ? filter_var($data['recipient_id'], FILTER_VALIDATE_INT)
    : null;
$message = $data['message'] ?? null;

if (($conversationId === null) === ($recipientId === null)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Provide either a conversation_id or recipient_id.']);
    exit;
}

if ($conversationId !== null && ($conversationId === false || $conversationId < 1)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'A valid conversation_id is required.']);
    exit;
}

if ($recipientId !== null && ($recipientId === false || $recipientId < 1 || $recipientId === $senderId)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'A valid recipient_id is required.']);
    exit;
}

if (!is_string($message) || trim($message) === '') {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Message text cannot be empty.']);
    exit;
}

require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../includes/chat_helpers.php';

$transactionStarted = false;

try {
    WFDatabase::startTransaction();
    $transactionStarted = true;

    if ($recipientId !== null) {
        $lockedUsers = WFDatabase::getDataFromSQL(
            'SELECT userid
             FROM users
             WHERE userid IN (:sender_id, :recipient_id)
             ORDER BY userid
             FOR UPDATE',
            [
                ':sender_id' => $senderId,
                ':recipient_id' => $recipientId
            ]
        );

        if (count($lockedUsers) !== 2) {
            WFDatabase::rollbackTransaction();
            $transactionStarted = false;
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Recipient not found.']);
            exit;
        }

        $existingConversationId = findDirectConversationId($senderId, $recipientId);

        if ($existingConversationId !== null) {
            $conversationId = $existingConversationId;
        } else {
            $conversationId = (int)WFDatabase::executeSQL(
                "INSERT INTO conversations (conversation_type, createdByID)
                 VALUES ('direct', :created_by)",
                [':created_by' => $senderId],
                true
            );

            WFDatabase::executeSQL(
                'INSERT INTO conversation_participants (conversation_id, userid)
                 VALUES (:conversation_id, :userid)',
                [':conversation_id' => $conversationId, ':userid' => $senderId]
            );

            WFDatabase::executeSQL(
                'INSERT INTO conversation_participants (conversation_id, userid)
                 VALUES (:conversation_id, :userid)',
                [':conversation_id' => $conversationId, ':userid' => $recipientId]
            );
        }
    } else {
        $participants = WFDatabase::getDataFromSQL(
            'SELECT 1
             FROM conversation_participants
             WHERE conversation_id = :conversation_id AND userid = :userid
             LIMIT 1',
            [
                ':conversation_id' => $conversationId,
                ':userid' => $senderId
            ]
        );

        if (!$participants) {
            WFDatabase::rollbackTransaction();
            $transactionStarted = false;
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'You are not a participant in this conversation.']);
            exit;
        }
    }

    $messageId = WFDatabase::executeSQL(
        'INSERT INTO messages (conversation_id, sender_id, message_text, sentOn, is_deleted)
         VALUES (:conversation_id, :sender_id, :message_text, CURRENT_TIMESTAMP, 0)',
        [
            ':conversation_id' => $conversationId,
            ':sender_id' => $senderId,
            ':message_text' => trim($message)
        ],
        true
    );

    WFDatabase::commitTransaction();
    $transactionStarted = false;

    http_response_code(201);
    echo json_encode([
        'success' => true,
        'data' => [
            'message_id' => (int)$messageId,
            'conversation_id' => (int)$conversationId
        ]
    ]);
} catch (PDOException $error) {
    if ($transactionStarted) {
        try {
            WFDatabase::rollbackTransaction();
        } catch (PDOException $rollbackError) {
            error_log('Message transaction rollback failed: ' . $rollbackError->getMessage());
        }
    }

    error_log('Message send failed: ' . $error->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Unable to save the message.']);
}
