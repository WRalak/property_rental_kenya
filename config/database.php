<?php
// config/database.php
class Database {
    private $host = "localhost";
    private $db_name = "property_rental_kenya";
    private $username = "root";
    private $password = "";
    public $conn;

    public function getConnection() {
        $this->conn = null;
        try {
            $this->conn = new PDO(
                "mysql:host=" . $this->host . ";dbname=" . $this->db_name,
                $this->username,
                $this->password
            );
            $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        } catch(PDOException $e) {
            echo "Connection error: " . $e->getMessage();
        }
        return $this->conn;
    }
}

// config/config.php
session_start();

define('SITE_NAME', 'PropertyRent Kenya');
define('SITE_URL', 'http://localhost/property-app');
define('UPLOAD_PATH', $_SERVER['DOCUMENT_ROOT'] . '/property-app/uploads/');
define('UPLOAD_URL', SITE_URL . '/uploads/');

// M-Pesa Configuration (Daraja API)
define('MPESA_CONSUMER_KEY', 'your_consumer_key');
define('MPESA_CONSUMER_SECRET', 'your_consumer_secret');
define('MPESA_PASSKEY', 'your_passkey');
define('MPESA_SHORTCODE', '174379');
define('MPESA_ENV', 'sandbox'); // sandbox or production
?>