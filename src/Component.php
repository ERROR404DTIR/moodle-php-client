<?php
namespace MoodleWS;

/**
 * Dynamic proxy for one Moodle component, so ANY function is one line:
 *
 *   $moodle->core_course->get_courses(['options' => ['ids' => [2, 3]]]);   // core_course_get_courses
 *   $moodle->mod_assign->save_grade([...]);                                 // mod_assign_save_grade
 *   $moodle->tool_mobile->get_config();                                     // tool_mobile_get_config
 *
 * Works for functions that do not exist in the catalog yet (new Moodle versions, 3rd-party plugins).
 */
class Component
{
    private $client;
    private $name;

    public function __construct(Client $client, string $name)
    {
        $this->client = $client;
        $this->name = $name;
    }

    public function __call($method, $args)
    {
        return $this->client->call($this->name . '_' . $method, $args[0] ?? []);
    }

    public function name(): string
    {
        return $this->name;
    }

    /** @return string[] catalog function names of this component */
    public function functions(): array
    {
        return Catalog::forComponent($this->name);
    }
}
