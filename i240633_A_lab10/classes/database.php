<?php
/*
 * Database.php
 * Handles all database connection operations
 * Uses Singleton pattern to ensure only one connection exists
 */

require_once __DIR__ . '/../config.php';

class Database {
    
    // Private instance variable (Singleton pattern)
    private static $instance = null;
    
    // Connection variable
    private $conn;

    /*
     * Constructor — establishes connection to SQL Server
     * Private to prevent direct instantiation
     */
    private function __construct() {
        $connectionOptions = array(
            "Database" => DB_NAME,
            "Uid"      => "",
            "PWD"      => "",
            "TrustServerCertificate" => true,
            "Driver"   => DB_DRIVER
        );

        // Attempt connection
        $this->conn = sqlsrv_connect(DB_SERVER, $connectionOptions);

        // Check if connection failed
        if ($this->conn === false) {
            die("Connection Failed: " . print_r(sqlsrv_errors(), true));
        }
    }

    /*
     * getInstance()
     * Returns the single instance of Database (Singleton)
     * Creates it if it doesn't exist yet
     */
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new Database();
        }
        return self::$instance;
    }

    /*
     * getConnection()
     * Returns the active connection resource
     */
    public function getConnection() {
        return $this->conn;
    }

    /*
     * closeConnection()
     * Closes the active SQL Server connection
     */
    public function closeConnection() {
        if ($this->conn) {
            sqlsrv_close($this->conn);
            $this->conn = null;
            self::$instance = null;
        }
    }

    /*
     * executeQuery($sql)
     * Executes a given SQL query and returns the result
     * @param string $sql - the SQL query to execute
     */
    public function executeQuery($sql) {
        $stmt = sqlsrv_query($this->conn, $sql);
        if ($stmt === false) {
            die("Query Failed: " . print_r(sqlsrv_errors(), true));
        }
        return $stmt;
    }

    /*
     * fetchAll($stmt)
     * Fetches all rows from a query result as associative array
     * @param resource $stmt - the executed statement
     */
    public function fetchAll($stmt) {
        $results = array();
        while ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
            $results[] = $row;
        }
        return $results;
    }

    /*
     * getTables()
     * Returns list of all user tables in the database
     */
    public function getTables() {
        $sql = "SELECT TABLE_NAME FROM INFORMATION_SCHEMA.TABLES 
                WHERE TABLE_TYPE = 'BASE TABLE'";
        $stmt = $this->executeQuery($sql);
        return $this->fetchAll($stmt);
    }
}
?>