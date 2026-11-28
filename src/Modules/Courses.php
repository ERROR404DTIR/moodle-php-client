<?php
namespace MoodleWS\Modules;

use MoodleWS\Params;

/** Courses, categories, contents, completion: core_course_*, core_enrol_get_users_courses, core_completion_* */
class Courses extends Module
{
    /** core_course_get_courses (no options = all courses the user can see) */
    public function all(): array
    {
        return $this->c->call('core_course_get_courses');
    }

    /** core_course_get_courses with options[ids] */
    public function byIds(array $ids): array
    {
        return $this->c->call('core_course_get_courses', ['options' => ['ids' => array_values($ids)]]);
    }

    /** core_course_get_courses_by_field — $field: id | ids | shortname | idnumber | category | sectionid ; returns ['courses' => [...]] */
    public function byField(string $field, $value): array
    {
        return $this->c->call('core_course_get_courses_by_field', ['field' => $field, 'value' => $value]);
    }

    /** core_course_search_courses */
    public function search(string $query, int $page = 0, int $perPage = 20): array
    {
        return $this->c->call('core_course_search_courses', [
            'criterianame' => 'search', 'criteriavalue' => $query, 'page' => $page, 'perpage' => $perPage,
        ]);
    }

    /**
     * core_course_get_contents — sections, modules, file URLs.
     * @param array $options e.g. ['excludecontents' => true, 'sectionnumber' => 2, 'modname' => 'assign']
     */
    public function contents(int $courseId, array $options = []): array
    {
        return $this->c->call('core_course_get_contents', ['courseid' => $courseId, 'options' => Params::pairs($options)]);
    }

    /** core_course_get_categories — $criteria e.g. ['parent' => 0] or ['id' => 3] */
    public function categories(array $criteria = [], bool $withSubs = true): array
    {
        return $this->c->call('core_course_get_categories', [
            'criteria' => Params::pairs($criteria, 'key', 'value'), 'addsubcategories' => $withSubs,
        ]);
    }

    /** core_course_create_courses — one course array or a list (fullname, shortname, categoryid required) */
    public function create($courses): array
    {
        return $this->c->call('core_course_create_courses', ['courses' => Params::asList($courses)]);
    }

    /** core_course_update_courses — each needs 'id' */
    public function update($courses): array
    {
        return $this->c->call('core_course_update_courses', ['courses' => Params::asList($courses)]);
    }

    /** core_course_delete_courses */
    public function delete(array $ids): array
    {
        return $this->c->call('core_course_delete_courses', ['courseids' => array_values($ids)]);
    }

    /** core_course_duplicate_course */
    public function duplicate(int $courseId, string $fullname, string $shortname, int $categoryId, bool $visible = true, array $options = []): array
    {
        return $this->c->call('core_course_duplicate_course', [
            'courseid' => $courseId, 'fullname' => $fullname, 'shortname' => $shortname,
            'categoryid' => $categoryId, 'visible' => $visible, 'options' => Params::pairs($options),
        ]);
    }

    /** core_enrol_get_users_courses — courses a user is enrolled in (0 = me) */
    public function ofUser(int $userId = 0, bool $returnUserCount = false): array
    {
        return $this->c->call('core_enrol_get_users_courses', [
            'userid' => $userId ?: $this->c->userId(), 'returnusercount' => $returnUserCount,
        ]);
    }

    /** core_course_get_recent_courses */
    public function recent(int $limit = 0, int $offset = 0, int $userId = 0): array
    {
        return $this->c->call('core_course_get_recent_courses', ['userid' => $userId, 'limit' => $limit, 'offset' => $offset]);
    }

    /** core_course_get_enrolled_courses_by_timeline_classification — all | inprogress | future | past | favourites | hidden */
    public function timeline(string $classification = 'inprogress', int $limit = 0, int $offset = 0, string $sort = ''): array
    {
        return $this->c->call('core_course_get_enrolled_courses_by_timeline_classification', [
            'classification' => $classification, 'limit' => $limit, 'offset' => $offset, 'sort' => $sort,
        ]);
    }

    /** core_course_get_course_module */
    public function module(int $cmId): array
    {
        return $this->c->call('core_course_get_course_module', ['cmid' => $cmId]);
    }

    /** core_course_get_course_module_by_instance — e.g. ('assign', 12) */
    public function moduleByInstance(string $modName, int $instanceId): array
    {
        return $this->c->call('core_course_get_course_module_by_instance', ['module' => $modName, 'instance' => $instanceId]);
    }

    /** core_completion_get_activities_completion_status */
    public function completion(int $courseId, int $userId = 0): array
    {
        return $this->c->call('core_completion_get_activities_completion_status', [
            'courseid' => $courseId, 'userid' => $userId ?: $this->c->userId(),
        ]);
    }

    /** core_completion_update_activity_completion_status_manually */
    public function markActivity(int $cmId, bool $completed = true): array
    {
        return $this->c->call('core_completion_update_activity_completion_status_manually', ['cmid' => $cmId, 'completed' => $completed]);
    }

    /** core_course_view_course (logs a "course viewed" event) */
    public function view(int $courseId, int $section = 0): array
    {
        return $this->c->call('core_course_view_course', ['courseid' => $courseId, 'sectionnumber' => $section]);
    }
}
