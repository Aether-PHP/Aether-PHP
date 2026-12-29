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

namespace Aether\Balancer;

use Aether\Http\Methods\HttpMethodEnum;


class ProxyForwarder {

    /** @var int CONNECT_TIMEOUT */
    private const CONNECT_TIMEOUT = 2;

    /** @var int TIMEOUT */
    private const TIMEOUT = 25;

    /** @var array HOP_HEADERS : only valid between two nodes, never relayed (RFC 9110) */
    private const HOP_HEADERS = [
        "connection", "keep-alive", "proxy-connection", "proxy-authenticate", "proxy-authorization",
        "te", "trailer", "transfer-encoding", "upgrade"
    ];

    /** @var array REQUEST_HEADERS : rewritten by the LB, client's values are never trusted */
    private const REQUEST_HEADERS = [
        "host", "content-length", "expect", "proxy", "forwarded", "x-real-ip",
        "x-forwarded-for", "x-forwarded-host", "x-forwarded-proto", "x-forwarded-port"
    ];

    /** @var array RESPONSE_HEADERS : backend's internal details */
    private const RESPONSE_HEADERS = [ "server", "x-powered-by" ];

    /** @var Backend $_backend */
    private Backend $_backend;

    /** @var int $_status */
    private int $_status = 0;

    /** @var array $_headers */
    private array $_headers = [];

    /** @var bool $_started */
    private bool $_started = false;


    public function __construct(Backend $_backend){
        $this->_backend = $_backend;
    }

    /**
     * Forward the current request to the backend, and stream its response to the client.
     * -> Return false if nothing has been sent to the client : http code is then set to the matching error.
     *
     * @return bool
     */
    public function _send() : bool {
        $this->_status = 0;
        $this->_headers = [];
        $this->_started = false;

        if (headers_sent())
            return $this->_fail(500, "output already sent before forwarding");

        $error = $this->_checkRequest();
        if ($error !== 0)
            return $this->_fail($error, "request rejected");

        $method = $_SERVER["REQUEST_METHOD"];
        $body = $this->_getBody();
        $curl = curl_init();

        curl_setopt_array($curl, [
            CURLOPT_URL => "http://" . $this->_getAuthority() . $_SERVER["REQUEST_URI"],
            CURLOPT_PATH_AS_IS => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_PROTOCOLS => CURLPROTO_HTTP,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_PROXY => "",
            CURLOPT_CONNECTTIMEOUT => self::CONNECT_TIMEOUT,
            CURLOPT_TIMEOUT => self::TIMEOUT,
            CURLOPT_HTTPHEADER => $this->_getRequestHeaders(is_array($body)),
            CURLOPT_HEADERFUNCTION => fn($_curl, string $_line) : int => $this->_readHeader($_line),
            CURLOPT_WRITEFUNCTION => function ($_curl, string $_chunk) : int {
                echo $_chunk;
                flush();
                return strlen($_chunk);
            },
        ]);

        if ($body !== "" || in_array($method, [ HttpMethodEnum::POST->value, HttpMethodEnum::PUT->value, HttpMethodEnum::PATCH->value ], true))
            curl_setopt($curl, CURLOPT_POSTFIELDS, $body);

        if ($method === HttpMethodEnum::HEAD->value)
            curl_setopt($curl, CURLOPT_NOBODY, true);
        else
            curl_setopt($curl, CURLOPT_CUSTOMREQUEST, $method);

        curl_exec($curl);
        $errno = curl_errno($curl);

        # - Saving new data in cache
        $this->_backend->_incrementConnections();
        $this->_backend->_saveCache();

        if (!$this->_started)
            return $this->_fail($errno === CURLE_OPERATION_TIMEDOUT ? 504 : 502, curl_error($curl));

        # - Response already started : too late to try another backend
        if ($errno !== CURLE_OK)
            $this->_log("response interrupted : " . curl_error($curl));

        return true;
    }

    /**
     * Check if the client's request can be safely forwarded.
     *
     * @return int HTTP error code, 0 if the request is valid
     */
    private function _checkRequest() : int {
        if (is_null(HttpMethodEnum::tryFrom($_SERVER["REQUEST_METHOD"] ?? "")))
            return 405;

        # - SSRF hardening : without the leading slash, "@evil.com" would replace the backend's host
        if (!preg_match('#^/[^\x00-\x20\x7F]*$#D', $_SERVER["REQUEST_URI"] ?? ""))
            return 400;

        if (isset($_SERVER["HTTP_HOST"]) && !preg_match('/^([a-z0-9._-]+|\[[a-f0-9:.]+\])(:\d{1,5})?$/iD', $_SERVER["HTTP_HOST"]))
            return 400;

        # - Request smuggling : body's length must not be ambiguous
        if (isset($_SERVER["HTTP_TRANSFER_ENCODING"]) && ($_SERVER["CONTENT_LENGTH"] ?? "") !== "")
            return 400;

        # - PHP silently drops bodies bigger than post_max_size
        $maxSize = ini_parse_quantity((string) ini_get("post_max_size"));
        if ($maxSize > 0 && (int)($_SERVER["CONTENT_LENGTH"] ?? 0) > $maxSize)
            return 413;

        $errors = array_column($_FILES, "error");
        $code = 0;

        array_walk_recursive($errors, function (int $_error) use (&$code){
            if ($_error === UPLOAD_ERR_INI_SIZE || $_error === UPLOAD_ERR_FORM_SIZE)
                $code = 413;
            elseif ($_error !== UPLOAD_ERR_OK && $_error !== UPLOAD_ERR_NO_FILE && $code === 0)
                $code = 400;
        });

        return $code;
    }

    /**
     * @return string
     */
    private function _getAuthority() : string {
        $address = $this->_backend->_getAddress();

        if (filter_var($address, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6))
            $address = "[" . $address . "]";

        return $address . ":" . $this->_backend->_getPort();
    }

    /**
     * @return string|array
     */
    private function _getBody() : string|array {
        if (!$this->_isMultipartConsumed())
            return (string) file_get_contents("php://input");

        $fields = $this->_flattenFields($_POST);

        foreach ($_FILES as $name => $file)
            $fields += $this->_flattenFiles((string) $name, $file);

        return $fields;
    }

    /**
     * @return bool
     */
    private function _isMultipartConsumed() : bool {
        return $_SERVER["REQUEST_METHOD"] === HttpMethodEnum::POST->value
            && stripos($_SERVER["CONTENT_TYPE"] ?? "", "multipart/form-data") === 0
            && filter_var(ini_get("enable_post_data_reading"), FILTER_VALIDATE_BOOLEAN);
    }

    /**
     * ["a" => ["b" => 1]] becomes ["a[b]" => 1]
     *
     * @param array $_fields
     * @param string $_prefix
     *
     * @return array
     */
    private function _flattenFields(array $_fields, string $_prefix = "") : array {
        $flat = [];

        foreach ($_fields as $key => $value){
            $name = $_prefix === "" ? (string) $key : $_prefix . "[" . $key . "]";

            if (is_array($value))
                $flat += $this->_flattenFields($value, $name);
            else
                $flat[$name] = $value;
        }

        return $flat;
    }

    /**
     * @param string $_name
     * @param array $_file
     *
     * @return array
     */
    private function _flattenFiles(string $_name, array $_file) : array {
        if (!is_array($_file["error"])){
            # - Empty file input : relayed as is, so the backend also gets UPLOAD_ERR_NO_FILE
            if ($_file["error"] === UPLOAD_ERR_NO_FILE || !is_uploaded_file($_file["tmp_name"]))
                return [ $_name => new \CURLStringFile("", "", "application/octet-stream") ];

            return [ $_name => new \CURLFile($_file["tmp_name"], $_file["type"] ?: "application/octet-stream", $_file["name"]) ];
        }

        $flat = [];
        foreach (array_keys($_file["error"]) as $key)
            $flat += $this->_flattenFiles($_name . "[" . $key . "]", array_map(fn(array $_attr) => $_attr[$key] ?? "", $_file));

        return $flat;
    }

    /**
     * @param bool $_multipart
     *
     * @return array
     */
    private function _getRequestHeaders(bool $_multipart) : array {
        $clientHeaders = getallheaders();
        $lowered = array_change_key_case($clientHeaders);
        $excluded = array_merge(self::HOP_HEADERS, self::REQUEST_HEADERS, $this->_splitTokens($lowered["connection"] ?? ""));

        # - cURL generates its own multipart boundary
        if ($_multipart)
            $excluded[] = "content-type";

        # - Empty value : prevents cURL from adding its own header
        $headers = [ "Expect:" ];
        if (!$_multipart && !isset($lowered["content-type"]))
            $headers[] = "Content-Type:";

        foreach ($clientHeaders as $name => $value){
            $name = (string) $name;

            # - Underscores are refused : X_Forwarded_For and X-Forwarded-For are the same key in backend's $_SERVER
            if (!preg_match('/^[a-z0-9-]+$/iD', $name) || in_array(strtolower($name), $excluded, true))
                continue;

            $headers[] = $value === "" ? $name . ";" : $name . ": " . $value;
        }

        $host = $_SERVER["HTTP_HOST"] ?? $this->_getAuthority();
        $https = !empty($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] !== "off";

        return array_merge($headers, [
            "Host: " . $host,
            "X-Real-IP: " . $_SERVER["REMOTE_ADDR"],
            "X-Forwarded-For: " . $_SERVER["REMOTE_ADDR"],
            "X-Forwarded-Host: " . $host,
            "X-Forwarded-Proto: " . ($https ? "https" : "http")
        ]);
    }

    /**
     * Called by cURL for each header line sent by the backend.
     *
     * @param string $_line
     *
     * @return int
     */
    private function _readHeader(string $_line) : int {
        $line = rtrim($_line, "\r\n");

        # - Trailers are ignored
        if ($this->_started)
            return strlen($_line);

        if (str_starts_with($line, "HTTP/")){
            $this->_status = (int)(explode(" ", $line)[1] ?? 0);
            $this->_headers = [];
        } elseif ($line === ""){
            # - 1xx are only interim responses
            if ($this->_status >= 200)
                $this->_sendHeaders();
        } elseif (str_contains($line, ":")){
            [$name, $value] = explode(":", $line, 2);
            $this->_headers[] = [ $name, trim($value) ];
        }

        return strlen($_line);
    }

    /**
     * @return void
     */
    private function _sendHeaders() : void {
        $excluded = array_merge(self::HOP_HEADERS, self::RESPONSE_HEADERS);

        foreach ($this->_headers as [$name, $value]){
            if (strtolower($name) === "connection")
                $excluded = array_merge($excluded, $this->_splitTokens($value));

            if (strtolower($name) === "transfer-encoding")
                $excluded[] = "content-length";
        }

        $headers = array_filter($this->_headers, fn(array $_header) : bool => !in_array(strtolower($_header[0]), $excluded, true));

        # - Only backend's bytes must reach the client
        while (ob_get_level() > 0 && ob_end_clean());

        # - Prevents PHP from altering backend's Content Type
        ini_set("default_mimetype", "");
        ini_set("default_charset", "");
        header_remove("X-Powered-By");

        # - Backend's headers override LB's ones, but duplicates (Set-Cookie) are kept
        foreach ($headers as [$name, $value])
            header_remove($name);

        foreach ($headers as [$name, $value])
            header($name . ": " . $value, false);

        # - After headers : header("Location") changes the status by itself
        http_response_code($this->_status);
        $this->_started = true;
    }

    /**
     * @param string $_value
     *
     * @return array
     */
    private function _splitTokens(string $_value) : array {
        return array_map(trim(...), explode(",", strtolower($_value)));
    }

    /**
     * @param int $_code
     * @param string $_reason
     *
     * @return bool
     */
    private function _fail(int $_code, string $_reason) : bool {
        if (!headers_sent())
            http_response_code($_code);

        $this->_log($_code . " : " . $_reason);
        return false;
    }

    /**
     * @param string $_message
     *
     * @return void
     */
    private function _log(string $_message) : void {
        error_log("[ProxyForwarder] - ERROR - " . $this->_backend->_getName() . " - " . $_message);
    }
}