<?php
// classes/Database.php
// Purpose: Handles all database connections and queries using PDO.

class Database {
    // --- Database Connection Properties ---
    private $host = DB_HOST;
    private $user = DB_USER;
    private $pass = DB_PASS;
    private $dbname = DB_NAME;
    private $charset = 'utf8mb4'; // Added for proper character encoding

    private $pdo;
    private $stmt;
    private $error;

    // --- Constructor: Establishes the Database Connection ---
    public function __construct() {
        // Updated DSN to include charset
        $dsn = "mysql:host={$this->host};dbname={$this->dbname};charset={$this->charset}";
        $options = [
            PDO::ATTR_PERSISTENT => true, // Persistent connection
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, // Throw exceptions on errors
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, // Fetch as associative array
        ];

        try {
            $this->pdo = new PDO($dsn, $this->user, $this->pass, $options);
        } catch (PDOException $e) {
            $this->error = $e->getMessage();
            // Die gracefully without exposing detailed error messages in a production environment.
            die('Database Connection Failed: ' . $this->error);
        }
    }

    // --- Prepare SQL Query ---
    public function query($sql) {
        $this->stmt = $this->pdo->prepare($sql);
    }

    // --- Bind Values to Prepared Statement ---
    public function bind($param, $value, $type = null) {
        if (is_null($type)) {
            switch (true) {
                case is_int($value):
                    $type = PDO::PARAM_INT;
                    break;
                case is_bool($value):
                    $type = PDO::PARAM_BOOL;
                    break;
                case is_null($value):
                    $type = PDO::PARAM_NULL;
                    break;
                default:
                    $type = PDO::PARAM_STR;
            }
        }
        $this->stmt->bindValue($param, $value, $type);
    }

    // --- Execute the Prepared Statement ---
    public function execute() {
        try {
            return $this->stmt->execute();
        } catch (PDOException $e) {
            $this->error = $e->getMessage();
            // In a real application, you would log this error instead of echoing.
            // Returning false allows the calling code to handle the failure.
            return false;
        }
    }

    // --- Get Result Set as an Array of Associative Arrays ---
    public function resultSet() {
        $this->execute();
        return $this->stmt->fetchAll();
    }

    // --- Get Single Record as an Associative Array ---
    public function single() {
        $this->execute();
        return $this->stmt->fetch();
    }

    // --- Get Row Count ---
    public function rowCount() {
        return $this->stmt->rowCount();
    }

    // --- Get the ID of the Last Inserted Row ---
    public function lastInsertId() {
        return $this->pdo->lastInsertId();
    }
}
?>
