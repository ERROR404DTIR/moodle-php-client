<?php
namespace MoodleWS\Modules;

/** Gradebook: gradereport_user_*, gradereport_overview_*, core_grades_* */
class Grades extends Module
{
    /** gradereport_user_get_grade_items — all grade items of a user in a course (0 = me / all users if allowed) */
    public function items(int $courseId, int $userId = 0, int $groupId = 0): array
    {
        return $this->c->call('gradereport_user_get_grade_items', ['courseid' => $courseId, 'userid' => $userId, 'groupid' => $groupId]);
    }

    /** gradereport_user_get_grades_table */
    public function table(int $courseId, int $userId = 0, int $groupId = 0): array
    {
        return $this->c->call('gradereport_user_get_grades_table', ['courseid' => $courseId, 'userid' => $userId, 'groupid' => $groupId]);
    }

    /** gradereport_overview_get_course_grades — final grade of every course of a user (0 = me) */
    public function overview(int $userId = 0): array
    {
        return $this->c->call('gradereport_overview_get_course_grades', ['userid' => $userId]);
    }

    /** core_grades_get_gradeitems */
    public function gradeItems(int $courseId): array
    {
        return $this->c->call('core_grades_get_gradeitems', ['courseid' => $courseId]);
    }

    /** core_grades_get_grade_tree */
    public function tree(int $courseId): array
    {
        return $this->c->call('core_grades_get_grade_tree', ['courseid' => $courseId]);
    }

    /**
     * core_grades_update_grades — push grades for an item.
     * @param array $grades [['studentid' => 5, 'grade' => 80, 'str_feedback' => 'Good']]
     */
    public function update(string $source, int $courseId, string $component, int $activityId, int $itemNumber, array $grades, array $itemDetails = []): array
    {
        return $this->c->call('core_grades_update_grades', [
            'source' => $source, 'courseid' => $courseId, 'component' => $component,
            'activityid' => $activityId, 'itemnumber' => $itemNumber,
            'grades' => $grades, 'itemdetails' => $itemDetails,
        ]);
    }
}
