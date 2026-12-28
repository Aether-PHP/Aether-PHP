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

namespace Aether\Balancer\Strategy;

use Aether\Balancer\Backend;
use Aether\Balancer\BackendPool;
use Aether\Balancer\ProxyForwarder;


abstract class AbstractBalancingStrategy implements BalancingStrategyInterface {

    /** @var BackendPool $_pool */
    private BackendPool $_pool;


    public function __construct(BackendPool $_pool){
        $this->_pool = $_pool;
    }

    /**
     * @return string
     */
    public function _getName() : string { return static::class; }

    /**
     * @return BackendPool
     */
    public function _getPool() : BackendPool { return $this->_pool; }

    /**
     * @return Backend
     */
    abstract public function _balance() : Backend;

    /**
     * @param Backend $_backend
     *
     * @return bool
     */
    public function _forward(Backend $_backend) : bool {
        return (new ProxyForwarder($_backend))->_send();
    }

}