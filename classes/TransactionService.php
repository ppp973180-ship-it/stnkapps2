<?php
require_once __DIR__ . '/../config/database.php';

class TransactionService {
    private $conn;
    private $db;

    public function __construct() {
        $this->db = new Database();
        $this->conn = $this->db->connect();
    }

    public function upsertProcess($samsatRecordId, $samsatCost, $serviceFee, $downPayment, $operatorId) {
        try {
            $this->ensureTable();
            $this->ensureColumns();
            // Check existing
            $stmt = $this->conn->prepare("SELECT id FROM transactions WHERE samsat_record_id = ?");
            $stmt->execute([$samsatRecordId]);
            $existing = $stmt->fetch();
            if ($existing) {
                $q = "UPDATE transactions SET status='process', samsat_cost=?, service_fee=?, down_payment=?, operator_id=? WHERE id=?";
                $stmt2 = $this->conn->prepare($q);
                return $stmt2->execute([$samsatCost, $serviceFee, $downPayment, $operatorId, $existing['id']]);
            } else {
                $q = "INSERT INTO transactions (samsat_record_id, operator_id, status, samsat_cost, service_fee, down_payment) VALUES (?, ?, 'process', ?, ?, ?)";
                $stmt2 = $this->conn->prepare($q);
                return $stmt2->execute([$samsatRecordId, $operatorId, $samsatCost, $serviceFee, $downPayment]);
            }
        } catch (PDOException $e) {
            error_log("Upsert process error: " . $e->getMessage());
            return false;
        }
    }

    public function complete($samsatRecordId, $samsatCost, $serviceFee, $downPayment, $operatorId, $paymentMethod, $noteNumber) {
        try {
            $this->ensureTable();
            $this->ensureColumns();
            $this->ensurePaymentsTable();
            // Set transaction completed
            $stmt = $this->conn->prepare("SELECT id FROM transactions WHERE samsat_record_id = ?");
            $stmt->execute([$samsatRecordId]);
            $existing = $stmt->fetch();
            if ($existing) {
                if (!$noteNumber || trim($noteNumber) === '') {
                    $noteNumber = $this->generateInvoiceNumber();
                }
                $q = "UPDATE transactions SET status='completed', samsat_cost=?, service_fee=?, down_payment=?, operator_id=?, payment_method=?, note_number=? WHERE id=?";
                $stmt2 = $this->conn->prepare($q);
                $stmt2->execute([$samsatCost, $serviceFee, $downPayment, $operatorId, $paymentMethod, $noteNumber, $existing['id']]);
            } else {
                if (!$noteNumber || trim($noteNumber) === '') {
                    $noteNumber = $this->generateInvoiceNumber();
                }
                $q = "INSERT INTO transactions (samsat_record_id, operator_id, status, samsat_cost, service_fee, down_payment, payment_method, note_number) VALUES (?, ?, 'completed', ?, ?, ?, ?, ?)";
                $stmt2 = $this->conn->prepare($q);
                $stmt2->execute([$samsatRecordId, $operatorId, $samsatCost, $serviceFee, $downPayment, $paymentMethod, $noteNumber]);
            }
            return true;
        } catch (PDOException $e) {
            error_log("Complete transaction error: " . $e->getMessage());
            return false;
        }
    }

    public function getBySamsatIds($ids) {
        if (count($ids) === 0) return [];
        try {
            $placeholders = implode(',', array_fill(0, count($ids), '?'));
            $stmt = $this->conn->prepare("SELECT * FROM transactions WHERE samsat_record_id IN ($placeholders)");
            $stmt->execute($ids);
            $rows = $stmt->fetchAll();
            $map = [];
            foreach ($rows as $r) {
                $map[$r['samsat_record_id']] = $r;
            }
            return $map;
        } catch (PDOException $e) {
            error_log("Get transactions error: " . $e->getMessage());
            return [];
        }
    }

    public function getStats() {
        try {
            $stats = [
                'daily' => ['process' => 0, 'completed' => 0],
                'weekly' => ['process' => 0, 'completed' => 0],
                'monthly' => ['process' => 0, 'completed' => 0],
            ];
            $this->ensureTable();
            // Daily: last 1 day
            $stmt = $this->conn->prepare("SELECT status, COUNT(*) as cnt FROM transactions WHERE created_at >= DATE_SUB(NOW(), INTERVAL 1 DAY) GROUP BY status");
            $stmt->execute();
            foreach ($stmt->fetchAll() as $row) { $stats['daily'][$row['status']] = (int)$row['cnt']; }
            // Weekly: last 7 days
            $stmt = $this->conn->prepare("SELECT status, COUNT(*) as cnt FROM transactions WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY) GROUP BY status");
            $stmt->execute();
            foreach ($stmt->fetchAll() as $row) { $stats['weekly'][$row['status']] = (int)$row['cnt']; }
            // Monthly: current month
            $stmt = $this->conn->prepare("SELECT status, COUNT(*) as cnt FROM transactions WHERE MONTH(created_at) = MONTH(CURDATE()) AND YEAR(created_at) = YEAR(CURDATE()) GROUP BY status");
            $stmt->execute();
            foreach ($stmt->fetchAll() as $row) { $stats['monthly'][$row['status']] = (int)$row['cnt']; }
            return $stats;
        } catch (PDOException $e) {
            error_log("Get transaction stats error: " . $e->getMessage());
            return ['daily'=>['process'=>0,'completed'=>0],'weekly'=>['process'=>0,'completed'=>0],'monthly'=>['process'=>0,'completed'=>0]];
        }
    }

    private function ensureTable() {
        try {
            $this->conn->exec(
                "CREATE TABLE IF NOT EXISTS transactions (
                    id INT PRIMARY KEY AUTO_INCREMENT,
                    samsat_record_id INT NOT NULL,
                    operator_id INT NULL,
                    status ENUM('process','completed') NOT NULL DEFAULT 'process',
                    samsat_cost DECIMAL(12,2) DEFAULT 0,
                    service_fee DECIMAL(12,2) DEFAULT 0,
                    down_payment DECIMAL(12,2) DEFAULT 0,
                    payment_method ENUM('cash','bank_transfer','qris') NULL,
                    note_number VARCHAR(50) NULL,
                    total DECIMAL(12,2) GENERATED ALWAYS AS (samsat_cost + service_fee - down_payment) STORED,
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    FOREIGN KEY (samsat_record_id) REFERENCES samsat_records(id) ON DELETE CASCADE,
                    FOREIGN KEY (operator_id) REFERENCES users(id) ON DELETE SET NULL
                );
            ");
            // Create indexes (ignore errors on older MySQL)
            try { $this->conn->exec("CREATE INDEX idx_transactions_record ON transactions(samsat_record_id)"); } catch (PDOException $e) {}
            try { $this->conn->exec("CREATE INDEX idx_transactions_status ON transactions(status)"); } catch (PDOException $e) {}
            try { $this->conn->exec("CREATE INDEX idx_transactions_created_at ON transactions(created_at)"); } catch (PDOException $e) {}
        } catch (PDOException $e) {
            // ignore
        }
    }

    private function ensureColumns() {
        try {
            if (!$this->columnExists('transactions', 'operator_id')) {
                $this->conn->exec("ALTER TABLE transactions ADD COLUMN operator_id INT NULL");
            }
            if (!$this->columnExists('transactions', 'samsat_cost')) {
                $this->conn->exec("ALTER TABLE transactions ADD COLUMN samsat_cost DECIMAL(12,2) DEFAULT 0");
            }
            if (!$this->columnExists('transactions', 'service_fee')) {
                $this->conn->exec("ALTER TABLE transactions ADD COLUMN service_fee DECIMAL(12,2) DEFAULT 0");
            }
            if (!$this->columnExists('transactions', 'down_payment')) {
                $this->conn->exec("ALTER TABLE transactions ADD COLUMN down_payment DECIMAL(12,2) DEFAULT 0");
            }
            if (!$this->columnExists('transactions', 'payment_method')) {
                $this->conn->exec("ALTER TABLE transactions ADD COLUMN payment_method ENUM('cash','bank_transfer','qris') NULL");
            }
            if (!$this->columnExists('transactions', 'note_number')) {
                $this->conn->exec("ALTER TABLE transactions ADD COLUMN note_number VARCHAR(50) NULL");
            }
            if (!$this->columnExists('transactions', 'total')) {
                try {
                    $this->conn->exec("ALTER TABLE transactions ADD COLUMN total DECIMAL(12,2) GENERATED ALWAYS AS (samsat_cost + service_fee - down_payment) STORED");
                } catch (PDOException $e) {
                    // fallback: no generated column, ignore
                }
            }
        } catch (PDOException $e) {
            // ignore
        }
    }

    public function getList($fromDate, $toDate, $status, $operatorId = null) {
        try {
            $this->ensureTable();
            $this->ensureColumns();
            $q = "SELECT t.*, v.license_plate, c.name as owner_name FROM transactions t JOIN samsat_records s ON t.samsat_record_id = s.id JOIN vehicles v ON s.vehicle_id = v.id JOIN customers c ON v.customer_id = c.id WHERE t.status = ? AND DATE(t.created_at) BETWEEN ? AND ?";
            $params = [$status, $fromDate, $toDate];
            if (!empty($operatorId)) { $q .= " AND t.operator_id = ?"; $params[] = $operatorId; }
            $q .= " ORDER BY t.created_at DESC";
            $stmt = $this->conn->prepare($q);
            $stmt->execute($params);
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log("Get list error: " . $e->getMessage());
            return [];
        }
    }

    private function columnExists($table, $column) {
        $stmt = $this->conn->prepare("SELECT COUNT(*) as c FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?");
        $stmt->execute([$table, $column]);
        $row = $stmt->fetch();
        return isset($row['c']) ? ((int)$row['c'] > 0) : false;
    }

    public function getSummary($fromDate, $toDate, $status, $operatorId = null) {
        try {
            $this->ensureTable();
            $q = "SELECT COUNT(*) as qty, COALESCE(SUM(samsat_cost),0) as samsat_cost, COALESCE(SUM(service_fee),0) as service_fee, COALESCE(SUM(down_payment),0) as down_payment, COALESCE(SUM(samsat_cost + service_fee - down_payment),0) as total FROM transactions WHERE status = ? AND DATE(created_at) BETWEEN ? AND ?";
            $params = [$status, $fromDate, $toDate];
            if (!empty($operatorId)) {
                $q .= " AND operator_id = ?";
                $params[] = $operatorId;
            }
            $stmt = $this->conn->prepare($q);
            $stmt->execute($params);
            return $stmt->fetch();
        } catch (PDOException $e) {
            error_log("Get summary error: " . $e->getMessage());
            return ['qty'=>0,'samsat_cost'=>0,'service_fee'=>0,'down_payment'=>0,'total'=>0];
        }
    }

    public function getOperators() {
        try {
            $stmt = $this->conn->prepare("SELECT id, username, role FROM users WHERE role IN ('operator','admin')");
            $stmt->execute();
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            return [];
        }
    }

    public function getOrCreateTransactionId($samsatRecordId, $operatorId) {
        $this->ensureTable();
        $this->ensureColumns();
        $stmt = $this->conn->prepare("SELECT id FROM transactions WHERE samsat_record_id = ? LIMIT 1");
        $stmt->execute([$samsatRecordId]);
        $row = $stmt->fetch();
        if ($row && isset($row['id'])) return (int)$row['id'];
        $ins = $this->conn->prepare("INSERT INTO transactions (samsat_record_id, operator_id, status) VALUES (?, ?, 'process')");
        $ins->execute([$samsatRecordId, $operatorId]);
        return (int)$this->conn->lastInsertId();
    }

    private function ensurePaymentsTable() {
        try {
            $this->conn->exec(
                "CREATE TABLE IF NOT EXISTS payments (
                    id INT PRIMARY KEY AUTO_INCREMENT,
                    transaction_id INT NOT NULL,
                    amount DECIMAL(12,2) NOT NULL,
                    method ENUM('cash','bank_transfer','qris') NOT NULL,
                    paid_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    FOREIGN KEY (transaction_id) REFERENCES transactions(id) ON DELETE CASCADE
                );"
            );
            try { $this->conn->exec("CREATE INDEX idx_payments_tx ON payments(transaction_id)"); } catch (PDOException $e) {}
        } catch (PDOException $e) {
        }
    }

    public function addPayment($transactionId, $amount, $method) {
        $this->ensurePaymentsTable();
        $stmt = $this->conn->prepare("INSERT INTO payments (transaction_id, amount, method) VALUES (?, ?, ?)");
        return $stmt->execute([$transactionId, $amount, $method]);
    }

    public function getPaymentSum($transactionId) {
        $this->ensurePaymentsTable();
        $stmt = $this->conn->prepare("SELECT COALESCE(SUM(amount),0) as total_paid FROM payments WHERE transaction_id = ?");
        $stmt->execute([$transactionId]);
        $row = $stmt->fetch();
        return isset($row['total_paid']) ? (float)$row['total_paid'] : 0.0;
    }

    public function generateInvoiceNumber() {
        $d = date('dmy');
        $prefix = 'INV-' . $d . '-';
        $stmt = $this->conn->prepare("SELECT COUNT(*) as c FROM transactions WHERE note_number LIKE ?");
        $stmt->execute([$prefix . '%']);
        $row = $stmt->fetch();
        $seq = isset($row['c']) ? ((int)$row['c'] + 1) : 1;
        return $prefix . str_pad((string)$seq, 4, '0', STR_PAD_LEFT);
    }
}
