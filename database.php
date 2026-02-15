<?php
/**
 * Database Connection Class
 * PDO connection with error handling
 */

class Database {
    // Database credentials
    private $host = "localhost";
    private $db_name = "realestate_management";
    private $username = "root";
    private $password = "";
    private $conn;
    private $error;

    /**
     * Get database connection
     * @return PDO|null
     */
    public function getConnection() {
        $this->conn = null;
        
        try {
            // Create PDO connection
            $this->conn = new PDO(
                "mysql:host=" . $this->host . ";dbname=" . $this->db_name,
                $this->username,
                $this->password
            );
            
            // Set PDO attributes
            $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $this->conn->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
            $this->conn->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
            
            // Set charset to UTF-8
            $this->conn->exec("SET NAMES utf8mb4");
            $this->conn->exec("SET CHARACTER SET utf8mb4");
            $this->conn->exec("SET COLLATION_CONNECTION='utf8mb4_unicode_ci'");
            
        } catch(PDOException $e) {
            // Log error and set error message
            $this->error = "Connection Error: " . $e->getMessage();
            error_log($this->error);
            
            // For development, show error (remove in production)
            if ($_SERVER['SERVER_NAME'] === 'localhost') {
                die("Database Connection Failed: " . $e->getMessage());
            }
        }
        
        return $this->conn;
    }

    /**
     * Test database connection
     * @return array
     */
    public function testConnection() {
        $result = [
            'success' => false,
            'message' => '',
            'details' => []
        ];
        
        try {
            $conn = $this->getConnection();
            
            if ($conn) {
                // Test query
                $stmt = $conn->query("SELECT 1 as test");
                $test = $stmt->fetch();
                
                if ($test) {
                    $result['success'] = true;
                    $result['message'] = "✅ Database connection successful!";
                    
                    // Get database info
                    $stmt = $conn->query("SELECT DATABASE() as db_name");
                    $db_name = $stmt->fetch();
                    $result['details']['database'] = $db_name['db_name'];
                    
                    // Get MySQL version
                    $stmt = $conn->query("SELECT VERSION() as version");
                    $version = $stmt->fetch();
                    $result['details']['mysql_version'] = $version['version'];
                    
                    // Count tables
                    $stmt = $conn->query("SHOW TABLES");
                    $tables = $stmt->fetchAll();
                    $result['details']['table_count'] = count($tables);
                }
            } else {
                $result['message'] = "❌ Database connection failed: " . $this->error;
            }
            
        } catch(Exception $e) {
            $result['message'] = "❌ Error: " . $e->getMessage();
        }
        
        return $result;
    }

    /**
     * Begin transaction
     * @return bool
     */
    public function beginTransaction() {
        if ($this->conn) {
            return $this->conn->beginTransaction();
        }
        return false;
    }

    /**
     * Commit transaction
     * @return bool
     */
    public function commit() {
        if ($this->conn) {
            return $this->conn->commit();
        }
        return false;
    }

    /**
     * Rollback transaction
     * @return bool
     */
    public function rollback() {
        if ($this->conn) {
            return $this->conn->rollBack();
        }
        return false;
    }

    /**
     * Get last insert ID
     * @return string
     */
    public function lastInsertId() {
        if ($this->conn) {
            return $this->conn->lastInsertId();
        }
        return '0';
    }

    /**
     * Get error message
     * @return string
     */
    public function getError() {
        return $this->error;
    }

    /**
     * Close connection
     */
    public function closeConnection() {
        $this->conn = null;
    }
}

// Create database instance for global use
$database = new Database();
$db = $database->getConnection();

// Test connection (uncomment for testing)
/*
$test = $database->testConnection();
echo "<pre>";
print_r($test);
echo "</pre>";
*/
?>