<?php

header("Content-Type: application/json; charset=UTF-8");
require_once __DIR__ . "/../../includes/config.php";
require_once __DIR__ . "/../../includes/WFDatabase.php";
$method = $_SERVER["REQUEST_METHOD"];

// Determine whether a user ID was supplied in the URL. Examples: /api/chats or /api/chats/25

$path = parse_url($_SERVER["REQUEST_URI"], PHP_URL_PATH);
$parts = explode("/", trim($path, "/"));
$userId = null;

/*
Find "chats" in the URL.

Example:

api / chats / 25
      ^
*/

$chatsIndex = array_search("chats", $parts);

if (
    $chatsIndex !== false &&
    isset($parts[$chatsIndex + 1]) &&
    $parts[$chatsIndex + 1] !== ""
) {

    $userId = $parts[$chatsIndex + 1];
}

/*

Get api/chats/{userId} - Retrieve all chats for a specific user.

*/

if ($userId !== null) {

    if (!ctype_digit($userId)) {

        http_response_code(400);

        echo json_encode([
            "success" => false,
            "message" => "User ID must be numeric."
        ]);

        exit;
    }


    $sql = "
        SELECT
            c.conversation_id,
            c.conversation_type,
            c.createdByID,
            c.createdOn,
            GROUP_CONCAT(
                DISTINCT COALESCE(
                    NULLIF(TRIM(CONCAT_WS(' ', other_user.first_name, other_user.last_name)), ''),
                    NULLIF(TRIM(other_user.email), ''),
                    CONCAT('User ', other_user.userid)
                )
                ORDER BY other_user.userid
                SEPARATOR ', '
            ) AS participant_name
        FROM conversations c
        JOIN conversation_participants current_participant
            ON c.conversation_id = current_participant.conversation_id
        LEFT JOIN conversation_participants other_participant
            ON c.conversation_id = other_participant.conversation_id
            AND other_participant.userid <> current_participant.userid
        LEFT JOIN users other_user
            ON other_participant.userid = other_user.userid
        WHERE current_participant.userid = :user_id
        GROUP BY
            c.conversation_id,
            c.conversation_type,
            c.createdByID,
            c.createdOn
        ORDER BY c.createdOn DESC, c.conversation_id DESC;
    ";

    $params=[":user_id" => $userId];

    $chats = WFDatabase::getDataFromSQL($sql,$params);


    if (!$chats) {

        $chats = [];
        
    }


    http_response_code(200);

    echo json_encode([
        "success" => true,
        "data" => $chats
    ]);

    exit;
}

/*

Post api/chats - Create a new chat.

*/

//TODO: Implement POST method to create a new chat