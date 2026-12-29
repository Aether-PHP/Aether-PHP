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

namespace Aether\Http\Session\Security;

use Aether\Security\Token\HmacSignature;


abstract class SessionSecurityLayer {

    /** @var int SIGNATURE_LENGTH : hexadecimal sha256 */
    private const SIGNATURE_LENGTH = 64;

    /**
     * @param string $_key
     *
     * @return mixed null if missing, or if the signature is invalid
     */
    protected static function _decodeNode(string $_key) : mixed {
        if (!isset($_SESSION[$_key]))
            return null;

        # - Fixed length signature first : the data can contain anything
        $node = base64_decode($_SESSION[$_key]);
        $signature = substr($node, 0, self::SIGNATURE_LENGTH);
        $json = substr($node, self::SIGNATURE_LENGTH);

        if (!HmacSignature::_hmacEquals($signature, $_key . ":" . $json))
            return null;

        return json_decode($json, true);
    }

    /**
     * Every value is stored as JSON, so that it comes back with the same type.
     * The key is signed too : a value can not be moved to another key.
     *
     * @param string $_key
     * @param mixed $_dat
     *
     * @return string
     * @throws \JsonException
     */
    protected static function _encodeNode(string $_key, mixed $_dat) : string {
        $json = json_encode($_dat, JSON_THROW_ON_ERROR | JSON_PRESERVE_ZERO_FRACTION);

        return base64_encode(HmacSignature::_sign($_key . ":" . $json) . $json);
    }
}
