<?php
// fetch.php
session_start();
header('Content-Type: application/json');

// Include whatever file defines $mainURL and getJSONFromURL()
include "../includes/functions.php";
require_once __DIR__ . "/../../includes/config.php";

// Stop early if no conversation_id was passed in the URL
if (empty($_GET['conversation_id'])) {
    http_response_code(400);
    echo json_encode(['error' => 'Missing conversation_id']);
    exit;
}

$conversationId = urlencode($_GET['conversation_id']);
$messagesDataURL = $mainURL . "/api/messages/" . $conversationId;
$messagesResponse = getJSONFromURL($messagesDataURL);

// Send the response back to JavaScript
echo is_string($messagesResponse) ? $messagesResponse : json_encode($messagesResponse);
?>