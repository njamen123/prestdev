<?php
require_once __DIR__ . '/../../config/Database.php';

class Bien {
    private $db;
    private $table = 'bien';

    public function __construct() {
        $this->db = new Database();
    }

    /**
     * Récupère tous les biens disponibles
     */
    public function getAll() {
        try {
            $sql = "SELECT b.*, u.nom as proprietaire_nom, u.prenom as proprietaire_prenom 
                    FROM {$this->table} b 
                    LEFT JOIN utilisateur u ON b.id_proprietaire = u.id 
                    WHERE b.statut = 'disponible' 
                    ORDER BY b.id_bien DESC";
            
            $stmt = $this->db->request($sql);
            return $this->db->recover($stmt, false) ?: [];
            
        } catch (Exception $e) {
            error_log("Erreur getAll: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Récupère les biens d'un propriétaire
     */
    public function getByProprietaire($id_proprietaire) {
        try {
            $sql = "SELECT * FROM {$this->table} 
                    WHERE id_proprietaire = ? 
                    ORDER BY id_bien DESC";
            
            $stmt = $this->db->request($sql, [$id_proprietaire]);
            return $this->db->recover($stmt, false) ?: [];
            
        } catch (Exception $e) {
            error_log("Erreur getByProprietaire: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Récupère un bien par son ID
     */
    public function getById($id) {
        try {
            $sql = "SELECT b.*, u.nom, u.prenom, u.email, u.telephone 
                    FROM {$this->table} b 
                    LEFT JOIN utilisateur u ON b.id_proprietaire = u.id 
                    WHERE b.id_bien = ?";
            
            $stmt = $this->db->request($sql, [$id]);
            return $this->db->recover($stmt, true);
            
        } catch (Exception $e) {
            error_log("Erreur getById: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Crée un nouveau bien
     */
    public function create($data, $proprietaire_id) {
        try {
            $sql = "INSERT INTO {$this->table} 
                    (type, description, adresse, image, prix, statut, id_proprietaire) 
                    VALUES (?, ?, ?, ?, ?, 'disponible', ?)";
            
            $this->db->request($sql, [
                $data['type'],
                $data['description'],
                $data['adresse'],
                $data['image'] ?? '',
                $data['prix'],
                $proprietaire_id
            ]);
            
            return $this->db->lastInsertId();
            
        } catch (Exception $e) {
            error_log("Erreur create: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Met à jour un bien
     */
    public function update($id, $data) {
        try {
            $sql = "UPDATE {$this->table} 
                    SET type = ?, description = ?, adresse = ?, prix = ?, statut = ? 
                    WHERE id_bien = ?";
            
            $this->db->request($sql, [
                $data['type'],
                $data['description'],
                $data['adresse'],
                $data['prix'],
                $data['statut'],
                $id
            ]);
            
            return true;
            
        } catch (Exception $e) {
            error_log("Erreur update: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Supprime un bien
     */
    public function delete($id) {
        try {
            $this->db->request("DELETE FROM {$this->table} WHERE id_bien = ?", [$id]);
            return true;
        } catch (Exception $e) {
            error_log("Erreur delete: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Recherche des biens
     */
    public function search($query, $user_id = null, $role = null) {
        try {
            $like = "%{$query}%";
            
            if ($role === 'bailleur' && $user_id) {
                $sql = "SELECT * FROM {$this->table} 
                        WHERE id_proprietaire = ? AND (adresse LIKE ? OR type LIKE ? OR description LIKE ?)";
                $params = [$user_id, $like, $like, $like];
            } else {
                $sql = "SELECT * FROM {$this->table} 
                        WHERE statut = 'disponible' AND (adresse LIKE ? OR type LIKE ? OR description LIKE ?)";
                $params = [$like, $like, $like];
            }
            
            $stmt = $this->db->request($sql, $params);
            return $this->db->recover($stmt, false) ?: [];
            
        } catch (Exception $e) {
            error_log("Erreur search: " . $e->getMessage());
            return [];
        }
    }
}
?>