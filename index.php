<?php
/**
 * ============================================================================
 *  MOODLE-PHP-CLIENT  —  PROJECT MAP  (read this first: humans AND AI agents)
 * ============================================================================
 *  Target : Moodle 5.2.x classic Web Services (REST server, JSON)   PHP >= 7.4
 *  Style  : no Composer, no dependencies, one class per file (PSR-4: MoodleWS\ -> src/)
 *
 *  WHAT                                  WHICH FILE HANDLES IT
 *  ------------------------------------  -----------------------------------------
 *  Class loading                         src/autoload.php
 *  Settings (url/token/timeouts/flags)   src/Config.php
 *  PUBLIC FACADE (start here)            src/Client.php   call(), magic calls, callPublic(),
 *                                                         siteInfo()/release()/functions()
 *  PHP array -> "a[0][b]=c" encoding     src/Params.php
 *  HTTP (cURL / streams, retries, SSL)   src/Transport.php   <- ONLY file that does HTTP
 *  Login, tokens, autologin, QR login    src/Auth.php
 *  Upload / download / draft areas       src/Files.php
 *  Many calls in one request             src/Batch.php
 *  "$m->core_course->get_courses()"      src/Component.php
 *  Function-name catalog (900+ names)    src/Catalog.php  +  catalog/core.php, modules.php,
 *                                                            plugins.php, generated.php
 *  Errors                                src/Exception/MoodleException.php   (Moodle said no)
 *                                        src/Exception/TransportException.php (HTTP failed)
 *  Friendly helpers (optional sugar)     src/Modules/Module.php (base) +
 *      users      core_user_*              Users.php
 *      courses    core_course_*            Courses.php
 *      enrolment  core_enrol_*, enrol_*    Enrol.php
 *      gradebook  gradereport_*, core_grades_*  Grades.php
 *      assignments mod_assign_*            Assign.php
 *      quizzes    mod_quiz_*               Quiz.php
 *      forums     mod_forum_*              Forum.php
 *      messaging  core_message_*           Messages.php
 *      calendar   core_calendar_*          Calendar.php
 *  Refresh catalog from a live site      tools/sync-catalog.php
 *  Runnable examples                     examples/basic.php
 *  Command line (this file, see below)   index.php
 *
 *  RULES FOR WHOEVER EDITS THIS NEXT
 *  1. Every Moodle function works through Client::call(); helpers are optional sugar.
 *     NEVER block an unknown function name (new Moodle versions / plugins must keep working).
 *  2. A new helper = one file in src/Modules/ + one accessor in Client.php + one line in this map.
 *  3. HTTP code stays in Transport.php. Parameter encoding stays in Params.php.
 *  4. Missing function names? Add them to catalog/*.php ('component' => 'suffix suffix').
 *  5. Keep PHP 7.4 compatible (no enums, no readonly, no match, no union types).
 *
 *  COMMAND LINE  (php index.php <command>)
 *    help | token <url> <user> <pass> [service] | site | functions [filter]
 *    call <function> [key=value ...]      e.g. call core_course_get_courses "options[ids][0]=2"
 *    public <function> [key=value ...]    no-login AJAX functions
 *    Environment: MOODLE_URL, MOODLE_TOKEN   (or --url=... --token=...)
 *
 *  WEB: opening this file in a browser only prints this map (it never calls Moodle).
 * ============================================================================
 */

require __DIR__ . '/src/autoload.php';

if (!function_exists('moodlews_map')) {
    function moodlews_map(): string
    {
        $src = (string)file_get_contents(__FILE__);
        return preg_match('#/\*\*(.*?)\*/#s', $src, $m) ? preg_replace('#^\s*\* ?#m', '', trim($m[1])) : '';
    }
}

if (PHP_SAPI !== 'cli') {
    if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
        header('Content-Type: text/plain; charset=utf-8');
        echo moodlews_map();
        exit;
    }
    return;
}
if (realpath($_SERVER['argv'][0] ?? '') !== __FILE__) {
    return; // included from another script: only the autoloader is needed
}

// ---- CLI --------------------------------------------------------------------------------------
$args = array_slice($argv, 1);
$flags = [];
foreach ($args as $i => $a) {
    if (preg_match('/^--(url|token)=(.*)$/', $a, $m)) {
        $flags[$m[1]] = $m[2];
        unset($args[$i]);
    }
}
$args = array_values($args);
$cmd = $args[0] ?? 'help';
$url = $flags['url'] ?? getenv('MOODLE_URL');
$token = $flags['token'] ?? getenv('MOODLE_TOKEN');

$kv = function (array $list): array {
    $p = [];
    foreach ($list as $item) {
        if (strpos($item, '=') !== false) {
            list($k, $v) = explode('=', $item, 2);
            $p[$k] = $v; // keys like users[0][username] are already in flat form
        }
    }
    return $p;
};
$show = function ($data) {
    echo json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), "\n";
};
$need = function () use ($url, $token) {
    if (!$url || !$token) {
        fwrite(STDERR, "Set MOODLE_URL and MOODLE_TOKEN (or --url= --token=).\n");
        exit(1);
    }
    return new MoodleWS\Client($url, $token);
};

try {
    switch ($cmd) {
        case 'token':
            if (count($args) < 4) {
                fwrite(STDERR, "Usage: php index.php token <url> <user> <pass> [service]\n");
                exit(1);
            }
            $cfg = new MoodleWS\Config(['baseUrl' => $args[1]]);
            $show(MoodleWS\Auth::requestToken($cfg, $args[2], $args[3], $args[4] ?? 'moodle_mobile_app'));
            break;
        case 'site':
            $info = $need()->siteInfo();
            unset($info['functions']);
            $show($info);
            break;
        case 'functions':
            $list = $url && $token ? $need()->functions() : MoodleWS\Catalog::all();
            foreach ($list as $f) {
                if (!isset($args[1]) || stripos($f, $args[1]) !== false) {
                    echo $f, "\n";
                }
            }
            break;
        case 'call':
            if (!isset($args[1])) {
                fwrite(STDERR, "Usage: php index.php call <function> [key=value ...]\n");
                exit(1);
            }
            $show($need()->call($args[1], $kv(array_slice($args, 2))));
            break;
        case 'public':
            $c = new MoodleWS\Client($url ?: '', '');
            $show($c->callPublic($args[1] ?? '', $kv(array_slice($args, 2))));
            break;
        default:
            echo moodlews_map(), "\n";
    }
} catch (MoodleWS\Exception\MoodleException $e) {
    fwrite(STDERR, "Moodle error [{$e->errorCode}]: {$e->getMessage()}\n");
    if ($e->hint() !== '') {
        fwrite(STDERR, "Hint: {$e->hint()}\n");
    }
    exit(2);
} catch (Exception $e) {
    fwrite(STDERR, get_class($e) . ': ' . $e->getMessage() . "\n");
    exit(3);
}
