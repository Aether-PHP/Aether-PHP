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

namespace Aether\Http;


final class HttpFile {

    /** @var int|float $_maxSize */
    private int $_maxSize = 1024 * 1024 * 2;

    /** @var array $_allowedExtensions */
    private array $_allowedExtensions;

    /** @var array $_allowedMimeTypes */
    private array $_allowedMimeTypes;

    /** @var array $_fileData */
    private array $_fileData;


    public function __construct(string $_key, array $_allowedExtensions, array $_allowedMimeTypes, int $_maxSize = -1){
        if (isset($_FILES[$_key])){
            if ($_FILES[$_key]["error"] === UPLOAD_ERR_OK)
                $this->_fileData = $_FILES[$_key];
            else
                $this->_fileData = [];
        } else {
            $this->_fileData = [];
        }

        $this->_allowedExtensions = $_allowedExtensions;
        $this->_allowedMimeTypes = $_allowedMimeTypes;
        if ($_maxSize != -1) $this->_maxSize = $_maxSize;
    }

    /**
     * Check the file's real extension (pathinfo)
     *
     * @return bool
     */
    public function _checkExtensions() : bool {
        if ($this->_fileData === [] || $this->_allowedExtensions === [])
            return false;

        $extension = strtolower(pathinfo($this->_fileData["name"], PATHINFO_EXTENSION));
        return in_array($extension, array_map(strtolower(...), $this->_allowedExtensions), true);
    }

    /**
     * Check the file's real mime type, detected from its content (the one sent by the client is ignored)
     *
     * @return bool
     */
    public function _checkMimeTypes() : bool {
        if ($this->_fileData === [] || $this->_allowedMimeTypes === [])
            return false;

        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($this->_fileData["tmp_name"]);
        return $mime !== false && in_array($mime, $this->_allowedMimeTypes, true);
    }

    /**
     * Check if the file is not bigger than the accepted max size
     *
     * @return bool
     */
    public function _checkSize() : bool {
        if ($this->_fileData === [])
            return false;

        return $this->_fileData["size"] <= $this->_maxSize;
    }

    /**
     * Move the temp file to a real location, only if extension, mime type and size are all valid.
     * -> The file is never loaded in memory, and can only be saved once.
     *
     * @param string $_path
     * @param bool $_override
     *
     * @return bool
     */
    public function _save(string $_path, bool $_override = false) : bool {
        if (!$this->_checkExtensions() || !$this->_checkMimeTypes() || !$this->_checkSize())
            return false;

        if (!$_override && file_exists($_path))
            return false;

        if (!move_uploaded_file($this->_fileData["tmp_name"], $_path))
            return false;

        # - The temp file does not exist anymore : next checks must fail properly
        $this->_fileData = [];
        return true;
    }

    /**
     * @return string
     */
    public function _genRandomName() : string {
        return bin2hex(openssl_random_pseudo_bytes(16));
    }

}