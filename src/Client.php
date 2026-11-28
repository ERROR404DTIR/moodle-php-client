<?php
namespace MoodleWS;

use MoodleWS\Exception\MoodleException;
use MoodleWS\Exception\TransportException;
use MoodleWS\Modules;

/**
 * THE entry point. Four ways to call Moodle, pick what reads best:
 *
 *   $m = new Client('https://moodle.example.com', $token);          // or Client::login($url, $user, $pass)
 *
 *   1) $m->call('core_course_get_courses', ['options' => ['ids' => [2]]]);   // generic, always works
 *   2) $m->core_course_get_courses(['options' => ['ids' => [2]]]);           // magic method, same thing
 *   3) $m->core_course->get_courses(['options' => ['ids' => [2]]]);          // component proxy (Component.php)
 *   4) $m->courses()->byIds([2]);                                            // friendly helpers (src/Modules/*)
 *
 * Plus: batch() (many calls, one request), files() (upload/download), auth() (autologin...),
 * callPublic() (no-login AJAX functions), siteInfo()/release()/atLeast()/functions()/has() (discovery).
 */
class Client
{
    /** @var Config */
    public $cfg;
    /** @var array Warnings returned by the most recent call() */
    public $lastWarnings = [];

    private $http;
    private $info;
    private $parts = [];

    /**
     * @param Config|string $config a Config object, or the site URL
     * @param string        $token  wstoken (when $config is a URL)
     * @param array         $options extra Config options (when $config is a URL)
     */
    public function __construct($config, string $token = '', array $options = [])
    {
        if ($config instanceof Config) {
            $this->cfg = $config;
        } else {
            $options['baseUrl'] = (string)$config;
            if ($token !== '') {
                $options['token'] = $token;
            }
            $this->cfg = new Config($options);
        }
        $this->http = new Transport($this->cfg);
    }

    /** Log in with username/password and get a ready client (token + private token are kept inside). */
    public static function login(string $baseUrl, string $username, string $password, string $service = 'moodle_mobile_app', array $options = []): self
    {
        $options['baseUrl'] = $baseUrl;
        $options['service'] = $service;
        $cfg = new Config($options);
        $t = Auth::requestToken($cfg, $username, $password, $service);
        $cfg->token = (string)$t['token'];
        $cfg->privateToken = (string)($t['privatetoken'] ?? '');
        return new self($cfg);
    }

    // ---- the core call -----------------------------------------------------------------------

    public function endpoint(): string
    {
        return $this->cfg->baseUrl . '/webservice/rest/server.php';
    }

    public function http(): Transport
    {
        return $this->http;
    }

    /**
     * Call any web service function. $params is the natural nested PHP shape; it is flattened for you.
     * @param array $opt token (override), timeout
     * @return mixed decoded JSON (array, scalar or null)
     * @throws MoodleException   Moodle answered with an error
     * @throws TransportException the HTTP layer failed
     */
    public function call(string $function, array $params = [], array $opt = [])
    {
        if ($this->cfg->strict && !Catalog::knows($function)) {
            throw new MoodleException("Unknown function '$function' (strict mode is on)", 'unknownfunction', $function);
        }
        $fields = Params::flatten($params);
        $fields['wstoken'] = $opt['token'] ?? $this->cfg->token;
        $fields['wsfunction'] = $function;
        $fields['moodlewsrestformat'] = 'json';
        if ($this->cfg->raw) {
            $fields['moodlewssettingraw'] = '1';
        }
        if ($this->cfg->filter) {
            $fields['moodlewssettingfilter'] = '1';
        }
        if (!$this->cfg->fileUrl) {
            $fields['moodlewssettingfileurl'] = '0';
        }
        if ($this->cfg->lang !== '') {
            $fields['moodlewssettinglang'] = $this->cfg->lang;
        }
        if ($this->cfg->onRequest) {
            call_user_func($this->cfg->onRequest, $function, $params);
        }
        $res = $this->http->send('POST', $this->endpoint(), $fields, [
            'idempotent' => Catalog::isReadOnly($function),
            'timeout' => $opt['timeout'] ?? $this->cfg->timeout,
        ]);
        $data = $this->decode($res, $function);
        $this->lastWarnings = (is_array($data) && isset($data['warnings']) && is_array($data['warnings'])) ? $data['warnings'] : [];
        return $data;
    }

    /** Magic form of call(): $m->core_course_get_courses([...]) */
    public function __call($name, $args)
    {
        if (!preg_match('/^[a-z][a-z0-9]*(_[a-z0-9]+)+$/', $name)) {
            throw new \BadMethodCallException("Unknown method $name()");
        }
        return $this->call($name, $args[0] ?? []);
    }

    /** Component proxy: $m->core_course->get_courses([...]) */
    public function __get($name)
    {
        if (!preg_match('/^[a-z][a-z0-9]*(_[a-z0-9]+)*$/', $name)) {
            throw new \InvalidArgumentException("Unknown property $name");
        }
        return $this->parts['c:' . $name] ?? ($this->parts['c:' . $name] = new Component($this, $name));
    }

    /**
     * Functions that need NO login (core_get_string, tool_mobile_get_public_config, auth_email_signup_user...)
     * go through /lib/ajax/service-nologin.php instead of server.php.
     */
    public function callPublic(string $function, array $args = [])
    {
        $url = $this->cfg->baseUrl . '/lib/ajax/service-nologin.php?info=' . rawurlencode($function);
        $body = json_encode([['index' => 0, 'methodname' => $function, 'args' => (object)$args]]);
        $res = $this->http->send('POST', $url, [], [
            'body' => $body,
            'headers' => ['Content-Type: application/json'],
            'idempotent' => Catalog::isReadOnly($function),
        ]);
        $d = json_decode(ltrim($res['body'], "\xEF\xBB\xBF"), true);
        if (!is_array($d) || !isset($d[0])) {
            throw new MoodleException('Unexpected AJAX response (HTTP ' . $res['status'] . ')', 'badresponse', $function);
        }
        if (!empty($d[0]['error'])) {
            throw MoodleException::fromResponse((array)($d[0]['exception'] ?? []), $function);
        }
        return $d[0]['data'] ?? null;
    }

    private function decode(array $res, string $function)
    {
        $text = ltrim($res['body'], "\xEF\xBB\xBF \t\r\n");
        $data = json_decode($text, true);
        if ($data === null && strtolower(rtrim($text)) !== 'null') {
            if ($res['status'] >= 400) {
                throw new TransportException('HTTP ' . $res['status'] . ' from ' . $this->endpoint());
            }
            throw new MoodleException('Response is not JSON (HTTP ' . $res['status'] . '): ' . substr(trim(strip_tags($text)), 0, 200), 'badresponse', $function);
        }
        if (is_array($data) && isset($data['exception'])) {
            throw MoodleException::fromResponse($data, $function);
        }
        return $data;
    }

    // ---- discovery ---------------------------------------------------------------------------

    /** core_webservice_get_site_info (cached). Has sitename, userid, release, version, functions[], ... */
    public function siteInfo(bool $refresh = false): array
    {
        if ($this->info === null || $refresh) {
            $this->info = (array)$this->call('core_webservice_get_site_info');
        }
        return $this->info;
    }

    public function userId(): int
    {
        return (int)($this->siteInfo()['userid'] ?? 0);
    }

    /** "5.2.2" from "5.2.2 (Build: 20261005)" */
    public function release(): string
    {
        preg_match('/^\d+(\.\d+){0,3}/', (string)($this->siteInfo()['release'] ?? ''), $m);
        return $m[0] ?? '';
    }

    public function atLeast(string $version): bool
    {
        return version_compare($this->release(), $version, '>=');
    }

    /** @return string[] function names THIS token may call on THIS site (live, authoritative) */
    public function functions(): array
    {
        $names = [];
        foreach (($this->siteInfo()['functions'] ?? []) as $f) {
            $names[] = $f['name'];
        }
        sort($names);
        return $names;
    }

    public function has(string $function): bool
    {
        return in_array($function, $this->functions(), true);
    }

    /** Public site config (login methods, maintenance, policies...) — works without a token. */
    public function publicConfig()
    {
        return $this->callPublic('tool_mobile_get_public_config');
    }

    // ---- sub-modules -------------------------------------------------------------------------

    public function batch(): Batch { return new Batch($this); }
    public function files(): Files { return $this->part(Files::class); }
    public function auth(): Auth { return $this->part(Auth::class); }

    public function users(): Modules\Users { return $this->part(Modules\Users::class); }
    public function courses(): Modules\Courses { return $this->part(Modules\Courses::class); }
    public function enrol(): Modules\Enrol { return $this->part(Modules\Enrol::class); }
    public function grades(): Modules\Grades { return $this->part(Modules\Grades::class); }
    public function assign(): Modules\Assign { return $this->part(Modules\Assign::class); }
    public function quiz(): Modules\Quiz { return $this->part(Modules\Quiz::class); }
    public function forum(): Modules\Forum { return $this->part(Modules\Forum::class); }
    public function messages(): Modules\Messages { return $this->part(Modules\Messages::class); }
    public function calendar(): Modules\Calendar { return $this->part(Modules\Calendar::class); }

    private function part(string $class)
    {
        return $this->parts[$class] ?? ($this->parts[$class] = new $class($this));
    }
}
