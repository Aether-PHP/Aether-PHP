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


final class DatabaseMySQLDriver extends DatabaseDriver {


    public function __construct(){
        parent::__construct(DatabaseDriverEnum::MYSQL);
    }

    /**
     * @return DatabaseDriver
     * @throws DatabaseConnectionException
     */
    public function _connect() : self {
        try {
            $this->_conn = new PDO("mysql:dbname={$this->_database};host={$this->_getHost()}", $this->_getIds()->_getLogin(), $this->_getIds()->_getPasskey(), [
                PDO::ATTR_PERSISTENT => true,
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
            ]);
        } catch (\PDOException $_e) {
            throw new DatabaseConnectionException("MySQL connection failed : " . $_e->getMessage(), (int) $_e->getCode(), $_e);
        }
        return $this;
    }


    /**
     * @param string $database
     *
     * @return DatabaseMySQLDriver
     */
    public function _database(string $database) : self {
        parent::_database($database);
        $this->_connect();
        return $this;
    }

    /**
     * @param string $_string
     *
     * @return string
     */
    public function _escape(string $_string) : string { return '`' . str_replace('`', '``', $_string) . '`'; }


    /**
     * @return array
     */
    public function _dump() : array { return []; }
}