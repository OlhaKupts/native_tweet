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

$conversationId = filter_var($data['conversation_id'] ?? null, FILTER_VALIDATE_INT);
$message = $data['message'] ?? null;

if ($conversationId === false || $conversationId === null || $conversationId < 1) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'A valid conversation_id is required.']);
    exit;
}

if (!is_string($message) || trim($message) === '') {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Message text cannot be empty.']);
    exit;
}

require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/WFDatabase.php';

try {
    $participants = WFDatabase::getDataFromSQL(
        'SELECT 1 FROM conversation_participants
         WHERE conversation_id = :conversation_id AND userid = :userid
         LIMIT 1',
        [
            ':conversation_id' => $conversationId,
            ':userid' => $senderId
        ]
    );

    if (!$participants) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'You are not a participant in this conversation.']);
        exit;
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

    http_response_code(201);
    echo json_encode([
        'success' => true,
        'data' => ['message_id' => (int)$messageId]
    ]);
} catch (PDOException $error) {
    error_log('Message send failed: ' . $error->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Unable to save the message.']);
}
