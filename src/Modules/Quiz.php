<?php
namespace MoodleWS\Modules;

use MoodleWS\Params;

/** Quizzes: mod_quiz_* */
class Quiz extends Module
{
    /** mod_quiz_get_quizzes_by_courses */
    public function byCourses(array $courseIds = []): array
    {
        return $this->c->call('mod_quiz_get_quizzes_by_courses', ['courseids' => array_values($courseIds)]);
    }

    /** mod_quiz_get_user_attempts — $status: finished | unfinished | all */
    public function attempts(int $quizId, int $userId = 0, string $status = 'all', bool $includePreviews = false): array
    {
        return $this->c->call('mod_quiz_get_user_attempts', [
            'quizid' => $quizId, 'userid' => $userId, 'status' => $status, 'includepreviews' => $includePreviews,
        ]);
    }

    /** mod_quiz_start_attempt */
    public function start(int $quizId, array $preflight = [], bool $forceNew = false): array
    {
        return $this->c->call('mod_quiz_start_attempt', [
            'quizid' => $quizId, 'preflightdata' => Params::pairs($preflight), 'forcenew' => $forceNew,
        ]);
    }

    /** mod_quiz_get_attempt_data — one page of an attempt in progress (page -1 = all? no: pass the page index) */
    public function attempt(int $attemptId, int $page = 0, array $preflight = []): array
    {
        return $this->c->call('mod_quiz_get_attempt_data', [
            'attemptid' => $attemptId, 'page' => $page, 'preflightdata' => Params::pairs($preflight),
        ]);
    }

    /**
     * mod_quiz_process_attempt — send answers (and optionally finish).
     * @param array $answers form field name => value, exactly as found in the question HTML,
     *                       e.g. ['q123:1_answer' => '2', 'q123:1_:sequencecheck' => '1']
     */
    public function save(int $attemptId, array $answers, bool $finish = false): array
    {
        return $this->c->call('mod_quiz_process_attempt', [
            'attemptid' => $attemptId, 'data' => Params::pairs($answers), 'finishattempt' => $finish, 'timeup' => false,
        ]);
    }

    /** mod_quiz_save_attempt — autosave without finishing */
    public function autosave(int $attemptId, array $answers): array
    {
        return $this->c->call('mod_quiz_save_attempt', ['attemptid' => $attemptId, 'data' => Params::pairs($answers)]);
    }

    /** mod_quiz_get_attempt_summary */
    public function summary(int $attemptId): array
    {
        return $this->c->call('mod_quiz_get_attempt_summary', ['attemptid' => $attemptId]);
    }

    /** mod_quiz_get_attempt_review — $page -1 = whole attempt */
    public function review(int $attemptId, int $page = -1): array
    {
        return $this->c->call('mod_quiz_get_attempt_review', ['attemptid' => $attemptId, 'page' => $page]);
    }

    /** mod_quiz_get_user_best_grade */
    public function bestGrade(int $quizId, int $userId = 0): array
    {
        return $this->c->call('mod_quiz_get_user_best_grade', ['quizid' => $quizId, 'userid' => $userId]);
    }

    /** mod_quiz_get_quiz_access_information */
    public function access(int $quizId): array
    {
        return $this->c->call('mod_quiz_get_quiz_access_information', ['quizid' => $quizId]);
    }
}
