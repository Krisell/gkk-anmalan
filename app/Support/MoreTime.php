<?php

namespace App\Support;

use Closure;

class MoreTime
{
    /**
     * Runs something that can take longer than the 30 seconds that Octane gives a request. Cloudflare waits for 100.
     *
     * @template T
     *
     * @param  Closure(): T  $callback
     * @return T
     */
    public static function run(Closure $callback)
    {
        $limit = (int) \ini_get('max_execution_time');

        if ($limit === 0) {
            return $callback();
        }

        \set_time_limit(90);

        try {
            return $callback();
        } finally {
            // The same process handles other requests after this one.
            \set_time_limit($limit);
        }
    }
}
