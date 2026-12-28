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

use Aether\Http\Router\Controller\ControllerGateway;
use Aether\Http\Session\SessionHandler;
use Aether\Middleware\MiddlewareInterface;
use Aether\Middleware\Pipeline;
use Aether\Service\ServiceManager;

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
class Aether extends Kernel {


    /** @var MiddlewareInterface[] $_middlewares */
    public static array $_middlewares = [];


    /**
     * Aether core run function
     *
     * @return void
     */
    protected function _runCore(KernelStateEnum $_state) : void {
        $this->__init(KernelModeEnum::MODE_APP, $_state);

        # - Session
        SessionHandler::_load();

        # - Middlewares Pipeline
        Pipeline::_run(self::$_middlewares, function (){
            # - Router Gateway : deliver correct controller for each route
            ControllerGateway::_link();
        });
    }
}