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


final class BackendPool {

    /** @var Backend[] $_pool */
    private array $_pool = [];

    public function __construct(array $_pool = []) {
        foreach ($_pool as $backend) {
            if (isset($backend["name"]) && isset($backend["address"]) && isset($backend["port"])) {
                $this->_pool[$backend["name"]] = new Backend($backend["name"], $backend["address"], $backend["port"]);
            }
        }
    }

    /**
     * @param string $_name
     *
     * @return Backend|false
     */
    public function _get(string $_name) :  Backend|false {
        if (!isset($this->_pool[$_name]))
            return false;

        return $this->_pool[$_name];
    }

    /**
     * @return array
     */
    public function getPool() : array { return $this->_pool; }


    /**
     * @param callable $_func
     *
     * @return void
     */
    public function _map(callable $_func) : void {
        foreach ($this->getPool() as $name => $backend){
            $_func($backend);
        }
    }
}