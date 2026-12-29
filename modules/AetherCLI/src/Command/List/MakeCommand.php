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


class MakeCommand extends Command {

    public function __construct(array $_extra){
        parent::__construct(
            "make",
            [ "controller", "file", "folder" ],
            $_extra,
            "./aether make:[controller|file|folder] {name}"
        );
    }

    public function _execute(?string $_prototype) : bool {
        if (is_null($_prototype))
            die(CliColorEnum::FG_RED->_paint("[MakeCommand] - Error - Missing argument(s).") . PHP_EOL);

        # - Controller prototype
        if ($_prototype === "controller"){
            if ($this->_getExtra() === [])
                die(CliColorEnum::FG_RED->_paint("[MakeCommand:Controller] - Error - Missing controller name.") . PHP_EOL);

            $path = $this->_getExtra()[0];

            # - Only these two folders are scanned by the router
            if (!preg_match('/^(Api\/)?([A-Za-z_][A-Za-z0-9_]*)$/D', $path, $matches))
                $this->_error("[MakeCommand:Controller] - Error - Invalid name. Expected {Name} or Api/{Name}.");

            $name = $matches[2];
            $namespace = $matches[1] === "" ? "App\\Controller" : "App\\Controller\\Api";
            $file = _root("app/App/Controller/{$path}Controller.php");

            if (file_exists($file))
                $this->_error("[MakeCommand:Controller] - Error - Controller '{$path}' already exists.");

            $baseControllerContent = <<<'PHP'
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
             *                 The divine secure, lightweight PHP framework
             *                  < 1 Mo • Zero dependencies • Pure PHP 8.3+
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
            
            namespace {{NAMESPACE}};
            
            use Aether\Http\Router\Controller\Controller;
            use Aether\Http\Router\Route\Route;
            
            
            class {{CLASSNAME}} extends Controller {
            
                #[Route( 'GET', '/{{ROUTE}}' )]
                public function {{FUNCNAME}}(){
                    echo "{{CLASSNAME}} route created.";
                }
            
            }
            PHP;

            $baseControllerContent = str_replace("{{NAMESPACE}}", $namespace, $baseControllerContent);
            $baseControllerContent = str_replace("{{CLASSNAME}}", $name . "Controller", $baseControllerContent);
            $baseControllerContent = str_replace("{{FUNCNAME}}", strtolower($name), $baseControllerContent);
            $baseControllerContent = str_replace("{{ROUTE}}", strtolower($path), $baseControllerContent);


            if (is_null(IOFile::_open(IOTypeEnum::PHP, $file)->_write($baseControllerContent)))
                $this->_error("[MakeCommand:Controller] - Error - Could not create the controller.");

            echo CliColorEnum::FG_BRIGHT_GREEN->_paint("[MakeCommand:Controller] - Successfully created controller '{$name}'." . PHP_EOL);
            return true;
        } else if ($_prototype === "file"){
            if ($this->_getExtra() === [])
                $this->_error("[MakeCommand:File] - Error - Missing file name.");

            $path = $this->_getExtra()[0];

            if (file_exists($path))
                $this->_error("[MakeCommand:File] - Error - File already exists.");

            if (is_null(Aether()->_io()->_file($path, IOTypeEnum::OTHER)->_write('')))
                $this->_error("[MakeCommand:File] - Error - Could not create the file. The path is probably wrong or folders are missing.");

            echo CliColorEnum::FG_BRIGHT_GREEN->_paint("[MakeCommand:File] - Successfully created file '{$path}'." . PHP_EOL);
            return true;

        }  else if ($_prototype === "folder"){
            if ($this->_getExtra() === [])
                $this->_error("[MakeCommand:Folder] - Error - Missing folder name.");

            $path = $this->_getExtra()[0];

            $folder = Aether()->_io()->_folder($path);

            if ($folder->_exist())
                $this->_error("[MakeCommand:Folder] - Error - Folder already exists.");

            $folder->_create();
            echo CliColorEnum::FG_BRIGHT_GREEN->_paint("[MakeCommand:Folder] - Successfully created folder '{$path}'." . PHP_EOL);
            return true;
        }
        return false;
    }
}