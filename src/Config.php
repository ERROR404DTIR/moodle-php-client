<?php
namespace MoodleWS;

/**
 * Every setting lives here. Build with: new Config(['baseUrl' => 'https://moodle.example', 'token' => '...'])
 * Unknown option names throw, so typos are caught early.
 */
class Config
{
    /** @var string Site root, e.g. https://moodle.example.com (no trailing slash, subfolder allowed) */
    public $baseUrl = '';
    /** @var string Web service token (wstoken) */
    public $token = '';
    /** @var string Private token (returned by login/token.php; needed for autologin URLs) */
    public $privateToken = '';
    /** @var string Service short name used by login/token.php */
    public $service = 'moodle_mobile_app';

    /** @var int Total request timeout, seconds */
    public $timeout = 30;
    /** @var int Connect timeout, seconds */
    public $connectTimeout = 10;
    /** @var bool Verify TLS certificates (turn off only for local dev) */
    public $verifySsl = true;
    /** @var string|null Path to a CA bundle file */
    public $caBundle = null;
    /** @var string|null Proxy URL, e.g. http://127.0.0.1:8080 */
    public $proxy = null;
    /** @var int Extra attempts for safe-to-retry failures (reads, or connection never made) */
    public $retries = 2;
    /** @var int Base delay between retries, milliseconds */
    public $retryDelayMs = 300;
    /** @var string */
    public $userAgent = 'MoodleWS-PHP/1.0';
    /** @var string[] Extra raw headers, e.g. ['X-Foo: bar'] */
    public $headers = [];

    /** @var bool Strict mode: refuse functions that are not in the catalog (catches typos) */
    public $strict = false;
    /** @var bool moodlewssettingraw — true returns raw text instead of filtered/formatted */
    public $raw = false;
    /** @var bool moodlewssettingfilter — true applies Moodle filters (e.g. multilang) to text */
    public $filter = false;
    /** @var bool moodlewssettingfileurl — true (default) rewrites file URLs to /webservice/pluginfile.php */
    public $fileUrl = true;
    /** @var string moodlewssettinglang — force a response language, e.g. 'en' or 'fa'; '' = user default */
    public $lang = '';
    /** @var callable|null Debug hook: function (string $function, array $params): void */
    public $onRequest = null;

    public function __construct(array $options = [])
    {
        foreach ($options as $name => $value) {
            if (!property_exists($this, $name)) {
                throw new \InvalidArgumentException("Unknown option: $name");
            }
            $this->$name = $value;
        }
        $this->baseUrl = self::normalizeUrl((string)$this->baseUrl);
    }

    /** Accepts "moodle.example.com", a full URL, or even a pasted /webservice/... or /login/token.php URL. */
    public static function normalizeUrl(string $url): string
    {
        $url = trim($url);
        $url = preg_replace('#/(webservice/.*|login/token\.php.*)$#', '', $url);
        $url = rtrim((string)$url, '/');
        if ($url !== '' && !preg_match('#^https?://#i', $url)) {
            $url = 'https://' . $url;
        }
        return $url;
    }
}
