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

namespace Aether\Database;

use Aether\Database\Drivers\DatabaseDriver;
use Aether\Exception\DatabaseQueryException;

abstract class QueryBuilder {

    /** @var string|null $_type : select, insert, update, delete, drop, exist or count */
    private ?string $_type = null;

    /** @var string $_database */
    private string $_database;

    /** @var ?string $_table */
    private ?string $_table = null;

    /** @var array $_rows */
    private array $_rows = [];

    /** @var array $_wheres */
    private array $_wheres = [];

    /** @var array $_inserts */
    private array $_inserts = [];

    /** @var array $_sets */
    private array $_sets = [];

    /** @var array $_joins */
    private array $_joins = [];

    /** @var string $_countCol */
    private string $_countCol = "*";

    /** @var ?string $_orderBy */
    private ?string $_orderBy = null;

    /** @var string $_orderByOrd */
    private string $_orderByOrd = "";

    /** @var ?int $_limit */
    private ?int $_limit = null;

    /** @var DatabaseDriver $_driver */
    protected DatabaseDriver $_driver;

    public function __construct(string $_database, DatabaseDriver $_driver){
        $this->_database = $_database;
        $this->_driver = $_driver->_database($_database);
    }

    /**
     * @param string $_table
     * @return self
     */
    public function _table(string $_table) : QueryBuilder {
        $this->_table = $_table;
        return $this;
    }

    /**
     * @param string|array ...$_rows
     *
     * @return self
     * @throws DatabaseQueryException
     */
    public function _select(string|array ...$_rows) : QueryBuilder {
        $this->_setType("select");
        $this->_rows = is_array($_rows[0] ?? null) ? $_rows[0] : $_rows;
        return $this;
    }

    /**
     * @param string $_key
     * @param mixed $_value
     *
     * @return self
     */
    public function _where(string $_key, mixed $_value) : QueryBuilder {
        $this->_wheres[$_key] = $_value;
        return $this;
    }

    /**
     * @param string $_key
     * @param mixed $_value
     *
     * @return self
     * @throws DatabaseQueryException
     */
    public function _insert(string $_key, mixed $_value) : QueryBuilder {
        $this->_setType("insert");
        $this->_inserts[$_key] = $_value;
        return $this;
    }

    /**
     * @param string $_key
     * @param mixed $_value
     *
     * @return self
     * @throws DatabaseQueryException
     */
    public function _set(string $_key, mixed $_value) : QueryBuilder {
        $this->_setType("update");
        $this->_sets[$_key] = $_value;
        return $this;
    }

    /**
     * @param string $_table
     * @param string $_on
     *
     * @return self
     */
    public function _join(string $_table, string $_on) : QueryBuilder {
        $this->_joins[] = [
            'table' => $_table,
            'on' => $_on
        ];
        return $this;
    }

    /**
     * @return self
     * @throws DatabaseQueryException
     */
    public function _update() : QueryBuilder { return $this->_setType("update"); }

    /**
     * @return self
     * @throws DatabaseQueryException
     */
    public function _exist() : QueryBuilder { return $this->_setType("exist"); }

    /**
     * @return self
     * @throws DatabaseQueryException
     */
    public function _delete() : QueryBuilder { return $this->_setType("delete"); }

    /**
     * @return self
     * @throws DatabaseQueryException
     */
    public function _drop() : QueryBuilder { return $this->_setType("drop"); }

    /**
     * @param string $_col
     *
     * @return self
     * @throws DatabaseQueryException
     */
    public function _count(string $_col = "*") : QueryBuilder {
        $this->_setType("count");
        $this->_countCol = $_col;
        return $this;
    }

    /**
     * @param string $_field
     * @param string $_order
     *
     * @return self
     * @throws DatabaseQueryException
     */
    public function _orderBy(string $_field, string $_order = "ASC") : QueryBuilder {
        $order = strtoupper($_order);

        if (!in_array($order, [ "ASC", "DESC" ], true))
            $this->_fail("invalid order '{$_order}', ASC or DESC expected");

        $this->_orderBy = $_field;
        $this->_orderByOrd = $order;
        return $this;
    }

    /**
     * @param int $_limit
     *
     * @return self
     */
    public function _limit(int $_limit) : QueryBuilder {
        $this->_limit = $_limit;
        return $this;
    }

    /**
     * Run the query. The builder is always reset afterwards, even if the query fails.
     *
     * @return mixed
     * @throws DatabaseQueryException
     */
    public function _send() : mixed {
        try {
            $this->_checkClauses();

            [$query, $params] = match ($this->_type){
                "select" => $this->_buildSelect(),
                "insert" => $this->_buildInsert(),
                "update" => $this->_buildUpdate(),
                "delete" => $this->_buildFiltered("DELETE FROM {$this->_table}"),
                "drop" => [ "DROP TABLE {$this->_table}", [] ],
                "exist" => $this->_buildFiltered("SELECT 1 FROM {$this->_table}", " LIMIT 1"),
                "count" => $this->_buildFiltered("SELECT COUNT({$this->_countCol}) as _count FROM {$this->_table}"),
            };

            $result = $this->_driver->_query($query, $params);

            return match ($this->_type){
                "exist" => !empty($result),
                "count" => (int) ($result[0]['_count'] ?? 0),
                default => $result
            };
        } finally {
            $this->_reset();
        }
    }

    /**
     * @param string $_type
     *
     * @return self
     * @throws DatabaseQueryException
     */
    private function _setType(string $_type) : QueryBuilder {
        if ($this->_type !== null && $this->_type !== $_type)
            $this->_fail("a '{$this->_type}' query can not become a '{$_type}' query");

        $this->_type = $_type;
        return $this;
    }

    /**
     * Refuse incomplete queries, and clauses that the query type would ignore
     *
     * @return void
     * @throws DatabaseQueryException
     */
    private function _checkClauses() : void {
        if ($this->_type === null)
            $this->_fail("no operation provided (_select, _insert, _set, _delete...)");

        if ($this->_table === null)
            $this->_fail("no table provided");

        $this->_checkIdentifier($this->_table);

        if ($this->_wheres !== [] && in_array($this->_type, [ "insert", "drop" ], true))
            $this->_fail("_where() can not be used with a '{$this->_type}' query");

        if ($this->_type !== "select" && ($this->_joins !== [] || $this->_orderBy !== null || $this->_limit !== null))
            $this->_fail("_join(), _orderBy() and _limit() can not be used with a '{$this->_type}' query");

        if ($this->_type === "select" && $this->_rows === [])
            $this->_fail("no column to select");

        if ($this->_type === "update" && $this->_sets === [])
            $this->_fail("no column to update");

        if ($this->_type === "count" && $this->_countCol !== "*")
            $this->_checkIdentifier($this->_countCol);
    }

    /**
     * @return array [ query, params ]
     * @throws DatabaseQueryException
     */
    private function _buildSelect() : array {
        $query = "SELECT " . implode(", ", $this->_rows) . " FROM {$this->_table}";

        # - JOINs
        foreach ($this->_joins as $join){
            $this->_checkIdentifier($join['table']);

            if (!self::_isSafeJoinClause($join['on']))
                $this->_fail("unsafe join clause '{$join['on']}'");

            $query .= " INNER JOIN {$join['table']} ON {$join['on']}";
        }

        # - ORDERBY
        $suffix = "";
        if ($this->_orderBy !== null){
            $this->_checkIdentifier($this->_orderBy);
            $suffix .= " ORDER BY {$this->_orderBy} {$this->_orderByOrd}";
        }

        # - LIMIT
        if ($this->_limit !== null)
            $suffix .= " LIMIT {$this->_limit}";

        return $this->_buildFiltered($query, $suffix);
    }

    /**
     * @return array [ query, params ]
     * @throws DatabaseQueryException
     */
    private function _buildInsert() : array {
        $placeholders = [];
        $params = [];

        foreach ($this->_inserts as $key => $val){
            $this->_checkIdentifier($key);
            $ph = $this->_placeholder($key);
            $placeholders[] = ":{$ph}";
            $params[$ph] = $val;
        }

        $columns = implode(", ", array_keys($this->_inserts));
        return [ "INSERT INTO {$this->_table} ({$columns}) VALUES (" . implode(", ", $placeholders) . ")", $params ];
    }

    /**
     * @return array [ query, params ]
     * @throws DatabaseQueryException
     */
    private function _buildUpdate() : array {
        $sets = [];
        $params = [];

        foreach ($this->_sets as $key => $val){
            $this->_checkIdentifier($key);
            $ph = "set_" . $this->_placeholder($key);
            $sets[] = "{$key} = :{$ph}";
            $params[$ph] = $val;
        }

        [$query, $whereParams] = $this->_buildFiltered("UPDATE {$this->_table} SET " . implode(", ", $sets));
        return [ $query, $params + $whereParams ];
    }

    /**
     * Add the WHERE clause to a query
     *
     * @param string $_query
     * @param string $_suffix
     *
     * @return array [ query, params ]
     * @throws DatabaseQueryException
     */
    private function _buildFiltered(string $_query, string $_suffix = "") : array {
        $wheres = [];
        $params = [];

        foreach ($this->_wheres as $key => $val){
            # - Never skip an invalid column : an UPDATE or a DELETE would then affect every row
            $this->_checkIdentifier($key);
            $ph = $this->_placeholder($key);
            $wheres[] = "{$key} = :{$ph}";
            $params[$ph] = $val;
        }

        $clause = $wheres !== [] ? " WHERE " . implode(" AND ", $wheres) : "";
        return [ $_query . $clause . $_suffix, $params ];
    }

    /**
     * Sanitize a column name to a valid PDO named placeholder
     *
     * @param string $_key
     *
     * @return string
     */
    private function _placeholder(string $_key) : string {
        return str_replace(['.', ' '], ['_', '_'], $_key);
    }

    /**
     * @param string|int $_identifier PHP turns numeric array keys into integers
     *
     * @return void
     * @throws DatabaseQueryException
     */
    private function _checkIdentifier(string|int $_identifier) : void {
        if (!self::_isSafeIdentifier((string) $_identifier))
            $this->_fail("unsafe identifier '{$_identifier}'");
    }

    /**
     * @param string $_identifier
     *
     * @return bool
     */
    private static function _isSafeIdentifier(string $_identifier) : bool {
        $id = trim($_identifier);
        if ($id === "")
            return false;

        # - Allow: table, table alias, db.table, table.col, col, col alias
        # - Block: quotes, parenthesis, semicolons, operators etc.
        return preg_match('/^[a-zA-Z0-9_\\.]+(\\s+[a-zA-Z0-9_]+)?$/', $id) === 1;
    }

    /**
     * @param string $_clause
     *
     * @return bool
     */
    private static function _isSafeJoinClause(string $_clause) : bool {
        $clause = trim($_clause);
        if ($clause === "")
            return false;

        # - Very strict: only identifiers, dots, spaces and equality
        # - ex: users.id = profiles.user_id
        return preg_match('/^[a-zA-Z0-9_\\.\\s=]+$/', $clause) === 1;
    }

    /**
     * @param string $_reason
     *
     * @return never
     * @throws DatabaseQueryException
     */
    private function _fail(string $_reason) : never {
        $this->_reset();
        throw new DatabaseQueryException("[QueryBuilder] - ERROR - {$_reason}.");
    }

    /**
     * The table is kept, so that a builder can be reused on the same table
     *
     * @return void
     */
    private function _reset() : void {
        $this->_type = null;
        $this->_rows = [];
        $this->_wheres = [];
        $this->_inserts = [];
        $this->_sets = [];
        $this->_joins = [];
        $this->_countCol = "*";
        $this->_orderBy = null;
        $this->_orderByOrd = "";
        $this->_limit = null;
    }
}
