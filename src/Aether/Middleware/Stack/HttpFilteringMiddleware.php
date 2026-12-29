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


class HttpFilteringMiddleware implements MiddlewareInterface {

    /** @var array SAFE_METHODS : repeating them has no side effect */
    private const SAFE_METHODS = [ "GET", "HEAD", "OPTIONS", "QUERY" ];

    /** @var int TTL : seconds */
    private const TTL = 1;


    /**
     * @param callable $_next
     */
    public function _handle(callable $_next){
        if (in_array($_SERVER['REQUEST_METHOD'], self::SAFE_METHODS, true))
            return $_next();

        # - The goal here is to drop accidental duplicates (double click, client retry) :
        # - only strictly identical requests, from the same client, are refused
        $cache = Aether()->_cache()->_apcu();
        $key = "filtering://" . self::_getFingerprint();

        # - _add() also fails when APCu is full : _has() makes sure it is a real duplicate
        if (!$cache->_add($key, true, self::TTL) && $cache->_has($key)){

            if (str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json')){
                return Aether()->_http()->_response()->_json([
                    "status" => "error",
                    "message" => "Duplicate request.",
                ], 409)->_send();
            }

            return Aether()->_http()->_response()->_html(
                '<h1>409 - Conflict</h1><p>Duplicate request.</p>', 409
            )->_send();
        }

        $_next();
    }

    /**
     * @return string
     */
    private static function _getFingerprint() : string {
        # - php://input is empty for multipart bodies : fields and files are used instead (tmp_name changes every time)
        $files = array_map(fn(array $_file) : array => array_diff_key($_file, [ "tmp_name" => true ]), $_FILES);

        return hash("sha256", serialize([
            $_SERVER['REMOTE_ADDR'],
            session_id(),
            $_SERVER['HTTP_AUTHORIZATION'] ?? '',
            $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '',
            $_SERVER['REQUEST_METHOD'],
            $_SERVER['REQUEST_URI'],
            hash_file("sha256", "php://input"),
            $_POST,
            $files
        ]));
    }
}
