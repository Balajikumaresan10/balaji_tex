<?php
// MySQL PDO connection for XAMPP
class DB {
    private static $pdo = null;

    public static function conn() {
        if (self::$pdo === null) {
            $host = 'localhost';
            $dbname = 'balaji_tex';
            $username = 'root';
            $password = '';
            
            try {
                self::$pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
                self::$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            } catch (PDOException $e) {
                throw new Exception('Database connection failed: ' . $e->getMessage());
            }
        }
        return self::$pdo;
    }
}

function get_company() {
    $pdo = DB::conn();
    $id = isset($_SESSION['company_id']) ? (int)$_SESSION['company_id'] : 0;
    if ($id > 0) {
        $stmt = $pdo->prepare('SELECT id, company_name as name, created_date as created_at FROM companies WHERE id=?');
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row) return $row;
    }
    $stmt = $pdo->query('SELECT id, company_name as name, created_date as created_at FROM companies ORDER BY id LIMIT 1');
    $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    if ($row) {
        $_SESSION['company_id'] = (int)$row['id'];
    }
    return $row;
}

function list_companies() {
    $pdo = DB::conn();
    $stmt = $pdo->query('SELECT id, company_name as name, created_date as created_at FROM companies ORDER BY company_name');
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function select_company($id) {
    $pdo = DB::conn();
    $stmt = $pdo->prepare('SELECT id FROM companies WHERE id=?');
    $stmt->execute([(int)$id]);
    if ($stmt->fetchColumn()) {
        $_SESSION['company_id'] = (int)$id;
        return true;
    }
    return false;
}

function create_company($name) {
    $pdo = DB::conn();
    $stmt = $pdo->prepare('INSERT INTO companies(company_name, created_date) VALUES(:name, CURDATE())');
    $stmt->execute([':name' => trim($name)]);
    $_SESSION['company_id'] = (int)$pdo->lastInsertId();
}

// Worker functions for existing table structure
function list_workers($company_id) {
    $pdo = DB::conn();
    $stmt = $pdo->prepare('SELECT * FROM workers');
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function create_worker($company_id, $name) {
    $pdo = DB::conn();
    $stmt = $pdo->prepare('INSERT INTO workers(name) VALUES(?)');
    $stmt->execute([trim($name)]);
    return $pdo->lastInsertId();
}

function delete_worker($company_id, $id) {
    $pdo = DB::conn();
    $stmt = $pdo->prepare('DELETE FROM workers WHERE id=?');
    $stmt->execute([$id]);
}

// Stock functions for existing table structure
function list_stocks($company_id) {
    $pdo = DB::conn();
    $stmt = $pdo->prepare('SELECT * FROM stocks ORDER BY date DESC');
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function add_stock($company_id, $cotton_type, $bag_weight, $total_bags) {
    $pdo = DB::conn();
    $stmt = $pdo->prepare('INSERT INTO stocks(cotton_type, bag_weight, total_bags, date) VALUES(?, ?, ?, CURDATE())');
    $stmt->execute([$cotton_type, $bag_weight, $total_bags]);
    return $pdo->lastInsertId();
}

// Yarn types functions
function list_yarn_types($company_id) {
    $pdo = DB::conn();
    $stmt = $pdo->prepare('SELECT * FROM yarn_types WHERE company_id=? ORDER BY name');
    $stmt->execute([$company_id]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function create_yarn_type($company_id, $name) {
    $pdo = DB::conn();
    $stmt = $pdo->prepare('INSERT INTO yarn_types(company_id, name) VALUES(?, ?)');
    $stmt->execute([$company_id, trim($name)]);
    return $pdo->lastInsertId();
}

// Work logs functions
function list_work_logs($company_id, $worker_id = null, $start_date = null, $end_date = null) {
    $pdo = DB::conn();
    $sql = 'SELECT wl.*, w.name as worker_name FROM work_logs wl LEFT JOIN workers w ON wl.worker_id = w.id WHERE wl.company_id=?';
    $params = [$company_id];
    
    if ($worker_id) {
        $sql .= ' AND wl.worker_id=?';
        $params[] = $worker_id;
    }
    if ($start_date) {
        $sql .= ' AND wl.work_date >= ?';
        $params[] = $start_date;
    }
    if ($end_date) {
        $sql .= ' AND wl.work_date <= ?';
        $params[] = $end_date;
    }
    
    $sql .= ' ORDER BY wl.work_date DESC, wl.id DESC';
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function create_work_log($company_id, $worker_id, $work_date, $warps_count, $rate_per_warp) {
    $pdo = DB::conn();
    $amount = $warps_count * $rate_per_warp;
    $stmt = $pdo->prepare('INSERT INTO work_logs(company_id, worker_id, work_date, warps_count, rate_per_warp, amount) VALUES(?, ?, ?, ?, ?, ?)');
    $stmt->execute([$company_id, $worker_id, $work_date, $warps_count, $rate_per_warp, $amount]);
    return $pdo->lastInsertId();
}

// Advances functions
function list_advances($company_id, $worker_id = null) {
    $pdo = DB::conn();
    $sql = 'SELECT a.*, w.name as worker_name FROM advances a LEFT JOIN workers w ON a.worker_id = w.id WHERE a.company_id=?';
    $params = [$company_id];
    
    if ($worker_id) {
        $sql .= ' AND a.worker_id=?';
        $params[] = $worker_id;
    }
    
    $sql .= ' ORDER BY a.advance_date DESC, a.id DESC';
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function create_advance($company_id, $worker_id, $advance_date, $amount, $note = '') {
    $pdo = DB::conn();
    $stmt = $pdo->prepare('INSERT INTO advances(company_id, worker_id, advance_date, amount, note) VALUES(?, ?, ?, ?, ?)');
    $stmt->execute([$company_id, $worker_id, $advance_date, $amount, $note]);
    return $pdo->lastInsertId();
}

function e($str) {
    return htmlspecialchars((string)$str, ENT_QUOTES, 'UTF-8');
}
