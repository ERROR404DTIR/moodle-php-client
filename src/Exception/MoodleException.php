<?php
namespace MoodleWS\Exception;

/**
 * An error reported by Moodle (JSON with exception/errorcode/message) or by this client
 * (errorcode 'badresponse', 'unknownfunction', ...). Catch this for "the call reached Moodle but failed".
 */
class MoodleException extends \RuntimeException
{
    /** @var string Moodle error code: invalidtoken, accessexception, invalidparameter, ... */
    public $errorCode;
    /** @var string Server-side PHP exception class, e.g. moodle_exception, invalid_parameter_exception */
    public $exceptionClass;
    /** @var string Debug info (only present when the site has debugging enabled) */
    public $debugInfo;
    /** @var string Web service function that failed */
    public $function;
    /** @var array Raw error payload */
    public $raw;

    public function __construct(string $message, string $errorCode = '', string $function = '', array $raw = [])
    {
        parent::__construct($message);
        $this->errorCode = $errorCode;
        $this->function = $function;
        $this->raw = $raw;
        $this->exceptionClass = (string)($raw['exception'] ?? '');
        $this->debugInfo = (string)($raw['debuginfo'] ?? '');
    }

    /** Build from a Moodle error payload ({"exception":..,"errorcode":..,"message":..} or {"error":..,"errorcode":..}). */
    public static function fromResponse(array $d, string $function = ''): self
    {
        $msg = (string)($d['message'] ?? $d['error'] ?? 'Unknown Moodle error');
        return new self($msg, (string)($d['errorcode'] ?? ''), $function, $d);
    }

    public function isInvalidToken(): bool
    {
        return $this->errorCode === 'invalidtoken';
    }

    /** Token is fine, but the user/service is not allowed to call this function. */
    public function isAccessDenied(): bool
    {
        return in_array($this->errorCode, ['accessexception', 'nopermissions', 'requireloginerror', 'servicerequireslogin'], true);
    }

    public function isInvalidLogin(): bool
    {
        return $this->errorCode === 'invalidlogin';
    }

    /** Short human hint for the most common mistakes. */
    public function hint(): string
    {
        switch ($this->errorCode) {
            case 'invalidtoken':
                return 'Token is wrong, expired or deleted. Create/refresh it (login/token.php or Security keys).';
            case 'accessexception':
                return 'Add this function to the external service the token belongs to, and check the user capability.';
            case 'servicerequireslogin':
                return 'This function needs a logged-in user token.';
            case 'invalidparameter':
            case 'missingparam':
                return 'Parameter shape is wrong. Check the function in Site administration > Server > Web services > API Documentation.';
            case 'invalidrecord':
                return 'Function name does not exist on this site (or the record id does not).';
            case 'invalidlogin':
                return 'Wrong username/password, or the service is not enabled for the user.';
            case 'webservicesnotenabled':
                return 'Enable web services (Site administration > Advanced features) and the REST protocol.';
            default:
                return '';
        }
    }
}
