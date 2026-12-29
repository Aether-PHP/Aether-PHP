<?php

/*
 *
 *      █████╗ ███████╗████████╗██╗  ██╗███████╗██████╗         ██████╗ ██╗  ██╗██████╗
 *     ██╔══██╗██╔════╝╚══██╔══╝██║  ██║██╔════╝██╔══██╗        ██╔══██╗██║  ██║██╔══██╗
 *     ███████║█████╗     ██║   ███████║█████╗  ██████╔╝ █████╗ ██████╔╝███████║██████╔╝
 *     ██╔══██║██╔══╝     ██║   ██╔══██║██╔══╝  ██╔══██╗ ╚════╝ ██╔═══╝ ██╔══██║██╔═══╝
 *     ██║  ██║███████╗   ██║   ██║  ██║███████╗██║  ██║        ██║     ██║  ██║██║
 *     ╚═╝  ╚═╝╚══════╝   ╚═╝   ╚═╝  ╚═╝╚══════╝╚═╝  ╚═╝        ╚═╝     ╚═╝  ╚═╝╚═╝
 *
 *                  The divine secure, lightweight PHP framework
 *                   < 1 Mo • Zero dependencies • Pure PHP 8.3+
 *
 *  Built from scratch. No bloat. OOP Embedded.
 *
 *  @author: dawnl3ss (Alex') ©2026 — All rights reserved
 *  Source available • Commercial license required for redistribution
 *  → https://aetherphp.net
 *  → https://github.com/Aether-PHP/Aether-PHP
 *
*/
declare(strict_types=1);

namespace Aether\Middleware\Stack;

use Aether\Middleware\MiddlewareInterface;


class RatelimitMiddleware implements MiddlewareInterface {

    /**
     * @param callable $_next
     */
    public function _handle(callable $_next){
        $maxlimit = (int)$_ENV["RATELIMIT_MAX_LIMIT"];
        $secondInterval = max(1, (int)$_ENV["RATELIMIT_SECOND_INTERVAL"]);

        # - One counter per IP and per time window : the increment is atomic, so simultaneous requests are all counted
        $now = time();
        $window = intdiv($now, $secondInterval);
        $count = Aether()->_cache()->_apcu()->_increment("ratelimit://" . $_SERVER['REMOTE_ADDR'] . ":" . $window, $secondInterval);

        if ($count !== false && $count > $maxlimit){
            header("Retry-After: " . ($secondInterval - $now % $secondInterval));

            if (str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json')){
                return Aether()->_http()->_response()->_json([
                    "status" => "error",
                    "message" => "RateLimiter flagged YOU !"
                ], 429)->_send();
            }

            return Aether()->_http()->_response()->_html(
                '<h1>429 - Too Many Requests</h1><p>RateLimiter flagged YOU !</p>', 429
            )->_send();
        }

        $_next();
    }
}
