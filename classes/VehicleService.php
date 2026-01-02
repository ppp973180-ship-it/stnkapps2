<?php
require_once __DIR__ . '/../config/database.php';

class VehicleService {
    private $conn;
    private $db;

    public function __construct() {
        $this->db = new Database();
        $this->conn = $this->db->connect();
    }

    public function getAllVehicles($search = '', $limit = 10, $offset = 0) {
        try {
            $query = "SELECT v.*, c.name as owner_name, c.whatsapp_number 
                     FROM vehicles v 
                     JOIN customers c ON v.customer_id = c.id";
            
            if ($search) {
                $query .= " WHERE v.license_plate LIKE :search 
                           OR c.name LIKE :search 
                           OR v.motorcycle_brand LIKE :search";
            }
            
            $query .= " ORDER BY v.created_at DESC LIMIT :limit OFFSET :offset";
            
            $stmt = $this->conn->prepare($query);
            
            if ($search) {
                $searchParam = "%$search%";
                $stmt->bindParam(':search', $searchParam, PDO::PARAM_STR);
            }
            
            $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
            $stmt->bindParam(':offset', $offset, PDO::PARAM_INT);
            
            $stmt->execute();
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log("Get vehicles error: " . $e->getMessage());
            return [];
        }
    }

    public function getVehicleById($id) {
        try {
            $query = "SELECT v.*, c.name as owner_name, c.whatsapp_number 
                     FROM vehicles v 
                     JOIN customers c ON v.customer_id = c.id 
                     WHERE v.id = ? LIMIT 1";
            $stmt = $this->conn->prepare($query);
            $stmt->execute([$id]);
            return $stmt->fetch();
        } catch (PDOException $e) {
            error_log("Get vehicle error: " . $e->getMessage());
            return false;
        }
    }

    public function createVehicle($data) {
        try {
            $this->conn->beginTransaction();

            // Create customer first
            $customerQuery = "INSERT INTO customers (name, whatsapp_number) VALUES (?, ?)";
            $customerStmt = $this->conn->prepare($customerQuery);
            $customerStmt->execute([
                $data['owner_name'],
                $data['whatsapp_number']
            ]);
            
            $customerId = $this->conn->lastInsertId();

            // Create vehicle
            $vehicleQuery = "INSERT INTO vehicles (customer_id, license_plate, motorcycle_brand, motorcycle_type, motorcycle_year) 
                           VALUES (?, ?, ?, ?, ?)";
            $vehicleStmt = $this->conn->prepare($vehicleQuery);
            $vehicleStmt->execute([
                $customerId,
                $data['license_plate'],
                $data['motorcycle_brand'],
                $data['motorcycle_type'],
                $data['motorcycle_year']
            ]);

            $this->conn->commit();
            return true;
        } catch (PDOException $e) {
            $this->conn->rollBack();
            error_log("Create vehicle error: " . $e->getMessage());
            return false;
        }
    }

    public function updateVehicle($id, $data) {
        try {
            $this->conn->beginTransaction();

            // Get customer_id from vehicle
            $vehicle = $this->getVehicleById($id);
            if (!$vehicle) {
                throw new Exception("Vehicle not found");
            }

            // Update customer
            $customerQuery = "UPDATE customers SET name = ?, whatsapp_number = ? WHERE id = ?";
            $customerStmt = $this->conn->prepare($customerQuery);
            $customerStmt->execute([
                $data['owner_name'],
                $data['whatsapp_number'],
                $vehicle['customer_id']
            ]);

            // Update vehicle
            $vehicleQuery = "UPDATE vehicles SET license_plate = ?, motorcycle_brand = ?, 
                           motorcycle_type = ?, motorcycle_year = ? WHERE id = ?";
            $vehicleStmt = $this->conn->prepare($vehicleQuery);
            $vehicleStmt->execute([
                $data['license_plate'],
                $data['motorcycle_brand'],
                $data['motorcycle_type'],
                $data['motorcycle_year'],
                $id
            ]);

            $this->conn->commit();
            return true;
        } catch (Exception $e) {
            $this->conn->rollBack();
            error_log("Update vehicle error: " . $e->getMessage());
            return false;
        }
    }

    public function deleteVehicle($id) {
        try {
            // Due to CASCADE, this will also delete related customer and samsat records
            $query = "DELETE FROM vehicles WHERE id = ?";
            $stmt = $this->conn->prepare($query);
            return $stmt->execute([$id]);
        } catch (PDOException $e) {
            error_log("Delete vehicle error: " . $e->getMessage());
            return false;
        }
    }

    public function getTotalVehicles() {
        try {
            $query = "SELECT COUNT(*) as total FROM vehicles";
            $stmt = $this->conn->prepare($query);
            $stmt->execute();
            return $stmt->fetch()['total'];
        } catch (PDOException $e) {
            error_log("Get total vehicles error: " . $e->getMessage());
            return 0;
        }
    }
}
