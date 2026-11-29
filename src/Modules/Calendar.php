<?php
namespace MoodleWS\Modules;

use MoodleWS\Params;

/** Calendar: core_calendar_* */
class Calendar extends Module
{
    /**
     * core_calendar_get_calendar_events
     * @param array $filter eventids[], courseids[], groupids[], categoryids[]
     * @param array $options userevents, siteevents, timestart, timeend, ignorehidden
     */
    public function events(array $filter = [], array $options = []): array
    {
        return $this->c->call('core_calendar_get_calendar_events', ['events' => $filter, 'options' => $options]);
    }

    /** core_calendar_get_calendar_upcoming_view */
    public function upcoming(int $courseId = 0, int $categoryId = 0): array
    {
        return $this->c->call('core_calendar_get_calendar_upcoming_view', ['courseid' => $courseId, 'categoryid' => $categoryId]);
    }

    /** core_calendar_get_calendar_monthly_view */
    public function month(int $year, int $month, int $courseId = 1, int $categoryId = 0, bool $includeNavigation = true, bool $mini = false, int $day = 1): array
    {
        return $this->c->call('core_calendar_get_calendar_monthly_view', [
            'year' => $year, 'month' => $month, 'courseid' => $courseId, 'categoryid' => $categoryId,
            'includenavigation' => $includeNavigation, 'mini' => $mini, 'day' => $day,
        ]);
    }

    /** core_calendar_get_action_events_by_timesort — "what is due" across all my courses */
    public function actionEvents(int $from = 0, ?int $to = null, int $limit = 20, int $afterEventId = 0): array
    {
        return $this->c->call('core_calendar_get_action_events_by_timesort', [
            'timesortfrom' => $from, 'timesortto' => $to, 'aftereventid' => $afterEventId, 'limitnum' => $limit,
        ]);
    }

    /** core_calendar_create_calendar_events — one event or a list (name, timestart, ... ) */
    public function create($events): array
    {
        return $this->c->call('core_calendar_create_calendar_events', ['events' => Params::asList($events)]);
    }

    /** core_calendar_delete_calendar_events */
    public function delete(array $eventIds, bool $repeat = false)
    {
        $rows = [];
        foreach ($eventIds as $id) {
            $rows[] = ['eventid' => $id, 'repeat' => $repeat];
        }
        return $this->c->call('core_calendar_delete_calendar_events', ['events' => $rows]);
    }
}
