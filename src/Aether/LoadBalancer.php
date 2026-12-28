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

namespace Aether;

use Aether\Balancer\BackendPool;
use Aether\Balancer\Strategy\BalancingStrategyInterface;


/*
 * Pure PHP 8.3+ framework built from scratch.
 *
 * Wanted a lightweight and fast alternative to other useless-as-hell and huge frameworks.
 * Easy to incorporate in SaaS, Webapps, REST APIs...
 * -> https://aetherphp.net
 *
 * Made by : Dawnless (Alexandre VOISIN)
 * → https://www.linkedin.com/in/alexvsn/
 * → https://dawnless.me
 */
class LoadBalancer extends Kernel {

    /** @var BackendPool $_pool */
    public static BackendPool $_pool;

    /** @var string $_strategy */
    private static string $_strategy;


    /**
     * @param string $_strategy
     *
     * @return void
     */
    public function _strategy(string $_strategy) : void {
        self::$_strategy ??= $_strategy;
    }

    /**
     * @param array $_backends
     *
     * @return void
     */
    public function _backends(array $_backends) : void {
        self::$_pool ??= new BackendPool($_backends);
    }

    /**
     * Load Balancer core run function
     *
     * @return void
     */
    protected function _runCore(KernelStateEnum $_state) : void {
        $this->__init(KernelModeEnum::MODE_LOADBALANCER, $_state);

        $supposedStrategy = new self::$_strategy(self::$_pool);
        if (!$supposedStrategy instanceof BalancingStrategyInterface)
            return;

        $backend = $supposedStrategy->_balance();

        # - Nothing must be printed after a successful forward : extra bytes would corrupt the next response (keep-alive)
        if (!$supposedStrategy->_forward($backend)){
            $code = http_response_code();
            Aether()->_http()->_response()->_html("<h1>{$code}</h1>", $code)->_send();
        }
    }

}