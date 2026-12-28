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

use Aether\Cache\Adapter\CacheAdapterEnum;
use Aether\Cache\CacheFactory;


final class Backend {

    /** @var string $_name */
    private string $_name;

    /** @var string $_address */
    private string $_address;

    /** @var int $_port */
    private int $_port;

    /** @var int $_connections */
    private int $_connections;

    /** @var float $_weight */
    private float $_weight;


    public function __construct(string $_name, string $_address, int $_port, float $_weight = 0.0){
        $cache = CacheFactory::_get(CacheAdapterEnum::APCU);
        $this->_name = $_name;
        $this->_address = $_address;
        $this->_port = $_port;
        $this->_connections = $cache->_has($this->_getName()) ? $cache->_get($this->_getName())["connections"] : 0;
        $this->_weight = $_weight;
    }

    /**
     * @return string
     */
    public function _getName() : string { return $this->_name; }

    /**
     * @return string
     */
    public function _getAddress() : string { return $this->_address; }

    /**
     * @return int
     */
    public function _getPort() : int { return $this->_port; }

    /**
     * @return int
     */
    public function _getConnections() : int { return $this->_connections; }

    /**
     * @return void
     */
    public function _incrementConnections() : void { $this->_connections++; }

    /**
     * @return float
     */
    public function _getWeight() : float { return $this->_weight; }

    /**
     * @return void
     */
    public function _saveCache() : void {
        CacheFactory::_get(CacheAdapterEnum::APCU)->_set($this->_getName(), [
            "name" => $this->_getName(),
            "address" => $this->_getAddress(),
            "port" => $this->_getPort(),
            "connections" => $this->_getConnections(),
            "weight" => $this->_getWeight()
        ]);
    }
}