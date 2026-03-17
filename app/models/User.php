<?php
require_once __DIR__ . '/../../config/Database.php';

class User {
    private $db;

    public function __construct() {
        $this->db = new Database();
    }

    public function login($email, $password) {
        $stmt = $this->db->request("SELECT * FROM utilisateur WHERE email = ?", [$email]);
        $user = $this->db->recover($stmt, true);
        
        if ($user && password_verify($password, $user->mot_de_passe)) {
            unset($user->mot_de_passe);
            return $user;
        }
        return false;
    }

    public function register($data) {
        // Vérifier si l'email existe déjà
        $check = $this->db->request("SELECT id FROM utilisateur WHERE email = ?", [$data['email']]);
        if ($this->db->recover($check, true)) {
            return ['success' => false, 'message' => 'Cet email est déjà utilisé'];
        }

        $data['mot_de_passe'] = password_hash($data['mot_de_passe'], PASSWORD_DEFAULT);
        
        $sql = "INSERT INTO utilisateur (nom, prenom, email, telephone, mot_de_passe, role) 
                VALUES (?, ?, ?, ?, ?, ?)";
        
        try {
            $this->db->request($sql, [
                $data['nom'],
                $data['prenom'],
                $data['email'],
                $data['telephone'] ?? '',
                $data['mot_de_passe'],
                $data['role'] ?? 'locataire'
            ]);
            return ['success' => true, 'message' => 'Inscription réussie'];
        } catch (Exception $e) {
            error_log("Erreur inscription : " . $e->getMessage());
            return ['success' => false, 'message' => 'Erreur lors de l\'inscription'];
        }
    }

    public function getById($id) {
        $stmt = $this->db->request("SELECT * FROM utilisateur WHERE id = ?", [$id]);
        return $this->db->recover($stmt, true);
    }

    public function update($id, $data) {
        $sql = "UPDATE utilisateur SET nom = ?, prenom = ?, email = ?, telephone = ? WHERE id = ?";
        try {
            $this->db->request($sql, [
                $data['nom'],
                $data['prenom'],
                $data['email'],
                $data['telephone'],
                $id
            ]);
            return true;
        } catch (Exception $e) {
            error_log("Erreur mise à jour : " . $e->getMessage());
            return false;
        }
    }

    public function getAllExcept($id) {
        $stmt = $this->db->request("SELECT id, nom, prenom, email, role FROM utilisateur WHERE id != ? ORDER BY prenom, nom", [$id]);
        return $this->db->recover($stmt, false) ?: [];
    }
}
?>