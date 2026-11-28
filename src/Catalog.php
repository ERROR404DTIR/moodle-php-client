<?php
namespace MoodleWS;

/**
 * Knows which web service function names exist. Data lives in catalog/*.php
 * (core.php, modules.php, plugins.php + optional generated.php from tools/sync-catalog.php).
 * The catalog is INFORMATIONAL: calling a function that is not listed still works
 * (unless Config::$strict is on), so plugin/custom/newer functions are never blocked.
 */
class Catalog
{
    /** @var array|null function name => component */
    private static $map = null;

    private static function load(): void
    {
        if (self::$map !== null) {
            return;
        }
        $map = [];
        foreach (['core', 'modules', 'plugins', 'generated'] as $file) {
            $path = dirname(__DIR__) . '/catalog/' . $file . '.php';
            if (!is_file($path)) {
                continue;
            }
            foreach ((array)require $path as $component => $suffixes) {
                foreach (preg_split('/\s+/', trim((string)$suffixes)) as $suffix) {
                    if ($suffix !== '') {
                        $map[$component . '_' . $suffix] = $component;
                    }
                }
            }
        }
        self::$map = $map;
    }

    /** @return string[] every known function name, sorted */
    public static function all(): array
    {
        self::load();
        $names = array_keys(self::$map);
        sort($names);
        return $names;
    }

    public static function count(): int
    {
        self::load();
        return count(self::$map);
    }

    public static function knows(string $function): bool
    {
        self::load();
        return isset(self::$map[$function]);
    }

    /** @return array component => number of functions */
    public static function components(): array
    {
        self::load();
        $out = [];
        foreach (self::$map as $component) {
            $out[$component] = ($out[$component] ?? 0) + 1;
        }
        ksort($out);
        return $out;
    }

    /** @return string[] full function names of one component, e.g. 'mod_assign' */
    public static function forComponent(string $component): array
    {
        self::load();
        $out = [];
        foreach (self::$map as $name => $comp) {
            if ($comp === $component) {
                $out[] = $name;
            }
        }
        sort($out);
        return $out;
    }

    /** @return string[] names containing the needle (case-insensitive) */
    public static function search(string $needle): array
    {
        return array_values(array_filter(self::all(), function ($n) use ($needle) {
            return stripos($n, $needle) !== false;
        }));
    }

    /** Heuristic: true for get/search/list/count/read/fetch/is/can/load/poll/view style calls (safe to retry). */
    public static function isReadOnly(string $function): bool
    {
        return (bool)preg_match('/_(get|search|list|count|read|fetch|is|can|load|poll|view|data_for)_/', $function . '_');
    }
}
