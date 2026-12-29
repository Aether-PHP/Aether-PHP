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

namespace Aether\Http\Request;

use Aether\Http\Methods\HttpMethod;
use Aether\Http\Response\HttpResponse;


interface RequestInterface {

    /**
     * Get request destination url.
     *
     * @return string
     */
    public function _getDestination() : string;

    /**
     * Get request HTTP method.
     *
     * @return HttpMethod
     */
    public function _getMethod() : HttpMethod;

    /**
     * Add a header, or replace it if already set.
     *
     * @param string $_name
     * @param string $_value
     *
     * @return self
     */
    public function _header(string $_name, string $_value) : self;

    /**
     * Add several headers (name => value).
     *
     * @param array $_headers
     *
     * @return self
     */
    public function _headers(array $_headers) : self;

    /**
     * Set request body : arrays are sent as JSON, strings are sent as is.
     *
     * @param string|array $_body
     *
     * @return self
     */
    public function _body(string|array $_body) : self;

    /**
     * Send HTTP request to $_destination.
     * -> Return null if no response.
     *
     * @return null|HttpResponse
     */
    public function _send() : ?HttpResponse;

}