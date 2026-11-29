<p align="center">
  <img src="assets/banner.svg" alt="moodle-php-client" width="900">
</p>

Modular, dependency-free PHP client for the **Moodle web service REST API**, built for **Moodle 5.2.x**.
Any function works (present or future), plus helpers for the common stuff.

- **Every function**: `call()` accepts any `wsfunction`, including plugin and custom ones. Nothing is blocked by a whitelist.
- **Natural PHP arrays**: `['users' => [['username' => 'a']]]` is flattened to Moodle's `users[0][username]=a` for you.
- **Auth**: username/password login, existing tokens, autologin URLs, QR login.
- **Files**: upload to draft/private areas, tokenised downloads, streaming to disk.
- **Batching**: many calls in one request via `tool_mobile_call_external_functions`.
- **Discovery**: `release()`, `atLeast('5.2')`, `functions()` straight from your site; a 900+ name catalog offline.
- **Safe retries**: only reads (or connections that never opened) are retried, never writes.
- PHP 7.4+, no Composer needed, cURL optional (needed for uploads).

## Quick start

```php
require 'src/autoload.php';
use MoodleWS\Client;

$m = new Client('https://moodle.example.com', 'YOUR_TOKEN');
// or: $m = Client::login('https://moodle.example.com', 'user', 'pass');

echo $m->release();                                   // 5.2.2
$m->call('core_course_get_courses', ['options' => ['ids' => [2, 3]]]);   // generic
$m->core_course_get_courses(['options' => ['ids' => [2]]]);               // magic method
$m->core_course->get_courses();                                           // component proxy
$m->courses()->byIds([2, 3]);                                             // helper
```

CLI: `MOODLE_URL=... MOODLE_TOKEN=... php index.php call core_webservice_get_site_info`

## Where is what

`index.php` carries the same map at the top, so the next developer (or AI) never has to guess.

| Part | File |
|---|---|
| Facade: `call`, magic calls, no-login calls, discovery | `src/Client.php` |
| Settings | `src/Config.php` |
| Array to `a[0][b]` encoding | `src/Params.php` |
| HTTP (the only file that does it) | `src/Transport.php` |
| Login, tokens, autologin, QR | `src/Auth.php` |
| Upload / download / drafts | `src/Files.php` |
| Batching | `src/Batch.php` |
| `$m->component->function()` | `src/Component.php` |
| Function-name catalog | `src/Catalog.php`, `catalog/*.php` |
| Errors | `src/Exception/*` |
| Helpers: users, courses, enrol, grades, assign, quiz, forum, messages, calendar | `src/Modules/*` |
| Refresh the catalog from your site | `tools/sync-catalog.php` |

## Recipes

```php
// Files: upload, attach to an assignment, submit
$m->assign()->saveFiles($assignId, ['/tmp/report.pdf']);
$m->assign()->submit($assignId);

// Download a file URL found in core_course_get_contents
$m->files()->download($fileurl, '/tmp/lecture.pdf');

// Many calls, one request
[$site, $courses] = $m->batch()
    ->add('core_webservice_get_site_info')
    ->add('core_enrol_get_users_courses', ['userid' => $m->userId()])
    ->run();

// Functions that need no login (public config, strings, sign-up)
$m->publicConfig();
$m->callPublic('core_get_string', ['stringid' => 'cancel', 'component' => 'core']);

// Errors
try { $m->call('core_user_get_users_by_field', ['field' => 'id', 'values' => [2]]); }
catch (MoodleWS\Exception\MoodleException $e) { echo $e->errorCode, ': ', $e->hint(); }
```

## Moodle side checklist

1. Site administration > Advanced features: enable web services.
2. Server > Web services > Manage protocols: enable REST.
3. Use the built-in `moodle_mobile_app` service, or create a custom service containing the functions you need.
4. Give the user the `webservice/rest:use` capability and create a token.

Not every function is in every service: `$m->functions()` lists what your token may call, and
`php tools/sync-catalog.php <url> <token>` saves that list into `catalog/generated.php`.

## Notes

- The catalog is a snapshot of the 5.2 function list; functions it does not know still work.
  Deprecated functions (for example `core_course_edit_module`) are removed in Moodle 6.0.
- Moodle 5.3 adds a separate new REST API with its own tokens; this library targets the classic web services of 5.2.x.
- Test against a staging site before using write functions (delete, enrol, grade) on production.

MIT licensed.
