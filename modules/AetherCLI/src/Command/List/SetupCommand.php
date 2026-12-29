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

namespace Aether\Modules\AetherCLI\Command\List;

use Aether\IO\IOFile;
use Aether\IO\IOTypeEnum;
use Aether\Modules\AetherCLI\Cli\CliColorEnum;
use Aether\Modules\AetherCLI\Command\Command;


class SetupCommand extends Command {

    /**
     * @param string $_line
     *
     * @return bool
     */
    private static function _isSafeLine(string $_line) : bool {
        $line = trim($_line);
        if ($line === "")
            return false;

        # - Block classic shell injection chars
        if (preg_match('/[;&|`$<>\\r\\n]/', $line))
            return false;

        return true;
    }

    /**
     * Run AetherCLI in a new process, without any shell. Its output is displayed as is.
     *
     * @param string $_line
     *
     * @return bool
     */
    private static function _runLine(string $_line) : bool {
        $args = array_filter(str_getcsv($_line, " ", '"', ""), fn(?string $_arg) : bool => (string) $_arg !== "");

        # - Same php.ini as the current process, otherwise extensions (APCu) could be missing
        $ini = php_ini_loaded_file();
        $php = $ini === false ? [ PHP_BINARY ] : [ PHP_BINARY, "-c", $ini ];
        $process = proc_open([ ...$php, _root("bin/aether"), ...array_values($args) ], [ STDIN, STDOUT, STDERR ], $pipes);

        return $process !== false && proc_close($process) === 0;
    }

    public function __construct(array $_extra){
        parent::__construct(
            "setup",
            [ "dev", "prod" ],
            $_extra,
            "./aether setup | ./aether setup:dev|prod"
        );
    }

    public function _execute(?string $_prototype) : bool {
        $ext = "";

        if ($_prototype === "dev" || $_prototype === "prod")
            $ext = '.' . $_prototype;

        if (!file_exists("./Aetherfile" . $ext))
            die(CliColorEnum::FG_RED->_paint("[SetupCommand] - Error - Aetherfile{$ext} not found.") . PHP_EOL);

        $lines = IOFile::_open(IOTypeEnum::OTHER, "./Aetherfile" . $ext)->_readLines();

        foreach ($lines as $line){
            $line = trim($line);

            if ($line === "")
                continue;

            if (str_starts_with($line, "#") || str_starts_with($line, "//"))
                continue;

            if (!self::_isSafeLine($line))
                die(CliColorEnum::FG_RED->_paint("[SetupCommand] - Error - Unsafe command detected in Aetherfile{$ext}.") . PHP_EOL);

            # - We keep it simple: setup file executes only AetherCLI commands (no shell features)
            if (!self::_runLine($line))
                return false;
        }

        echo CliColorEnum::FG_BRIGHT_GREEN->_paint("[SetupCommand] - Aetherfile{$ext} has been successfuly setup.") . PHP_EOL;
        return true;
    }
}