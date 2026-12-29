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
use Aether\Modules\AetherCLI\Script\BaseScript;


class SourceCommand extends Command {

    /**
     * Class name comes from the location inside bin/scripts/, whatever the way the path was written
     *
     * @param string $_path
     *
     * @return string|null null if the script is outside bin/scripts/
     */
    private static function _getScriptClass(string $_path) : ?string {
        $scriptsRoot = realpath(_root("bin/scripts"));
        $scriptPath = realpath($_path);

        if ($scriptsRoot === false || $scriptPath === false)
            return null;

        $scriptsRoot = rtrim(str_replace("\\", "/", $scriptsRoot), "/") . "/";
        $scriptPath = str_replace("\\", "/", $scriptPath);

        if (!str_starts_with($scriptPath, $scriptsRoot))
            return null;

        $relative = preg_replace('/\.[^.]+$/', '', substr($scriptPath, strlen($scriptsRoot)));
        return "bin\\scripts\\" . str_replace("/", "\\", $relative);
    }

    public function __construct(array $_extra){
        parent::__construct(
            "source",
            [ "script", "db" ],
            $_extra,
            "./aether source:[script|db] {name}"
        );
    }

    public function _execute(?string $_prototype) : bool {
        if (is_null($_prototype))
            die(CliColorEnum::FG_RED->_paint("[SourceCommand] - Error - Missing prototype (script|db).") . PHP_EOL);

        if (count($this->_getExtra()) < 1)
            die(CliColorEnum::FG_RED->_paint("[SourceCommand] - Error - Missing source file.") . PHP_EOL);

        if ($_prototype === "script"){
            $script = $this->_getExtra()[0];

            if (!file_exists($script))
                die(CliColorEnum::FG_RED->_paint("[SourceCommand] - Error - Source file '{$script}' does not exists.") . PHP_EOL);

            if (strtolower(pathinfo($script, PATHINFO_EXTENSION)) !== 'php')
                die(CliColorEnum::FG_RED->_paint("[SourceCommand] - Error - Source file '{$script}' needs to be a php file.") . PHP_EOL);

            $fullClass = self::_getScriptClass($script);

            if (is_null($fullClass))
                die(CliColorEnum::FG_RED->_paint("[SourceCommand] - Error - Provided script must be located in bin/scripts/.") . PHP_EOL);

            require_once realpath($script);

            if (!class_exists($fullClass))
                die(CliColorEnum::FG_RED->_paint("[SourceCommand] - Error - Script class '{$fullClass}' not found. Check namespace/class name.") . PHP_EOL);

            if (!is_subclass_of($fullClass, BaseScript::class))
                die(CliColorEnum::FG_RED->_paint("[SourceCommand] - Error - Provided script must be an instance of AetherCLI/Script/BaseScript.") . PHP_EOL);

            $script = new $fullClass();

            if (!$script instanceof BaseScript)
                die(CliColorEnum::FG_RED->_paint("[SourceCommand] - Error - Provided script must be an instance of AetherCLI/Script/BaseScript."));

            $script->_onLoad();

            if (!$script->_onRun())
                $this->_error("[SourceCommand] - Error - _onRun() function contains error. You may fix it before running.");

            echo CliColorEnum::FG_BRIGHT_GREEN->_paint("[SourceCommand] - Successfully imported source file '{$fullClass}'.") . PHP_EOL;
        } else if ($_prototype === "db"){
            $jsondb_schema = $this->_getExtra()[0];

            $data = IOFile::_open(IOTypeEnum::JSON, $jsondb_schema)->_readDecoded();

            foreach ($data as $dbname => $data){
                $raw = "CREATE DATABASE IF NOT EXISTS `{$dbname}`; USE `{$dbname}`;";

                foreach ($data as $tablename => $tdata){
                    $raw .= "CREATE TABLE IF NOT EXISTS `{$tablename}` (";

                    foreach ($tdata as $column => $columndata){
                        $raw .= "`{$column}` {$columndata},";
                    }
                    $raw = substr($raw, 0, -1);
                    $raw .= ");";
                }
                Aether()->_db()->_mysql("mysql")->_raw($raw);

                echo CliColorEnum::FG_BRIGHT_GREEN->_paint("[SourceCommand] - Successfully imported database file '{$jsondb_schema}'.") . PHP_EOL;
            }
        }

        return true;
    }
}