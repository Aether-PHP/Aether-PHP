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

namespace Aether\Security\Token;

use Aether\Exception\EnvConfigException;


final class HmacSignature {

    /** @var string HASH_ALGORITHM */
    private const HASH_ALGORITHM = "sha256";

    /** @var int MIN_SECRET_LENGTH */
    private const MIN_SECRET_LENGTH = 32;

    /**
     * @param string $_data
     *
     * @return string
     * @throws EnvConfigException
     */
    public static function _sign(string $_data) : string {
        return hash_hmac(self::HASH_ALGORITHM, $_data, self::_getSecret());
    }

    /**
     * @param string $_signature
     * @param string $_json
     *
     * @return bool
     * @throws EnvConfigException
     */
    public static function _hmacEquals(string $_signature, string $_json){
        return hash_equals(self::_sign($_json), $_signature);
    }

    /**
     * @return string
     * @throws EnvConfigException
     */
    private static function _getSecret() : string {
        $secret = $_ENV["SESSION_HMAC"] ?? '';

        # - A missing or guessable secret would let anyone forge session values
        if (strlen($secret) < self::MIN_SECRET_LENGTH)
            throw new EnvConfigException("[HmacSignature] - ERROR - SESSION_HMAC is missing or shorter than " . self::MIN_SECRET_LENGTH . " characters. Generate one with : openssl rand -hex 32");

        return $secret;
    }
}