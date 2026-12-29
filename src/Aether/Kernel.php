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

use Aether\Config\ProjectConfig;
use Aether\Service\ServiceManager;


abstract class Kernel {

    /** @var KernelModeEnum $_mode */
    public static KernelModeEnum $_mode;

    /** @var KernelStateEnum $_state */
    public static KernelStateEnum $_state;

    /** @var ServiceManager $_services */
    private static ServiceManager $_services;

    /**
     * Aether core init function
     *
     * @return void
     */
    protected function __init(KernelModeEnum $_mode, KernelStateEnum $_state) : void {
        self::$_mode = $_mode;
        self::$_state = $_state;

        # - Fresh services for each run : nothing leaks between two requests of a persistent worker
        self::$_services = new ServiceManager();

        # - Dev Env-related
        if (self::$_state === KernelStateEnum::STATE_DEV_ENV){
            error_reporting(E_ALL);
            ini_set('display_errors', 1);
        }

        # - Core helpers
        include_once __DIR__ . "/Utils/CoreHelperFunctions.php";

        # - .Env File load
        ProjectConfig::_load();
    }

    /**
     * @return ServiceManager
     */
    public static function _getServices() : ServiceManager { return self::$_services ??= new ServiceManager(); }
}