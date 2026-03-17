<?php
class Database {
    private $host = 'localhost';
    private $dbname = 'agence_immo';
    private $username = 'dbeaver';
    private $password = 'Jaudel@123';
    private $pdo;

    public function __construct() {
        try {
            $this->pdo = new PDO(
                "mysql:host={$this->host};dbname={$this->dbname};charset=utf8mb4",
                $this->username,
                $this->password,
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_OBJ,
                    PDO::ATTR_TIMEOUT => 5 // Timeout de 5 secondes
                ]
            );
        } catch(PDOException $e) {
            die("Erreur de connexion à la base de données : " . $e->getMessage());
        }
    }

    public function request($sql, $params = []) {
        try {
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);
            return $stmt;
        } catch(PDOException $e) {
            die("Erreur SQL : " . $e->getMessage() . " dans la requête : " . $sql);
        }
    }

    public function recover($stmt, $single = false) {
        if ($single) {
            return $stmt->fetch();
        }
        return $stmt->fetchAll();
    }

    public function lastInsertId() {
        return $this->pdo->lastInsertId();
    }
}
?>