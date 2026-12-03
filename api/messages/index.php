<?php

header("Content-Type: application/json; charset=UTF-8");
require_once __DIR__ . "/../../includes/config.php";
require_once __DIR__ . "/../../includes/WFDatabase.php";
$method = $_SERVER["REQUEST_METHOD"];

// Determine whether a user ID was supplied in the URL. Examples: /api/chats or /api/chats/25

$path = parse_url($_SERVER["REQUEST_URI"], PHP_URL_PATH);
$parts = explode("/", trim($path, "/"));
$conversationId = null;

/*
Find "messages" in the URL.

Example:

api / messages / 25
      ^
*/

$messagesIndex = array_search("messages", $parts);

if (
    $messagesIndex !== false &&
    isset($parts[$messagesIndex + 1]) &&
    $parts[$messagesIndex + 1] !== ""
) {

    $conversationId = $parts[$messagesIndex + 1];
}

/*

Get api/messages/{conversationId} - Retrieve all messages for a specific conversation.

*/

if ($conversationId !== null) {

    if (!ctype_digit($conversationId)) {

        http_response_code(400);

        echo json_encode([
            "success" => false,
            "message" => "Conversation ID must be numeric."
        ]);

        exit;
    }


    $sql = "
        SELECT
            message_id,
            sender_id,
            message_text,
            sentOn,
            is_deleted
        FROM (
            SELECT
                message_id,
                sender_id,
                message_text,
                sentOn,
                is_deleted
            FROM messages
            WHERE conversation_id = :conversation_id
            ORDER BY sentOn DESC, message_id DESC
            LIMIT 50
        ) AS recent_messages
        ORDER BY sentOn ASC, message_id ASC;
    ";

    $params=[":conversation_id" => $conversationId];

    $messages = WFDatabase::getDataFromSQL($sql,$params);


    if (!$messages) {

        $messages = [];
        
    }


    http_response_code(200);

    echo json_encode([
        "success" => true,
        "data" => $messages
    ]);

    exit;
}

/*

Post api/messages - Create a new message.

*/

//TODO: Implement POST method to create a new message