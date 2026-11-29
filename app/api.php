<?php
/**
 * JSON endpoint for the web app:  api.php?a=<action>[&...]   -> {"ok":true,"data":...} | {"ok":false,"error":..,"code":..}
 * Only the actions below exist (no generic proxy), POSTs need the X-CSRF header.
 */
require __DIR__ . '/bootstrap.php';

use MoodleWS\Exception\MoodleException;
use MoodleWS\Exception\TransportException;

function reply($data, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PARTIAL_OUTPUT_ON_ERROR);
    exit;
}
function ok($data): void { reply(['ok' => true, 'data' => $data]); }
function fail(string $msg, string $code = 'error', int $status = 400, string $hint = ''): void
{
    reply(['ok' => false, 'error' => $msg, 'code' => $code, 'hint' => $hint], $status);
}
function same_host(string $url): bool
{
    $h = parse_url($url, PHP_URL_HOST);
    return $h && strcasecmp($h, (string)parse_url($_SESSION['url'] ?? '', PHP_URL_HOST)) === 0;
}

$c = app_client();
if (!$c) {
    fail('Not signed in', 'invalidtoken', 401);
}
$a = (string)($_GET['a'] ?? '');
$post = $_SERVER['REQUEST_METHOD'] === 'POST';
if ($post && !hash_equals(app_csrf(), (string)($_SERVER['HTTP_X_CSRF'] ?? ''))) {
    fail('Bad CSRF token', 'csrf', 403);
}
$uid = (int)$_SESSION['me']['id'];
$int = function (string $k, int $d = 0) { return (int)($_REQUEST[$k] ?? $d); };

try {
    switch ($a) {
        case 'me':
            ok($_SESSION['me'] + ['site' => $_SESSION['url']]);

        case 'courses':
            $r = $c->call('core_course_get_enrolled_courses_by_timeline_classification', ['classification' => 'all', 'limit' => 0]);
            ok($r['courses'] ?? []);

        case 'course':
            ok($c->courses()->contents($int('id'), ['excludecontents' => false]));

        case 'assignments':
            $ids = array_column((array)($c->call('core_enrol_get_users_courses', ['userid' => $uid])), 'id');
            if (!$ids) {
                ok([]);
            }
            $out = [];
            foreach (($c->assign()->byCourses($ids)['courses'] ?? []) as $course) {
                foreach ($course['assignments'] as $as) {
                    $cfg = [];
                    foreach (($as['configs'] ?? []) as $x) {
                        $cfg[$x['plugin'] . '_' . $x['name']] = $x['value'];
                    }
                    $out[] = [
                        'id' => $as['id'], 'cmid' => $as['cmid'], 'name' => $as['name'], 'intro' => $as['intro'] ?? '',
                        'duedate' => $as['duedate'], 'cutoff' => $as['cutoffdate'] ?? 0, 'from' => $as['allowsubmissionsfromdate'] ?? 0,
                        'course' => ['id' => $course['id'], 'name' => $course['fullname']],
                        'files' => $as['introattachments'] ?? [],
                        'canText' => ($cfg['onlinetext_enabled'] ?? '0') === '1',
                        'canFile' => ($cfg['file_enabled'] ?? '0') === '1',
                        'maxFiles' => (int)($cfg['file_maxfilesubmissions'] ?? 0),
                    ];
                }
            }
            usort($out, function ($x, $y) { return ($x['duedate'] ?: PHP_INT_MAX) <=> ($y['duedate'] ?: PHP_INT_MAX); });
            ok($out);

        case 'assign_status':
            ok($c->assign()->status($int('id')));

        case 'assign_submit':
            $id = $int('id');
            $plugin = [];
            $itemId = 0;
            $files = $_FILES['files'] ?? null;
            if ($files && is_array($files['name'])) {
                foreach ($files['name'] as $i => $name) {
                    if ($files['error'][$i] === UPLOAD_ERR_NO_FILE) {
                        continue;
                    }
                    if ($files['error'][$i] !== UPLOAD_ERR_OK) {
                        fail('Upload failed for ' . $name . ' (PHP error ' . $files['error'][$i] . ')');
                    }
                    $up = $c->files()->upload($files['tmp_name'][$i], $name, ['itemid' => $itemId, 'mime' => $files['type'][$i] ?: 'application/octet-stream']);
                    $itemId = (int)($up[0]['itemid'] ?? $itemId);
                }
                if ($itemId) {
                    $plugin['files_filemanager'] = $itemId;
                }
            }
            $text = trim((string)($_POST['text'] ?? ''));
            if ($text !== '') {
                $plugin['onlinetext_editor'] = ['text' => nl2br(htmlspecialchars($text, ENT_QUOTES, 'UTF-8')), 'format' => 1, 'itemid' => $c->files()->newDraftId()];
            }
            if (!$plugin) {
                fail('Nothing to submit');
            }
            $warn = $c->call('mod_assign_save_submission', ['assignmentid' => $id, 'plugindata' => $plugin]);
            if (is_array($warn) && $warn) {
                fail((string)($warn[0]['message'] ?? 'Could not save the submission'), 'warning');
            }
            if (!empty($_POST['final'])) {
                $warn = $c->assign()->submit($id);
                if (is_array($warn) && $warn) {
                    fail((string)($warn[0]['message'] ?? 'Could not submit for grading'), 'warning');
                }
            }
            ok(true);

        case 'grades':
            $g = $c->grades()->overview($uid);
            ok($g['grades'] ?? []);

        case 'grade_items':
            $g = $c->grades()->items($int('id'), $uid);
            ok($g['usergrades'][0] ?? null);

        case 'convs':
            $r = $c->messages()->conversations(50, 0, null, null, $uid);
            ok($r['conversations'] ?? []);

        case 'conv':
            $r = $c->messages()->messages($int('id'), 60, 0, true, $uid);
            ok(['members' => $r['members'] ?? [], 'messages' => array_reverse($r['messages'] ?? [])]);

        case 'send':
            $text = trim((string)($_POST['text'] ?? ''));
            if ($text === '') {
                fail('Empty message');
            }
            ok($c->messages()->sendToConversation($int('id'), $text, 2));

        case 'notifs':
            ok($c->messages()->notifications(40, 0, true, $uid)['notifications'] ?? []);

        case 'notifs_read':
            $c->messages()->markAllNotificationsRead($uid);
            ok(true);

        case 'events':
            ok($c->calendar()->actionEvents(time() - 7 * 86400, null, 50)['events'] ?? []);

        case 'autologin':
            $to = (string)($_GET['to'] ?? '');
            $to = $to !== '' && same_host($to) ? $to : $_SESSION['url'] . '/';
            try {
                ok(['url' => $c->auth()->autologinUrl($to)]);
            } catch (Throwable $e) {
                ok(['url' => $to, 'plain' => true]); // needs HTTPS + private token; falls back to a normal link
            }

        case 'file':
            $u = (string)($_GET['u'] ?? '');
            if (!same_host($u)) {
                http_response_code(403);
                exit('Blocked');
            }
            $tmp = tempnam(sys_get_temp_dir(), 'mwsf');
            try {
                $c->files()->download($u, $tmp);
            } catch (Throwable $e) {
                @unlink($tmp);
                http_response_code(502);
                exit('Download failed');
            }
            $mime = (new finfo(FILEINFO_MIME_TYPE))->file($tmp) ?: 'application/octet-stream';
            $inline = (strpos($mime, 'image/') === 0 && $mime !== 'image/svg+xml') || $mime === 'application/pdf';
            $name = preg_replace('/[^\w.\- ]+/u', '_', (string)($_GET['n'] ?? basename(parse_url($u, PHP_URL_PATH))));
            header('Content-Type: ' . $mime);
            header('Content-Length: ' . filesize($tmp));
            header('X-Content-Type-Options: nosniff');
            header('Cache-Control: private, max-age=3600');
            header('Content-Disposition: ' . ($inline && empty($_GET['dl']) ? 'inline' : 'attachment') . '; filename="' . $name . '"');
            readfile($tmp);
            @unlink($tmp);
            exit;

        default:
            fail('Unknown action', 'unknown', 404);
    }
} catch (MoodleException $e) {
    fail($e->getMessage(), $e->errorCode ?: 'moodle', $e->isInvalidToken() ? 401 : 400, $e->hint());
} catch (TransportException $e) {
    fail('Cannot reach Moodle: ' . $e->getMessage(), 'transport', 502);
} catch (Throwable $e) {
    fail($e->getMessage(), 'error', 500);
}
