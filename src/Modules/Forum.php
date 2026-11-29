<?php
namespace MoodleWS\Modules;

use MoodleWS\Params;

/** Forums: mod_forum_* */
class Forum extends Module
{
    /** mod_forum_get_forums_by_courses */
    public function byCourses(array $courseIds = []): array
    {
        return $this->c->call('mod_forum_get_forums_by_courses', ['courseids' => array_values($courseIds)]);
    }

    /** mod_forum_get_forum_discussions — $sort e.g. 'd.timemodified DESC' */
    public function discussions(int $forumId, int $page = 0, int $perPage = 0, string $sort = '', int $groupId = 0): array
    {
        return $this->c->call('mod_forum_get_forum_discussions', [
            'forumid' => $forumId, 'sortorder' => $sort === '' ? -1 : $sort, 'page' => $page, 'perpage' => $perPage, 'groupid' => $groupId,
        ]);
    }

    /** mod_forum_get_discussion_posts */
    public function posts(int $discussionId, string $sortBy = 'created', string $sortDirection = 'ASC'): array
    {
        return $this->c->call('mod_forum_get_discussion_posts', [
            'discussionid' => $discussionId, 'sortby' => $sortBy, 'sortdirection' => $sortDirection,
        ]);
    }

    /**
     * mod_forum_add_discussion
     * @param array $options e.g. ['discussionpinned' => true, 'discussionsubscribe' => true, 'attachmentsid' => $draftId]
     */
    public function addDiscussion(int $forumId, string $subject, string $message, array $options = [], int $groupId = 0): array
    {
        return $this->c->call('mod_forum_add_discussion', [
            'forumid' => $forumId, 'subject' => $subject, 'message' => $message,
            'groupid' => $groupId, 'options' => Params::pairs($options),
        ]);
    }

    /** mod_forum_add_discussion_post — reply to a post */
    public function reply(int $postId, string $subject, string $message, array $options = []): array
    {
        return $this->c->call('mod_forum_add_discussion_post', [
            'postid' => $postId, 'subject' => $subject, 'message' => $message, 'options' => Params::pairs($options),
        ]);
    }

    /** mod_forum_delete_post */
    public function deletePost(int $postId): array
    {
        return $this->c->call('mod_forum_delete_post', ['postid' => $postId]);
    }
}
