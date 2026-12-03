<?php
require_once __DIR__ . "/../../includes/WFDatabase.php";

function findDirectConversationId(int $userId, int $otherUserId): ?int {
    $conversations = WFDatabase::getDataFromSQL(
        "SELECT c.conversation_id
         FROM conversations c
         WHERE COALESCE(c.conversation_type, 'direct') = 'direct'
           AND EXISTS (
               SELECT 1
               FROM conversation_participants first_participant
               WHERE first_participant.conversation_id = c.conversation_id
                 AND first_participant.userid = :first_user
           )
           AND EXISTS (
               SELECT 1
               FROM conversation_participants second_participant
               WHERE second_participant.conversation_id = c.conversation_id
                 AND second_participant.userid = :second_user
           )
           AND NOT EXISTS (
               SELECT 1
               FROM conversation_participants extra_participant
               WHERE extra_participant.conversation_id = c.conversation_id
                 AND extra_participant.userid NOT IN (:exclude_first, :exclude_second)
           )
         ORDER BY c.createdOn DESC, c.conversation_id DESC
         LIMIT 1",
        [
            ':first_user' => $userId,
            ':second_user' => $otherUserId,
            ':exclude_first' => $userId,
            ':exclude_second' => $otherUserId
        ]
    );

    return $conversations ? (int)$conversations[0]['conversation_id'] : null;
}
