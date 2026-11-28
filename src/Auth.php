<?php
namespace MoodleWS;

use MoodleWS\Exception\MoodleException;

/**
 * Everything about getting in:
 *   Auth::requestToken()   username + password -> token (+ privatetoken)   [POST /login/token.php]
 *   $client->auth()->autologinUrl()   one-time browser login link for the same user
 *   $client->auth()->qrTokens()       exchange a QR-login key for tokens (Moodle mobile QR login, 4.3+)
 *
 * Tokens can also be created by an admin (Site administration > Server > Web services > Manage tokens)
 * or by the user (Preferences > Security keys). Pass them straight to new Client($url, $token).
 */
class Auth
{
    private $client;

    public function __construct(Client $client)
    {
        $this->client = $client;
    }

    /** @return array ['token' => ..., 'privatetoken' => ...] (privatetoken may be missing/null) */
    public static function requestToken(Config $cfg, string $username, string $password, string $service = 'moodle_mobile_app'): array
    {
        $http = new Transport($cfg);
        $res = $http->send('POST', $cfg->baseUrl . '/login/token.php', [
            'username' => $username,
            'password' => $password,
            'service' => $service,
        ], ['retries' => 0]);
        $d = json_decode(ltrim($res['body'], "\xEF\xBB\xBF"), true);
        if (!is_array($d)) {
            throw new MoodleException('Unexpected login response (HTTP ' . $res['status'] . ')', 'badresponse', 'login/token.php');
        }
        if (isset($d['error']) || empty($d['token'])) {
            throw MoodleException::fromResponse($d + ['errorcode' => 'invalidlogin'], 'login/token.php');
        }
        return $d;
    }

    /**
     * URL that logs the browser into Moodle as this user and then opens $urlToGo.
     * Needs the private token (only available when you logged in with login/token.php) and HTTPS;
     * the key is single-use, time-limited and bound to the caller's IP address.
     */
    public function autologinUrl(string $urlToGo = ''): string
    {
        $cfg = $this->client->cfg;
        if ($cfg->privateToken === '') {
            throw new \RuntimeException('autologinUrl() needs the private token: create the client with Client::login().');
        }
        $key = $this->client->call('tool_mobile_get_autologin_key', ['privatetoken' => $cfg->privateToken]);
        return $cfg->baseUrl . '/admin/tool/mobile/autologin.php?' . http_build_query([
            'userid' => $this->client->userId(),
            'key' => $key['key'],
            'urltogo' => $urlToGo !== '' ? $urlToGo : $cfg->baseUrl . '/',
        ]);
    }

    /** tool_mobile_get_tokens_for_qr_login — see Moodle docs "Mobile app QR login". */
    public function qrTokens(string $qrLoginKey, int $userId): array
    {
        return $this->client->call('tool_mobile_get_tokens_for_qr_login', ['qrloginkey' => $qrLoginKey, 'userid' => $userId]);
    }
}
