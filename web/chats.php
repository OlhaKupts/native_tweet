<?php
require_once __DIR__ . "/../includes/config.php";

include "includes/functions.php";
include "includes/header.php";
include "includes/navbar.php";

if (!isset($_SESSION['user'])) {
    header("Location: login.php?page=login");
    exit;
}

$chatsDataURL = $mainURL."/api/chats/{$_SESSION['user']['userid']}";
$chatsResponse = getJSONFromURL($chatsDataURL);

$chats = $chatsResponse["data"];

if (empty($chats)) {
    echo "<h1>" . htmlspecialchars($lang['no_chats'], ENT_QUOTES, 'UTF-8') . "</h1>";
} else {
    echo "<h1>" . htmlspecialchars($lang['your_chats'], ENT_QUOTES, 'UTF-8') . "</h1>";
}

foreach ($chats as $chat) {
    $participantName = trim((string)($chat["participant_name"] ?? ""));
    if ($participantName === "") {
        $participantName = ($chat["conversation_type"] ?? "") === "group"
            ? "Group conversation"
            : "Chat";
    }

    echo "<div class='chat'>";
    echo "<a href='chat.php?conversation_id=" . htmlspecialchars($chat["conversation_id"]) . "'>";
    echo "<h2>" . htmlspecialchars($participantName, ENT_QUOTES, 'UTF-8') . "</h2>";
    echo "</a>";
    echo "</div>";
}


include "includes/footer.php";