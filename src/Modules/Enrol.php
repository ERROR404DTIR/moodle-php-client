<?php
namespace MoodleWS\Modules;

use MoodleWS\Params;

/** Enrolment and roles: core_enrol_*, enrol_manual_*, enrol_self_*, core_role_* */
class Enrol extends Module
{
    /** enrol_manual_enrol_users — roleid 5 is the default "student" role on most sites */
    public function enrol(int $userId, int $courseId, int $roleId = 5, array $extra = []): array
    {
        return $this->c->call('enrol_manual_enrol_users', [
            'enrolments' => [array_merge(['roleid' => $roleId, 'userid' => $userId, 'courseid' => $courseId], $extra)],
        ]);
    }

    /** enrol_manual_enrol_users with many rows: [['roleid'=>5,'userid'=>7,'courseid'=>2,'timeend'=>...], ...] */
    public function enrolMany(array $enrolments): array
    {
        return $this->c->call('enrol_manual_enrol_users', ['enrolments' => $enrolments]);
    }

    /** enrol_manual_unenrol_users */
    public function unenrol(int $userId, int $courseId, int $roleId = 0): array
    {
        $row = ['userid' => $userId, 'courseid' => $courseId];
        if ($roleId) {
            $row['roleid'] = $roleId;
        }
        return $this->c->call('enrol_manual_unenrol_users', ['enrolments' => [$row]]);
    }

    /** core_enrol_get_enrolled_users — $options e.g. ['onlyactive' => 1, 'groupid' => 3, 'limitnumber' => 50] */
    public function users(int $courseId, array $options = []): array
    {
        return $this->c->call('core_enrol_get_enrolled_users', ['courseid' => $courseId, 'options' => Params::pairs($options)]);
    }

    /** core_enrol_get_course_enrolment_methods */
    public function methods(int $courseId): array
    {
        return $this->c->call('core_enrol_get_course_enrolment_methods', ['courseid' => $courseId]);
    }

    /** enrol_self_enrol_user — enrol the CURRENT user (password only if the instance has one) */
    public function selfEnrol(int $courseId, string $password = '', int $instanceId = 0): array
    {
        return $this->c->call('enrol_self_enrol_user', ['courseid' => $courseId, 'password' => $password, 'instanceid' => $instanceId]);
    }

    /** core_role_assign_roles (system/category/course context by contextid) */
    public function assignRole(int $roleId, int $userId, int $contextId)
    {
        return $this->c->call('core_role_assign_roles', ['assignments' => [['roleid' => $roleId, 'userid' => $userId, 'contextid' => $contextId]]]);
    }

    /** core_role_unassign_roles */
    public function unassignRole(int $roleId, int $userId, int $contextId)
    {
        return $this->c->call('core_role_unassign_roles', ['unassignments' => [['roleid' => $roleId, 'userid' => $userId, 'contextid' => $contextId]]]);
    }
}
