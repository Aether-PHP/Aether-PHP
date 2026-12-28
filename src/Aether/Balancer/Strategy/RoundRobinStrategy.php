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
use Aether\Cache\Adapter\CacheAdapterEnum;
use Aether\Cache\CacheFactory;


class RoundRobinStrategy extends AbstractBalancingStrategy {

    public function __construct(BackendPool $_pool){
        parent::__construct($_pool);
    }


    /**
     * @return Backend
     */
    public function _balance() : Backend {
        $cache = CacheFactory::_get(CacheAdapterEnum::APCU);

        $backends = array_values($this->_getPool()->getPool());
        $count = count($backends);

        if ($count === 0)
            throw new \RuntimeException("[LoadBalancer] - ERROR - Backend pool is empty.");

        # - Modulo keeps the index valid even if the pool has shrunk since last request
        $index = $cache->_get("lb://roundrobin", 0) % $count;
        $cache->_set("lb://roundrobin", ($index + 1) % $count);

        return $backends[$index];
    }
}