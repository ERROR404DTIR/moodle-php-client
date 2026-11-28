<?php
namespace MoodleWS\Modules;

use MoodleWS\Client;

/**
 * Base class of the friendly helpers in src/Modules/.
 * Helpers are OPTIONAL sugar: each method is a one-liner over $client->call('<real_function>', ...),
 * and its docblock names the real Moodle function. Anything not covered here: use Client::call().
 */
abstract class Module
{
    /** @var Client */
    protected $c;

    public function __construct(Client $client)
    {
        $this->c = $client;
    }
}
