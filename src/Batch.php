<?php
namespace MoodleWS;

use MoodleWS\Exception\MoodleException;

/**
 * Many calls, one HTTP request, via tool_mobile_call_external_functions (Moodle 3.7+, needs the
 * moodle_mobile_app service or a service containing that function).
 *
 *   $r = $moodle->batch()
 *       ->add('core_webservice_get_site_info')
 *       ->add('core_course_get_courses', ['options' => ['ids' => [2]]])
 *       ->run();            // [0 => siteinfo array, 1 => courses array]  (failed items are MoodleException objects)
 */
class Batch
{
    private $client;
    private $requests = [];

    public function __construct(Client $client)
    {
        $this->client = $client;
    }

    /** @param array $settings optional per-call: settingraw, settingfilter, settingfileurl, settinglang */
    public function add(string $function, array $args = [], array $settings = []): self
    {
        $this->requests[] = array_merge([
            'function' => $function,
            'arguments' => json_encode((object)$args),
        ], $settings);
        return $this;
    }

    /** @return array results in the order added; a failed call yields a MoodleException instance (not thrown). */
    public function run(): array
    {
        if (!$this->requests) {
            return [];
        }
        $reply = $this->client->call('tool_mobile_call_external_functions', ['requests' => $this->requests]);
        $out = [];
        foreach (($reply['responses'] ?? []) as $i => $r) {
            $fn = $this->requests[$i]['function'] ?? '';
            if (!empty($r['error'])) {
                $ex = json_decode((string)($r['exception'] ?? ''), true);
                $out[$i] = MoodleException::fromResponse(is_array($ex) ? $ex : ['message' => 'Batch call failed'], $fn);
            } else {
                $out[$i] = json_decode((string)($r['data'] ?? 'null'), true);
            }
        }
        $this->requests = [];
        return $out;
    }
}
