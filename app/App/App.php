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

namespace App;

use Aether\Aether;
use Aether\KernelStateEnum;
use Aether\Modules\ModuleFactory;

use Aether\Middleware\Stack\CspMiddleware;
use Aether\Middleware\Stack\CsrfMiddleware;
use Aether\Middleware\Stack\HttpFilteringMiddleware;
use Aether\Middleware\Stack\MaintenanceMiddleware;
use Aether\Middleware\Stack\RatelimitMiddleware;
use Aether\Middleware\Stack\SecurityHeadersMiddleware;


/**
 * @class App
 */
class App extends Aether {


    public function _run() : void {

        # - Middlewares load
        $this->_middlewares = [
            SecurityHeadersMiddleware::class,
            CspMiddleware::class,
            MaintenanceMiddleware::class,
            RatelimitMiddleware::class,
            HttpFilteringMiddleware::class,
            CsrfMiddleware::class
        ];

        # - Modules load
        ModuleFactory::_load([  ]);

        $this->_runCore(KernelStateEnum::STATE_DEV_ENV);
    }
}