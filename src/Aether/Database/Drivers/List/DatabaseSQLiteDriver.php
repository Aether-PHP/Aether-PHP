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

namespace Aether\Database\Drivers\List;

use Aether\Database\Drivers\DatabaseDriver;
use Aether\Database\Drivers\DatabaseDriverEnum;
use Aether\Exception\DatabaseConnectionException;
use PDO;


final class DatabaseSQLiteDriver extends DatabaseDriver {

    public function __construct(){
        parent::__construct(DatabaseDriverEnum::SQLITE);
    }

    /**
     * @return DatabaseDriver
     * @throws DatabaseConnectionException
     */
    public function _connect(): self {
        $path = $this->_getDatabasePath();

        try {
            $this->_conn = new PDO("sqlite:{$path}", null, null, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false
            ]);
        } catch (\PDOException $_e) {
            throw new DatabaseConnectionException("SQLite connection failed : " . $_e->getMessage(), (int) $_e->getCode(), $_e);
        }

        return $this;
    }

    /**
     * @param string $path
     *
     * @return DatabaseSQLiteDriver
     */
    public function _database(string $path) : self {
        parent::_database($path);
        $this->_connect();
        return $this;
    }

    /**
     * @return string
     */
    private function _getDatabasePath() : string {
        $path = $this->_database;


        if ($path !== ':memory:'){
            $dir = Aether()->_io()->_folder(dirname($path));

            if (!$dir->_exist())
                $dir->_create();
        }

        return $path;
    }

    /**
     * @param string $_string
     *
     * @return string
     */
    public function _escape(string $_string) : string { return '"' . str_replace('"', '""', $_string) . '"'; }

    /**
     * @return array
     */
    public function _dump() : array { return []; }

}