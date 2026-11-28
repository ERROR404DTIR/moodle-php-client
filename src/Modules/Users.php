<?php
namespace MoodleWS\Modules;

use MoodleWS\Params;

/** Users: core_user_* */
class Users extends Module
{
    /** core_user_get_users_by_id (admin-ish: needs moodle/user:viewalldetails) */
    public function byId(array $ids): array
    {
        return $this->c->call('core_user_get_users_by_id', ['userids' => array_values($ids)]);
    }

    /** core_user_get_users_by_field — $field: id | idnumber | username | email */
    public function byField(string $field, array $values): array
    {
        return $this->c->call('core_user_get_users_by_field', ['field' => $field, 'values' => array_values($values)]);
    }

    /** core_user_get_users — $criteria ['email' => '%@school.org', 'lastname' => 'Smith'] ; returns ['users' => [...]] */
    public function search(array $criteria): array
    {
        return $this->c->call('core_user_get_users', ['criteria' => Params::pairs($criteria, 'key', 'value')]);
    }

    /** The user the token belongs to (core_user_get_users_by_field id=<me>). */
    public function me(): ?array
    {
        $r = $this->byField('id', [$this->c->userId()]);
        return $r[0] ?? null;
    }

    /** core_user_create_users — one user array or a list of them */
    public function create($users): array
    {
        return $this->c->call('core_user_create_users', ['users' => Params::asList($users)]);
    }

    /** core_user_update_users — each needs 'id' */
    public function update($users)
    {
        return $this->c->call('core_user_update_users', ['users' => Params::asList($users)]);
    }

    /** core_user_delete_users */
    public function delete(array $ids)
    {
        return $this->c->call('core_user_delete_users', ['userids' => array_values($ids)]);
    }

    /** core_user_get_user_preferences */
    public function preferences(string $name = '', int $userId = 0): array
    {
        return $this->c->call('core_user_get_user_preferences', ['name' => $name, 'userid' => $userId]);
    }

    /** core_user_set_user_preferences — $prefs ['htmleditor' => 'atto'] */
    public function setPreferences(array $prefs, int $userId = 0): array
    {
        $list = [];
        foreach ($prefs as $name => $value) {
            $list[] = ['name' => $name, 'value' => $value, 'userid' => $userId ?: $this->c->userId()];
        }
        return $this->c->call('core_user_set_user_preferences', ['preferences' => $list]);
    }

    /** core_user_view_user_profile (logs a "profile viewed" event) */
    public function viewProfile(int $userId, int $courseId = 0)
    {
        return $this->c->call('core_user_view_user_profile', ['userid' => $userId, 'courseid' => $courseId]);
    }
}
