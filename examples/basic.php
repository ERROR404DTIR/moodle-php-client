<?php
/**
 * Run:  MOODLE_URL=https://moodle.example.com MOODLE_TOKEN=xxxx php examples/basic.php
 */
require __DIR__ . '/../src/autoload.php';

use MoodleWS\Client;
use MoodleWS\Exception\MoodleException;

$m = new Client(getenv('MOODLE_URL'), getenv('MOODLE_TOKEN'));
// or: $m = Client::login('https://moodle.example.com', 'user', 'pass');

try {
    // who/what am I talking to?
    echo "Moodle ", $m->release(), " as user #", $m->userId(), "\n";

    // 1) generic call — works for EVERY function, present or future
    $courses = $m->call('core_enrol_get_users_courses', ['userid' => $m->userId()]);

    // 2) component proxy
    $info = $m->core_webservice->get_site_info();

    // 3) friendly helper
    foreach ($m->courses()->ofUser() as $c) {
        echo "- {$c['id']}: {$c['fullname']}\n";
    }

    // 4) several calls, one HTTP request
    [$site, $mine] = $m->batch()
        ->add('core_webservice_get_site_info')
        ->add('core_enrol_get_users_courses', ['userid' => $m->userId()])
        ->run();

    // 5) upload a file and attach it to an assignment submission
    // $m->assign()->saveFiles($assignId, ['/path/report.pdf']);
    // $m->assign()->submit($assignId);

    // 6) download a file from course contents
    // $m->files()->download($fileurl, '/tmp/lecture.pdf');
} catch (MoodleException $e) {
    echo "Moodle said: [{$e->errorCode}] {$e->getMessage()}\n", $e->hint(), "\n";
}
