<?php
namespace MoodleWS\Exception;

/** The HTTP layer failed (DNS, TLS, timeout, non-JSON HTTP error). Moodle itself never answered properly. */
class TransportException extends \RuntimeException
{
    /** @var int cURL error number (0 if none) */
    public $curlErrno;
    /** @var bool Whether repeating the same request is safe */
    public $retryable;

    public function __construct(string $message, int $errno = 0, bool $retryable = false)
    {
        parent::__construct($message, $errno);
        $this->curlErrno = $errno;
        $this->retryable = $retryable;
    }
}
