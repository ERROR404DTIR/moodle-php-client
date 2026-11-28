<?php
namespace MoodleWS;

/** Turns PHP arrays into the flat "users[0][username]=x" form that Moodle's REST server expects. */
class Params
{
    /**
     * Flatten nested arrays/objects. null values are skipped, bools become 1/0,
     * DateTime becomes a unix timestamp.
     * ['users' => [['username' => 'a']]]  ->  ['users[0][username]' => 'a']
     */
    public static function flatten($data, string $prefix = ''): array
    {
        $out = [];
        if ($data instanceof \JsonSerializable) {
            $data = $data->jsonSerialize();
        }
        if (is_object($data)) {
            $data = get_object_vars($data);
        }
        foreach ((array)$data as $k => $v) {
            $key = $prefix === '' ? (string)$k : $prefix . '[' . $k . ']';
            if ($v === null) {
                continue;
            }
            if ($v instanceof \DateTimeInterface) {
                $out[$key] = (string)$v->getTimestamp();
            } elseif (is_array($v) || is_object($v)) {
                foreach (self::flatten($v, $key) as $subKey => $subValue) {
                    $out[$subKey] = $subValue;
                }
            } else {
                $out[$key] = self::scalar($v);
            }
        }
        return $out;
    }

    /** true for [a, b, c] style arrays (sequential keys from 0). */
    public static function isList(array $a): bool
    {
        $i = 0;
        foreach ($a as $k => $_) {
            if ($k !== $i++) {
                return false;
            }
        }
        return true;
    }

    /** One item or a list of items -> always a list. A single associative array counts as ONE item. */
    public static function asList($v): array
    {
        if (!is_array($v)) {
            return [$v];
        }
        if ($v === []) {
            return [];
        }
        return self::isList($v) ? $v : [$v];
    }

    /** ['a' => 1, 'b' => true] -> [['name' => 'a', 'value' => 1], ['name' => 'b', 'value' => true]] */
    public static function pairs(array $assoc, string $nameKey = 'name', string $valueKey = 'value'): array
    {
        $out = [];
        foreach ($assoc as $k => $v) {
            $out[] = [$nameKey => (string)$k, $valueKey => $v];
        }
        return $out;
    }

    private static function scalar($v): string
    {
        if (is_bool($v)) {
            return $v ? '1' : '0';
        }
        if (is_float($v)) {
            return rtrim(rtrim(sprintf('%.14F', $v), '0'), '.');
        }
        if (is_resource($v)) {
            throw new \InvalidArgumentException('Resources cannot be sent as parameters');
        }
        return (string)$v;
    }
}
