<?php
/**
 * Shared by app/index.php (pages) and app/api.php (JSON). Owns: session, login, the per-user Client,
 * CSRF token, and the SSRF guard. The Moodle token lives ONLY in the server-side session,
 * the browser never sees it.
 *
 * Env: MOODLE_URL       lock the app to one site (login page hides the URL field) — recommended
 *      MOODLE_INSECURE  =1 to skip TLS verification (local dev only)
 *      ALLOW_PRIVATE    =1 to allow private/loopback hosts when users may type any URL
 */
require __DIR__ . '/../src/autoload.php';

use MoodleWS\Client;
use MoodleWS\Config;

session_name('mwsapp');
session_set_cookie_params([
    'lifetime' => 0, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax',
    'secure' => !empty($_SERVER['HTTPS']),
]);
session_start();

function app_fixed_url(): string
{
    return trim((string)getenv('MOODLE_URL'));
}

function app_csrf(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['csrf'];
}

function app_opts(): array
{
    return ['verifySsl' => getenv('MOODLE_INSECURE') !== '1', 'timeout' => 25, 'userAgent' => 'MoodleWS-App/1.0'];
}

/** Refuse to call hosts that resolve to private/loopback addresses (unless allowed). */
function app_check_host(string $url): void
{
    if (app_fixed_url() !== '' || getenv('ALLOW_PRIVATE') === '1') {
        return;
    }
    $host = parse_url($url, PHP_URL_HOST);
    if (!$host) {
        throw new RuntimeException('Invalid site URL');
    }
    $ips = filter_var($host, FILTER_VALIDATE_IP) ? [$host] : (gethostbynamel($host) ?: []);
    if (!$ips) {
        throw new RuntimeException('Could not resolve ' . $host);
    }
    foreach ($ips as $ip) {
        if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
            throw new RuntimeException('Private addresses are blocked (set ALLOW_PRIVATE=1 to allow).');
        }
    }
}

function app_login(string $url, string $user, string $pass): void
{
    $url = Config::normalizeUrl(app_fixed_url() ?: $url);
    if ($url === '') {
        throw new RuntimeException('Enter your Moodle site address.');
    }
    app_check_host($url);
    $c = Client::login($url, $user, $pass, 'moodle_mobile_app', app_opts());
    $info = $c->siteInfo();
    session_regenerate_id(true);
    $_SESSION = [
        'csrf' => bin2hex(random_bytes(16)),
        'url' => $c->cfg->baseUrl,
        'token' => $c->cfg->token,
        'ptoken' => $c->cfg->privateToken,
        'me' => [
            'id' => (int)$info['userid'],
            'name' => (string)($info['fullname'] ?? ''),
            'username' => (string)($info['username'] ?? ''),
            'pic' => (string)($info['userpictureurl'] ?? ''),
            'site' => (string)($info['sitename'] ?? ''),
            'release' => (string)($info['release'] ?? ''),
        ],
    ];
}

function app_client(): ?Client
{
    if (empty($_SESSION['token'])) {
        return null;
    }
    return new Client(new Config(app_opts() + [
        'baseUrl' => $_SESSION['url'], 'token' => $_SESSION['token'], 'privateToken' => $_SESSION['ptoken'] ?? '',
    ]));
}

function app_logout(): void
{
    $_SESSION = [];
    session_destroy();
}
