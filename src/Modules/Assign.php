<?php
namespace MoodleWS\Modules;

/** Assignments: mod_assign_* (submissions are built on Files::uploadToDraft) */
class Assign extends Module
{
    /** mod_assign_get_assignments — returns ['courses' => [['assignments' => [...]]]] */
    public function byCourses(array $courseIds = [], array $capabilities = []): array
    {
        return $this->c->call('mod_assign_get_assignments', ['courseids' => array_values($courseIds), 'capabilities' => $capabilities]);
    }

    /** mod_assign_get_submissions (teacher view) */
    public function submissions(array $assignIds, string $status = '', int $since = 0, int $before = 0): array
    {
        return $this->c->call('mod_assign_get_submissions', [
            'assignmentids' => array_values($assignIds), 'status' => $status, 'since' => $since, 'before' => $before,
        ]);
    }

    /** mod_assign_get_submission_status — my status (or $userId's if allowed) */
    public function status(int $assignId, int $userId = 0, int $groupId = 0): array
    {
        return $this->c->call('mod_assign_get_submission_status', ['assignid' => $assignId, 'userid' => $userId, 'groupid' => $groupId]);
    }

    /** mod_assign_list_participants */
    public function participants(int $assignId, int $groupId = 0, string $filter = '', int $limit = 0): array
    {
        return $this->c->call('mod_assign_list_participants', [
            'assignid' => $assignId, 'groupid' => $groupId, 'filter' => $filter,
            'skip' => 0, 'limit' => $limit, 'onlyids' => false, 'tablesort' => false,
        ]);
    }

    /** mod_assign_save_submission with online text (saves as DRAFT; call submit() to hand in if the assignment needs it) */
    public function saveText(int $assignId, string $text, int $format = 1): array
    {
        return $this->c->call('mod_assign_save_submission', [
            'assignmentid' => $assignId,
            'plugindata' => ['onlinetext_editor' => ['text' => $text, 'format' => $format, 'itemid' => $this->c->files()->newDraftId()]],
        ]);
    }

    /** Upload local files and save them as the file submission (optionally with online text too). */
    public function saveFiles(int $assignId, array $paths, string $text = ''): array
    {
        $plugin = ['files_filemanager' => $this->c->files()->uploadToDraft($paths)];
        if ($text !== '') {
            $plugin['onlinetext_editor'] = ['text' => $text, 'format' => 1, 'itemid' => $this->c->files()->newDraftId()];
        }
        return $this->c->call('mod_assign_save_submission', ['assignmentid' => $assignId, 'plugindata' => $plugin]);
    }

    /** mod_assign_submit_for_grading */
    public function submit(int $assignId, bool $acceptStatement = true): array
    {
        return $this->c->call('mod_assign_submit_for_grading', ['assignmentid' => $assignId, 'acceptsubmissionstatement' => $acceptStatement]);
    }

    /** mod_assign_save_grade (teacher) with an optional comment feedback */
    public function grade(int $assignId, int $userId, float $grade, string $feedback = '', array $extra = []): array
    {
        return $this->c->call('mod_assign_save_grade', array_merge([
            'assignmentid' => $assignId, 'userid' => $userId, 'grade' => $grade,
            'attemptnumber' => -1, 'addattempt' => false, 'workflowstate' => '', 'applytoall' => true,
            'plugindata' => ['assignfeedbackcomments_editor' => ['text' => $feedback, 'format' => 1]],
        ], $extra));
    }

    /** mod_assign_save_user_extensions — $dates [userid => unix time] */
    public function extend(int $assignId, array $dates): array
    {
        return $this->c->call('mod_assign_save_user_extensions', [
            'assignmentid' => $assignId, 'userids' => array_keys($dates), 'dates' => array_values($dates),
        ]);
    }
}
