<?php
namespace MoodleWS;

use MoodleWS\Exception\TransportException;

/**
 * The only file that talks HTTP. cURL when available, PHP streams as a fallback (no multipart there).
 * send() returns ['status' => int, 'headers' => [lowercase name => value], 'body' => string].
 *
 * Options (all optional):
 *   body       raw POST body (used for JSON endpoints)       headers    extra raw header lines
 *   multipart  send $fields as multipart/form-data (uploads) sink       file path: stream the response there
 *   idempotent true = safe to repeat (reads)                 timeout    override seconds
 *   retries    override Config::$retries
 */
class Transport
{
    private $cfg;

    public function __construct(Config $cfg)
    {
        $this->cfg = $cfg;
    }

    public function send(string $method, string $url, array $fields = [], array $opt = []): array
    {
        $attempts = 1 + max(0, (int)($opt['retries'] ?? $this->cfg->retries));
        $last = null;
        for ($i = 0; $i < $attempts; $i++) {
            try {
                $res = function_exists('curl_init')
                    ? $this->viaCurl($method, $url, $fields, $opt)
                    : $this->viaStream($method, $url, $fields, $opt);
                $transient = $res['status'] >= 502 && $res['status'] <= 504;
                if ($transient && !empty($opt['idempotent']) && $i < $attempts - 1) {
                    usleep($this->cfg->retryDelayMs * 1000 * ($i + 1));
                    continue;
                }
                return $res;
            } catch (TransportException $e) {
                $last = $e;
                if (!$e->retryable || $i === $attempts - 1) {
                    break;
                }
                usleep($this->cfg->retryDelayMs * 1000 * ($i + 1));
            }
        }
        throw $last;
    }

    private function viaCurl(string $method, string $url, array $fields, array $opt): array
    {
        $ch = curl_init();
        $hdrs = [];
        $sink = $opt['sink'] ?? null;
        $fp = null;
        $o = [
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS => 5,
            CURLOPT_TIMEOUT => $opt['timeout'] ?? $this->cfg->timeout,
            CURLOPT_CONNECTTIMEOUT => $this->cfg->connectTimeout,
            CURLOPT_SSL_VERIFYPEER => (bool)$this->cfg->verifySsl,
            CURLOPT_SSL_VERIFYHOST => $this->cfg->verifySsl ? 2 : 0,
            CURLOPT_USERAGENT => $this->cfg->userAgent,
            CURLOPT_HTTPHEADER => array_merge(['Accept: application/json'], $this->cfg->headers, $opt['headers'] ?? []),
            CURLOPT_HEADERFUNCTION => function ($ch, $line) use (&$hdrs) {
                $p = explode(':', $line, 2);
                if (count($p) === 2) {
                    $hdrs[strtolower(trim($p[0]))] = trim($p[1]);
                }
                return strlen($line);
            },
        ];
        if ($sink !== null) {
            $fp = @fopen($sink, 'wb');
            if (!$fp) {
                throw new TransportException("Cannot write to $sink");
            }
            $o[CURLOPT_FILE] = $fp;
        } else {
            $o[CURLOPT_RETURNTRANSFER] = true;
        }
        if ($this->cfg->caBundle) {
            $o[CURLOPT_CAINFO] = $this->cfg->caBundle;
        }
        if ($this->cfg->proxy) {
            $o[CURLOPT_PROXY] = $this->cfg->proxy;
        }
        $o[CURLOPT_URL] = $url;
        if ($method === 'GET') {
            if ($fields) {
                $o[CURLOPT_URL] = $url . (strpos($url, '?') === false ? '?' : '&') . http_build_query($fields, '', '&');
            }
        } else {
            $o[CURLOPT_POST] = true;
            if (isset($opt['body'])) {
                $o[CURLOPT_POSTFIELDS] = $opt['body'];
            } elseif (!empty($opt['multipart'])) {
                $o[CURLOPT_POSTFIELDS] = $fields;
            } else {
                $o[CURLOPT_POSTFIELDS] = http_build_query($fields, '', '&');
            }
        }
        curl_setopt_array($ch, $o);
        $body = curl_exec($ch);
        $errno = curl_errno($ch);
        $err = curl_error($ch);
        $status = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        if (PHP_VERSION_ID < 80000) {
            curl_close($ch);
        }
        if ($fp) {
            fclose($fp);
        }
        if ($errno) {
            if ($sink !== null && is_file($sink)) {
                @unlink($sink);
            }
            // 6 = could not resolve host, 7 = could not connect: nothing was sent, always safe to retry.
            $safe = !empty($opt['idempotent']) || in_array($errno, [6, 7], true);
            throw new TransportException("cURL error $errno: $err", $errno, $safe);
        }
        return ['status' => $status, 'headers' => $hdrs, 'body' => $sink !== null ? '' : (string)$body];
    }

    private function viaStream(string $method, string $url, array $fields, array $opt): array
    {
        if (!empty($opt['multipart'])) {
            throw new TransportException('File upload needs the PHP cURL extension.');
        }
        $headers = array_merge(['Accept: application/json'], $this->cfg->headers, $opt['headers'] ?? []);
        $content = '';
        if ($method === 'GET') {
            if ($fields) {
                $url .= (strpos($url, '?') === false ? '?' : '&') . http_build_query($fields, '', '&');
            }
        } elseif (isset($opt['body'])) {
            $content = $opt['body'];
        } else {
            $content = http_build_query($fields, '', '&');
            $headers[] = 'Content-Type: application/x-www-form-urlencoded';
        }
        $http = [
            'method' => $method,
            'header' => implode("\r\n", $headers),
            'content' => $content,
            'timeout' => $opt['timeout'] ?? $this->cfg->timeout,
            'ignore_errors' => true,
            'follow_location' => 1,
            'user_agent' => $this->cfg->userAgent,
        ];
        if ($this->cfg->proxy) {
            $http['proxy'] = str_replace(['http://', 'https://'], 'tcp://', $this->cfg->proxy);
            $http['request_fulluri'] = true;
        }
        $ssl = ['verify_peer' => (bool)$this->cfg->verifySsl, 'verify_peer_name' => (bool)$this->cfg->verifySsl];
        if ($this->cfg->caBundle) {
            $ssl['cafile'] = $this->cfg->caBundle;
        }
        $body = @file_get_contents($url, false, stream_context_create(['http' => $http, 'ssl' => $ssl]));
        if ($body === false) {
            $e = error_get_last();
            throw new TransportException('Request failed: ' . ($e['message'] ?? 'unknown error'), 0, !empty($opt['idempotent']));
        }
        $status = 0;
        $hdrs = [];
        foreach (($http_response_header ?? []) as $line) {
            if (preg_match('#^HTTP/\S+\s+(\d+)#', $line, $m)) {
                $status = (int)$m[1];
            } elseif (strpos($line, ':') !== false) {
                list($k, $v) = explode(':', $line, 2);
                $hdrs[strtolower(trim($k))] = trim($v);
            }
        }
        if (isset($opt['sink'])) {
            file_put_contents($opt['sink'], $body);
            $body = '';
        }
        return ['status' => $status, 'headers' => $hdrs, 'body' => $body];
    }
}
