<?php
/**
 * PHP 8+ Compatible WoWonder Wrapper Class
 * This replaces legacy Mysql class with a safe stub.
 */

class MySQL_Maria
{
    protected $connection;

    public function __construct()
    {
        // Optional: add constructor logic if needed.
    }

    /**
     * Sets the SQL connection type for compatibility.
     * @param mysqli $sqlConnect
     * @return void
     */
    public function setSQLType($sqlConnect)
    {
        // This function exists for backward compatibility.
        // You can assign the connection to an internal property if needed:
        $this->connection = $sqlConnect;
    }

    // Optional: if WoWonder calls any of these (unlikely), you can add dummy methods
    public function query($sql)
    {
        if (!$this->connection) return false;
        return mysqli_query($this->connection, $sql);
    }

    public function escape($string)
    {
        if (!$this->connection) return $string;
        return mysqli_real_escape_string($this->connection, $string);
    }

    // Add other wrappers if WoWonder needs them.
}
