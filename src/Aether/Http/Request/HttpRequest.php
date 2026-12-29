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
use Aether\Http\Methods\HttpMethodEnum;
use Aether\Http\Response\HttpResponse;
use Aether\Http\Response\Format\HttpResponseFormatEnum;


class HttpRequest implements RequestInterface {

    /** @var int TIMEOUT : seconds, for each hop */
    private const TIMEOUT = 10;

    /** @var int MAX_REDIRECTS */
    private const MAX_REDIRECTS = 5;

    /** @var array REDIRECT_CODES */
    private const REDIRECT_CODES = [ 301, 302, 303, 307, 308 ];

    /** @var array CREDENTIAL_HEADERS : never sent to another origin after a redirect */
    private const CREDENTIAL_HEADERS = [ "authorization", "cookie", "proxy-authorization", "host" ];

    /** @var string $_destination */
    private string $_destination;

    /** @var HttpMethod $_method */
    private HttpMethod $_method;

    /** @var array $_headers : lowercase name => [ name, value ] */
    private array $_headers = [];

    /** @var string|null $_body */
    private ?string $_body = null;


    public function  __construct(string $_destination, HttpMethod $_method){
        $this->_destination = $_destination;
        $this->_method = $_method;
    }

    /**
     * @return string
     */
    public function _getDestination() : string { return $this->_destination; }

    /**
     * @return HttpMethod
     */
    public function _getMethod() : HttpMethod { return $this->_method; }

    /**
     * @param string $_name
     * @param string $_value
     *
     * @return self
     */
    public function _header(string $_name, string $_value) : self {
        # - Header injection : a line break would add headers, or even a second request
        if (!preg_match('/^[A-Za-z0-9!#$%&\'*+.^_`|~-]+$/D', $_name) || preg_match('/[\r\n\0]/', $_value))
            throw new \InvalidArgumentException("[HttpRequest] - ERROR - Invalid header '" . addcslashes($_name, "\0..\37") . "'.");

        $this->_headers[strtolower($_name)] = [ $_name, trim($_value) ];
        return $this;
    }

    /**
     * @param array $_headers name => value
     *
     * @return self
     */
    public function _headers(array $_headers) : self {
        foreach ($_headers as $name => $value)
            $this->_header((string) $name, (string) $value);

        return $this;
    }

    /**
     * Arrays are sent as JSON, strings are sent as is.
     *
     * @param string|array $_body
     *
     * @return self
     * @throws \JsonException
     */
    public function _body(string|array $_body) : self {
        if (!$this->_getMethod()->_allowsBody())
            throw new \InvalidArgumentException("[HttpRequest] - ERROR - {$this->_getMethod()->_getName()} requests can not have a body.");

        if (is_array($_body)){
            $_body = json_encode($_body, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);

            if (!isset($this->_headers["content-type"]))
                $this->_header("Content-Type", "application/json");
        }

        $this->_body = $_body;
        return $this;
    }

    /**
     * @return HttpResponse|null
     */
    public function _send() : ?HttpResponse {
        $url = $this->_getDestination();
        $method = $this->_getMethod()->_getName();
        $headers = $this->_headers;
        $body = $this->_body;
        $follow = ($_ENV['HTTP_FOLLOW_REDIRECTS'] ?? "0") === "1";

        # - Redirects are followed by hand : each hop goes through the same SSRF checks as the first one
        for ($hop = 0; $hop <= self::MAX_REDIRECTS; $hop++){
            $result = self::_exchange($url, $method, $headers, $body);

            if (is_null($result))
                return null;

            [$code, $content, $next] = $result;

            if (!$follow || $next === "" || !in_array($code, self::REDIRECT_CODES, true))
                return new HttpResponse(
                    HttpResponseFormatEnum::TEXT,
                    $content,
                    $code,
                    $this->_getDestination(),
                    HttpMethodEnum::from($this->_getMethod()->_getName())
                );

            # - 303, and POST on 301|302, continue as a GET without body (307 and 308 keep everything)
            if (($code === 303 && $method !== HttpMethodEnum::HEAD->value) || ($code < 303 && $method === HttpMethodEnum::POST->value)){
                $method = HttpMethodEnum::GET->value;
                $body = null;
                unset($headers["content-type"], $headers["content-length"]);
            }

            if (self::_getOrigin($url) !== self::_getOrigin($next))
                $headers = array_diff_key($headers, array_flip(self::CREDENTIAL_HEADERS));

            $url = $next;
        }

        # - Too many redirects
        return null;
    }

    /**
     * Send a single request, without following redirects.
     *
     * @param string $_url
     * @param string $_method
     * @param array $_headers
     * @param string|null $_body
     *
     * @return array|null [ status code, body, redirect url ], null if blocked or unreachable
     */
    private static function _exchange(string $_url, string $_method, array $_headers, ?string $_body) : ?array {
        $parts = parse_url($_url);

        # - SSRF hardening : http/https only
        if ($parts === false || empty($parts['host']) || !in_array(strtolower($parts['scheme'] ?? ""), [ "http", "https" ], true))
            return null;

        # - Empty value : prevents cURL from adding its own header
        $lines = [ "Expect:" ];
        foreach ($_headers as [$name, $value])
            $lines[] = $value === "" ? $name . ";" : $name . ": " . $value;

        $options = [
            CURLOPT_URL => $_url,
            CURLOPT_CUSTOMREQUEST => $_method,
            CURLOPT_HTTPHEADER => $lines,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_TIMEOUT => self::TIMEOUT,
            CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
        ];

        if (!is_null($_body) || in_array($_method, [ HttpMethodEnum::POST->value, HttpMethodEnum::PUT->value, HttpMethodEnum::PATCH->value ], true))
            $options[CURLOPT_POSTFIELDS] = $_body ?? "";

        # - A HEAD response has no body : without this, cURL would wait for it until the timeout
        if ($_method === HttpMethodEnum::HEAD->value)
            $options[CURLOPT_NOBODY] = true;

        # - Allow private hosts only if explicitely enabled (use with caution)
        if (($_ENV['HTTP_ALLOW_PRIVATE'] ?? "0") !== "1"){
            $ip = self::_resolvePublicIp($parts['host']);
            if (is_null($ip))
                return null;

            # - DNS rebinding : cURL connects to the address we have just checked, and never resolves the host again.
            # - Host and port are left empty to match everything, TLS is still verified against the real host.
            $options[CURLOPT_CONNECT_TO] = [ "::" . (str_contains($ip, ":") ? "[{$ip}]" : $ip) . ":" ];

            # - A proxy (environment variables) would resolve the host by itself
            $options[CURLOPT_PROXY] = "";
        }

        $curl = curl_init();
        if (!curl_setopt_array($curl, $options))
            return null;

        $content = curl_exec($curl);
        if ($content === false)
            return null;

        return [
            (int) curl_getinfo($curl, CURLINFO_HTTP_CODE),
            $content,
            (string) curl_getinfo($curl, CURLINFO_REDIRECT_URL)
        ];
    }

    /**
     * Resolve the host once, and return the address to connect to.
     *
     * @param string $_host
     *
     * @return string|null null if the host is unknown, or if one of its addresses is not public
     */
    private static function _resolvePublicIp(string $_host) : ?string {
        $host = trim($_host, "[]");
        $ips = filter_var($host, FILTER_VALIDATE_IP) ? [ $host ] : gethostbynamel($host);

        if (!$ips)
            return null;

        foreach ($ips as $ip){
            if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE | FILTER_FLAG_GLOBAL_RANGE) === false)
                return null;
        }

        return $ips[0];
    }

    /**
     * @param string $_url
     *
     * @return string scheme://host:port
     */
    private static function _getOrigin(string $_url) : string {
        $parts = parse_url($_url) ?: [];
        $scheme = strtolower($parts['scheme'] ?? "");
        $port = $parts['port'] ?? ($scheme === "https" ? 443 : 80);

        return $scheme . "://" . strtolower($parts['host'] ?? "") . ":" . $port;
    }

}
