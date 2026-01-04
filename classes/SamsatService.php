<?php
require_once __DIR__ . '/../config/database.php';

class SamsatService {
    private $conn;
    private $db;

    public function __construct() {
        $this->db = new Database();
        $this->conn = $this->db->connect();
    }

    public function getAllSamsatRecords($filters = []) {
        try {
            $query = "SELECT s.*, v.license_plate, v.motorcycle_brand, v.motorcycle_year, v.motorcycle_type,
                     c.name as owner_name, c.whatsapp_number,
                     DATEDIFF(s.due_date, CURDATE()) as days_until_due,
                     COALESCE(s.samsat_cost, 0) as samsat_cost,
                     COALESCE(s.service_fee, 0) as service_fee,
                     COALESCE(s.down_payment, 0) as down_payment,
                     COALESCE(s.samsat_cost, 0) + COALESCE(s.service_fee, 0) - COALESCE(s.down_payment, 0) as total_cost
                     FROM samsat_records s
                     JOIN vehicles v ON s.vehicle_id = v.id
                     JOIN customers c ON v.customer_id = c.id
                     WHERE 1=1";

            $params = [];

            if (isset($filters['samsat_type'])) {
                $query .= " AND s.samsat_type = ?";
                $params[] = $filters['samsat_type'];
            }

            if (isset($filters['status'])) {
                $query .= " AND s.status = ?";
                $params[] = $filters['status'];
            }

            if (isset($filters['brand'])) {
                $query .= " AND v.motorcycle_brand = ?";
                $params[] = $filters['brand'];
            }

            if (isset($filters['year'])) {
                $query .= " AND v.motorcycle_year = ?";
                $params[] = $filters['year'];
            }

            if (isset($filters['due_month'])) {
                $query .= " AND MONTH(s.due_date) = ? AND YEAR(s.due_date) = ?";
                $params[] = $filters['due_month'];
                $params[] = date('Y');
            }

            $query .= " ORDER BY s.due_date ASC";

            $stmt = $this->conn->prepare($query);
            $stmt->execute($params);
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            try {
                $query = "SELECT s.*, v.license_plate, v.motorcycle_brand, v.motorcycle_year, v.motorcycle_type,
                         c.name as owner_name, c.whatsapp_number,
                         DATEDIFF(s.due_date, CURDATE()) as days_until_due
                         FROM samsat_records s
                         JOIN vehicles v ON s.vehicle_id = v.id
                         JOIN customers c ON v.customer_id = c.id
                         WHERE 1=1";
                $params = [];
                if (isset($filters['samsat_type'])) { $query .= " AND s.samsat_type = ?"; $params[] = $filters['samsat_type']; }
                if (isset($filters['status'])) { $query .= " AND s.status = ?"; $params[] = $filters['status']; }
                if (isset($filters['brand'])) { $query .= " AND v.motorcycle_brand = ?"; $params[] = $filters['brand']; }
                if (isset($filters['year'])) { $query .= " AND v.motorcycle_year = ?"; $params[] = $filters['year']; }
                if (isset($filters['due_month'])) { $query .= " AND MONTH(s.due_date) = ? AND YEAR(s.due_date) = ?"; $params[] = $filters['due_month']; $params[] = date('Y'); }
                $query .= " ORDER BY s.due_date ASC";
                $stmt = $this->conn->prepare($query);
                $stmt->execute($params);
                return $stmt->fetchAll();
            } catch (PDOException $e2) {
                error_log("Get samsat records error: " . $e2->getMessage());
                return [];
            }
        }
    }

    public function getSamsatById($id) {
        try {
            $query = "SELECT s.*, v.license_plate, c.name as owner_name, c.whatsapp_number,
                     COALESCE(s.samsat_cost, 0) as samsat_cost,
                     COALESCE(s.service_fee, 0) as service_fee,
                     COALESCE(s.down_payment, 0) as down_payment,
                     COALESCE(s.samsat_cost, 0) + COALESCE(s.service_fee, 0) - COALESCE(s.down_payment, 0) as total_cost
                     FROM samsat_records s
                     JOIN vehicles v ON s.vehicle_id = v.id
                     JOIN customers c ON v.customer_id = c.id
                     WHERE s.id = ? LIMIT 1";
            $stmt = $this->conn->prepare($query);
            $stmt->execute([$id]);
            return $stmt->fetch();
        } catch (PDOException $e) {
            try {
                $query = "SELECT s.*, v.license_plate, c.name as owner_name, c.whatsapp_number
                         FROM samsat_records s
                         JOIN vehicles v ON s.vehicle_id = v.id
                         JOIN customers c ON v.customer_id = c.id
                         WHERE s.id = ? LIMIT 1";
                $stmt = $this->conn->prepare($query);
                $stmt->execute([$id]);
                return $stmt->fetch();
            } catch (PDOException $e2) {
                error_log("Get samsat error: " . $e2->getMessage());
                return false;
            }
        }
    }

    public function createSamsatRecord($data) {
        try {
            $this->ensureSamsatTypeVariants();
            $status = $this->calculateStatus($data['due_date']);
            $query = "INSERT INTO samsat_records (vehicle_id, samsat_type, due_date, status, samsat_cost, service_fee, down_payment) 
                     VALUES (?, ?, ?, ?, ?, ?, ?)";
            $stmt = $this->conn->prepare($query);
            $stmt->execute([
                $data['vehicle_id'],
                $data['samsat_type'],
                $data['due_date'],
                $status,
                isset($data['samsat_cost']) ? $data['samsat_cost'] : 0,
                isset($data['service_fee']) ? $data['service_fee'] : 0,
                isset($data['down_payment']) ? $data['down_payment'] : 0
            ]);
            return $this->conn->lastInsertId();
        } catch (PDOException $e) {
            try {
                $this->ensureSamsatTypeVariants();
                $status = $this->calculateStatus($data['due_date']);
                $query = "INSERT INTO samsat_records (vehicle_id, samsat_type, due_date, status) 
                         VALUES (?, ?, ?, ?)";
                $stmt = $this->conn->prepare($query);
                $stmt->execute([
                    $data['vehicle_id'],
                    $data['samsat_type'],
                    $data['due_date'],
                    $status
                ]);
                return $this->conn->lastInsertId();
            } catch (PDOException $e2) {
                error_log("Create samsat error: " . $e2->getMessage());
                return false;
            }
        }
    }

    public function updateSamsatStatus($id, $status) {
        try {
            $query = "UPDATE samsat_records SET status = ? WHERE id = ?";
            $stmt = $this->conn->prepare($query);
            return $stmt->execute([$status, $id]);
        } catch (PDOException $e) {
            error_log("Update samsat status error: " . $e->getMessage());
            return false;
        }
    }

    public function updateSamsatDownPayment($id, $amount) {
        try {
            $query = "UPDATE samsat_records SET down_payment = ? WHERE id = ?";
            $stmt = $this->conn->prepare($query);
            return $stmt->execute([$amount, $id]);
        } catch (PDOException $e) {
            error_log("Update down payment error: " . $e->getMessage());
            return false;
        }
    }

    public function updateSamsatCosts($id, $samsatCost, $serviceFee, $downPayment) {
        try {
            $query = "UPDATE samsat_records SET samsat_cost = ?, service_fee = ?, down_payment = ? WHERE id = ?";
            $stmt = $this->conn->prepare($query);
            return $stmt->execute([$samsatCost, $serviceFee, $downPayment, $id]);
        } catch (PDOException $e) {
            try {
                $this->ensureCostColumns();
                $query = "UPDATE samsat_records SET samsat_cost = ?, service_fee = ?, down_payment = ? WHERE id = ?";
                $stmt = $this->conn->prepare($query);
                return $stmt->execute([$samsatCost, $serviceFee, $downPayment, $id]);
            } catch (PDOException $e2) {
                error_log("Update costs error: " . $e2->getMessage());
                return false;
            }
        }
    }

    private function ensureCostColumns() {
        try {
            if (!$this->columnExists('samsat_records', 'samsat_cost')) {
                $this->conn->exec("ALTER TABLE samsat_records ADD COLUMN samsat_cost DECIMAL(12,2) DEFAULT 0");
            }
            if (!$this->columnExists('samsat_records', 'service_fee')) {
                $this->conn->exec("ALTER TABLE samsat_records ADD COLUMN service_fee DECIMAL(12,2) DEFAULT 0");
            }
            if (!$this->columnExists('samsat_records', 'down_payment')) {
                $this->conn->exec("ALTER TABLE samsat_records ADD COLUMN down_payment DECIMAL(12,2) DEFAULT 0");
            }
        } catch (PDOException $e) {
            error_log("Ensure cost columns error: " . $e->getMessage());
        }
    }

    private function columnExists($table, $column) {
        $stmt = $this->conn->prepare("SELECT COUNT(*) as c FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?");
        $stmt->execute([$table, $column]);
        $row = $stmt->fetch();
        return isset($row['c']) ? ((int)$row['c'] > 0) : false;
    }

    public function updateAllStatuses() {
        try {
            // Update all records based on current date
            $query = "UPDATE samsat_records 
                     SET status = CASE 
                         WHEN due_date < CURDATE() AND status NOT IN ('completed','process') THEN 'overdue'
                         WHEN due_date <= DATE_ADD(CURDATE(), INTERVAL 7 DAY) AND status NOT IN ('completed','process') THEN 'upcoming'
                         ELSE status
                     END
                     WHERE status NOT IN ('completed','process')";
            $stmt = $this->conn->prepare($query);
            return $stmt->execute();
        } catch (PDOException $e) {
            error_log("Update all statuses error: " . $e->getMessage());
            return false;
        }
    }

    public function getReminders($daysAhead = 7) {
        try {
            $query = "SELECT s.*, v.license_plate, c.name as owner_name, c.whatsapp_number,
                     DATEDIFF(s.due_date, CURDATE()) as days_until_due
                     FROM samsat_records s
                     JOIN vehicles v ON s.vehicle_id = v.id
                     JOIN customers c ON v.customer_id = c.id
                     WHERE s.due_date <= DATE_ADD(CURDATE(), INTERVAL ? DAY)
                     AND s.status != 'completed'
                     AND DATEDIFF(s.due_date, CURDATE()) >= 0
                     ORDER BY s.due_date ASC";
            
            $stmt = $this->conn->prepare($query);
            $stmt->execute([$daysAhead]);
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log("Get reminders error: " . $e->getMessage());
            return [];
        }
    }

    public function getStatistics() {
        try {
            $stats = [];

            // Total vehicles
            $query = "SELECT COUNT(*) as total FROM vehicles";
            $stmt = $this->conn->prepare($query);
            $stmt->execute();
            $stats['total_vehicles'] = $stmt->fetch()['total'];

            // Annual due this month
            $query = "SELECT COUNT(*) as total FROM samsat_records 
                     WHERE samsat_type = 'annual' 
                     AND MONTH(due_date) = MONTH(CURDATE()) 
                     AND YEAR(due_date) = YEAR(CURDATE())
                     AND status != 'completed'";
            $stmt = $this->conn->prepare($query);
            $stmt->execute();
            $stats['annual_due_this_month'] = $stmt->fetch()['total'];

            // Five-year due this month
            $query = "SELECT COUNT(*) as total FROM samsat_records 
                     WHERE samsat_type = 'five_year' 
                     AND MONTH(due_date) = MONTH(CURDATE()) 
                     AND YEAR(due_date) = YEAR(CURDATE())
                     AND status != 'completed'";
            $stmt = $this->conn->prepare($query);
            $stmt->execute();
            $stats['five_year_due_this_month'] = $stmt->fetch()['total'];

            // Overdue vehicles
            $query = "SELECT COUNT(*) as total FROM samsat_records 
                     WHERE due_date < CURDATE() AND status != 'completed'";
            $stmt = $this->conn->prepare($query);
            $stmt->execute();
            $stats['overdue_vehicles'] = $stmt->fetch()['total'];

            return $stats;
        } catch (PDOException $e) {
            error_log("Get statistics error: " . $e->getMessage());
            return [];
        }
    }

    private function calculateStatus($dueDate) {
        $today = new DateTime();
        $due = new DateTime($dueDate);
        $diff = $today->diff($due)->days;

        if ($due < $today) {
            return 'overdue';
        } elseif ($diff <= 7) {
            return 'upcoming';
        } else {
            return 'active';
        }
    }

    private function ensureSamsatTypeVariants() {
        try {
            $this->conn->exec("ALTER TABLE samsat_records MODIFY COLUMN samsat_type ENUM('annual','five_year','name_transfer','mutation','etle_block','color_change','duplicate_stnk','other') NOT NULL");
        } catch (PDOException $e) {
        }
    }
}
