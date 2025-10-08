<?php
class Client {
    public $conn;

    public function __construct() {
        $this->conn = new mysqli("localhost", "root", "", "nist19_admin");
        if ($this->conn->connect_error) {
            die("Connection failed: " . $this->conn->connect_error);
        }
        $this->conn->set_charset("utf8mb4");
    }

    public function close() {
        if ($this->conn) {
            $this->conn->close();
        }
    }

    public function searchClient($name, $code) {
        $name = $this->conn->real_escape_string($name);
        $code = $this->conn->real_escape_string($code);
        $sql = "SELECT * FROM clientlist WHERE ClientName = '$name' AND ClientCode = '$code'";
        $result = $this->conn->query($sql);
        return $result->num_rows > 0 ? $result->fetch_assoc() : false;
    }

    public function getClientBySN($sn) {
        $sn = (int)$sn;
        $sql = "SELECT * FROM clientlist WHERE SN = $sn";
        $result = $this->conn->query($sql);
        return $result->num_rows > 0 ? $result->fetch_assoc() : false;
    }

    public function saveUpdatedClient($data) {
        // Build the SQL dynamically based on available data
        $fields = [];
        $placeholders = [];
        $types = '';
        $values = [];

        // Map of expected fields
      $fieldMap = [
    'ClientName' => 's',
    'ClientCode' => 's',
    // 'TemproaryAddress' => 's',
    'Pan' => 's',
    'BankName' => 's',
    'BankBranch' => 's',
    'BankAccNo' => 's',
    'BankAccName' => 's',
    'BankAccType' => 's',
    'nid' => 's',
    'ClientImage' => 's',
    'BankImage' => 's',
    'PanImage' => 's'
];
        foreach ($fieldMap as $field => $type) {
            if (isset($data[$field])) {
                $fields[] = $field;
                $placeholders[] = '?';
                $types .= $type;
                $values[] = $data[$field];
            }
        }

        if (empty($fields)) {
            error_log("No valid fields to insert");
            return false;
        }

        $sql = "INSERT INTO updateclient (" . implode(', ', $fields) . ") VALUES (" . implode(', ', $placeholders) . ")";
        
        $stmt = $this->conn->prepare($sql);
        if (!$stmt) {
            error_log("Prepare failed: " . $this->conn->error);
            return false;
        }

        // Bind parameters dynamically
        if (!empty($values)) {
            $stmt->bind_param($types, ...$values);
        }

        $success = $stmt->execute();
        if (!$success) {
            error_log("Execute failed: " . $stmt->error);
            error_log("Data: " . print_r($data, true));
        }

        $stmt->close();
        return $success;
    }
}
?>