<?php
namespace MoodleWS\Modules;

/** Messaging and notifications: core_message_*, message_popup_* */
class Messages extends Module
{
    /** core_message_send_instant_messages — text to one user. Returns [['msgid'=>..,'text'=>..], ...] */
    public function send(int $toUserId, string $text, int $format = 1): array
    {
        return $this->c->call('core_message_send_instant_messages', [
            'messages' => [['touserid' => $toUserId, 'text' => $text, 'textformat' => $format]],
        ]);
    }

    /** core_message_send_messages_to_conversation */
    public function sendToConversation(int $conversationId, string $text, int $format = 1): array
    {
        return $this->c->call('core_message_send_messages_to_conversation', [
            'conversationid' => $conversationId, 'messages' => [['text' => $text, 'textformat' => $format]],
        ]);
    }

    /** core_message_get_conversations — $type: 1 individual | 2 group | 3 self */
    public function conversations(int $limit = 0, int $offset = 0, ?int $type = null, ?bool $favourites = null, int $userId = 0): array
    {
        return $this->c->call('core_message_get_conversations', [
            'userid' => $userId ?: $this->c->userId(), 'limitfrom' => $offset, 'limitnum' => $limit,
            'type' => $type, 'favourites' => $favourites,
        ]);
    }

    /** core_message_get_conversation_messages */
    public function messages(int $conversationId, int $limit = 0, int $offset = 0, bool $newestFirst = false, int $userId = 0): array
    {
        return $this->c->call('core_message_get_conversation_messages', [
            'currentuserid' => $userId ?: $this->c->userId(), 'convid' => $conversationId,
            'limitfrom' => $offset, 'limitnum' => $limit, 'newest' => $newestFirst,
        ]);
    }

    /** core_message_get_unread_conversations_count */
    public function unreadCount(int $userId = 0)
    {
        return $this->c->call('core_message_get_unread_conversations_count', ['useridto' => $userId ?: $this->c->userId()]);
    }

    /** message_popup_get_popup_notifications (the bell icon) */
    public function notifications(int $limit = 20, int $offset = 0, bool $newestFirst = true, int $userId = 0): array
    {
        return $this->c->call('message_popup_get_popup_notifications', [
            'useridto' => $userId ?: $this->c->userId(), 'newestfirst' => $newestFirst, 'limit' => $limit, 'offset' => $offset,
        ]);
    }

    /** core_message_mark_all_notifications_as_read */
    public function markAllNotificationsRead(int $userId = 0)
    {
        return $this->c->call('core_message_mark_all_notifications_as_read', ['useridto' => $userId ?: $this->c->userId()]);
    }
}
