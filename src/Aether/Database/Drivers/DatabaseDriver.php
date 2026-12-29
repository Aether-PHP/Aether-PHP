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

namespace Aether\Database\Drivers;

use Aether\Config\ProjectConfig;
use Aether\Utils\IdsMap;
use PDO;


abstract class DatabaseDriver implements DatabaseConnectable {

    /** @var string $_database */
    protected string $_database;

    /** @var DatabaseDriverEnum $_driver */
    protected DatabaseDriverEnum $_driver;

    /** @var PDO $_conn : opened by _connect() */
    protected PDO $_conn;

    public function __construct(DatabaseDriverEnum $driver){
        $this->_driver = $driver;
    }

    /**
     * @param string $database
     *
     * @return DatabaseDriver
     */
    public function _database(string $database) : self {
        $this->_database = $database;
        return $this;
    }

    /**
     * @return IdsMap
     */
    protected function _getIds() : IdsMap {
        return new IdsMap(ProjectConfig::_get("DATABASE_USERNAME"), ProjectConfig::_get("DATABASE_PASSWORD"));
    }

    /**
     * @return string
     */
    protected function _getHost() : string {
        return ProjectConfig::_get("DATABASE_ADDRESS");
    }

    /**
     * @return mixed
     */
    abstract public function _connect() : DatabaseDriver;


    /**
     * @param string $query
     * @param array $params
     *
     * @return mixed
     */
    public function _query(string $query, array $params) : mixed {
        $stmt = $this->_conn->prepare($query);

        foreach ($params as $key => $value){
            $paramKey = str_starts_with($key, ':') ? $key : ':' . $key;
            $stmt->bindValue($paramKey, $value, $this->_detectPdoType($value));
        }

        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * @param mixed $value
     *
     * @return int
     */
    private function _detectPdoType(mixed $value) : int {
        return match (true){
            is_int($value) => PDO::PARAM_INT,
            is_bool($value) => PDO::PARAM_BOOL,
            is_null($value) => PDO::PARAM_NULL,
            default => PDO::PARAM_STR,
        };
    }

    /**
     * @param string $_string
     *
     * @return string
     */
    abstract public function _escape(string $_string) : string;


    /**
     * @return array
     */
    abstract public function _dump() : array;

}