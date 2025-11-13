<?php
class Auth {
    private $conn;
    private $db;

    public function __construct() {
        $this->db = new Database();
        $this->conn = $this->db->getConnection();
    }

    public function authenticate($apiKey) {
        if (empty($apiKey)) {
            error_log("No API key provided");
            return false;
        }

        // Debug: log what we're checking
        error_log("Checking API key: " . $apiKey);

        $query = "SELECT * FROM api_keys WHERE api_key = :api_key AND is_active = 1";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":api_key", $apiKey);
        $stmt->execute();

        if ($stmt->rowCount() > 0) {
            error_log("API key found and valid");
            return true;
        }

        error_log("API key not found or inactive");
        return false;
    }

    public function getApiKeyFromHeader() {
        // Try different ways to get the API key
        $apiKey = null;

        // Method 1: From getallheaders()
        $headers = getallheaders();
        foreach ($headers as $key => $value) {
            if (strtolower($key) === 'x-api-key') {
                $apiKey = $value;
                break;
            }
        }

        // Method 2: From $_SERVER (for some Apache configurations)
        if (empty($apiKey) && isset($_SERVER['HTTP_X_API_KEY'])) {
            $apiKey = $_SERVER['HTTP_X_API_KEY'];
        }

        // Method 3: From $_SERVER with different capitalization
        if (empty($apiKey)) {
            foreach ($_SERVER as $key => $value) {
                if (strtoupper($key) === 'HTTP_X_API_KEY') {
                    $apiKey = $value;
                    break;
                }
            }
        }

        error_log("Extracted API key: " . ($apiKey ? $apiKey : 'NULL'));
        return $apiKey;
    }
}
?>
