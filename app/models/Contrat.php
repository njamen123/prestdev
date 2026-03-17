<?php
require_once __DIR__ . '/../../config/Database.php';

class Contrat {
    private $db;
    private $table = 'contrat';

    public function __construct() {
        $this->db = new Database();
    }

    public function getAll() {
        try {
            $sql = "SELECT c.*, 
                           b.adresse, b.type, b.image, b.prix,
                           u.id as locataire_id, u.nom as locataire_nom, u.prenom as locataire_prenom, u.email as locataire_email,
                           p.id as proprio_id, p.nom as proprio_nom, p.prenom as proprio_prenom
                    FROM {$this->table} c
                    LEFT JOIN bien b ON c.id_bien = b.id_bien
                    LEFT JOIN utilisateur u ON c.id_locataire = u.id
                    LEFT JOIN utilisateur p ON b.id_proprietaire = p.id
                    ORDER BY c.date_debut DESC";
            
            $stmt = $this->db->request($sql);
            return $this->db->recover($stmt, false) ?: [];
        } catch (Exception $e) {
            error_log("Erreur getAll contrats: " . $e->getMessage());
            return [];
        }
    }

    public function getByLocataire($locataire_id) {
        try {
            $sql = "SELECT c.*, 
                           b.adresse, b.type, b.image, b.prix,
                           u.nom as proprietaire_nom, u.prenom as proprietaire_prenom, u.email as proprietaire_email,
                           (SELECT SUM(montant) FROM paiement WHERE id_contrat = c.id_contrat AND statut = 'payé') as total_paye,
                           (SELECT COUNT(*) FROM paiement WHERE id_contrat = c.id_contrat AND statut = 'en_attente') as paiements_restants
                    FROM {$this->table} c
                    LEFT JOIN bien b ON c.id_bien = b.id_bien
                    LEFT JOIN utilisateur u ON b.id_proprietaire = u.id
                    WHERE c.id_locataire = ?
                    ORDER BY c.date_debut DESC";
            
            $stmt = $this->db->request($sql, [$locataire_id]);
            return $this->db->recover($stmt, false) ?: [];
        } catch (Exception $e) {
            error_log("Erreur getByLocataire: " . $e->getMessage());
            return [];
        }
    }

    public function getByProprietaire($proprietaire_id) {
        try {
            $sql = "SELECT c.*, 
                           b.adresse, b.type, b.image, b.prix,
                           u.nom as locataire_nom, u.prenom as locataire_prenom, u.email as locataire_email,
                           (SELECT SUM(montant) FROM paiement WHERE id_contrat = c.id_contrat AND statut = 'payé') as total_recu
                    FROM {$this->table} c
                    LEFT JOIN bien b ON c.id_bien = b.id_bien
                    LEFT JOIN utilisateur u ON c.id_locataire = u.id
                    WHERE b.id_proprietaire = ?
                    ORDER BY c.date_debut DESC";
            
            $stmt = $this->db->request($sql, [$proprietaire_id]);
            return $this->db->recover($stmt, false) ?: [];
        } catch (Exception $e) {
            error_log("Erreur getByProprietaire: " . $e->getMessage());
            return [];
        }
    }

    public function getById($id) {
        try {
            $sql = "SELECT c.*, 
                           b.*, 
                           u_locataire.* as locataire,
                           u_proprio.* as proprietaire
                    FROM {$this->table} c
                    LEFT JOIN bien b ON c.id_bien = b.id_bien
                    LEFT JOIN utilisateur u_locataire ON c.id_locataire = u_locataire.id
                    LEFT JOIN utilisateur u_proprio ON b.id_proprietaire = u_proprio.id
                    WHERE c.id_contrat = ?";
            
            $stmt = $this->db->request($sql, [$id]);
            return $this->db->recover($stmt, true);
        } catch (Exception $e) {
            error_log("Erreur getById: " . $e->getMessage());
            return null;
        }
    }

    public function create($data) {
        try {
            $sql = "INSERT INTO {$this->table} 
                    (date_debut, date_fin, montant, statut, id_bien, id_locataire) 
                    VALUES (?, ?, ?, 'en_attente', ?, ?)";
            
            $this->db->request($sql, [
                $data['date_debut'],
                $data['date_fin'],
                $data['montant'],
                $data['id_bien'],
                $data['id_locataire']
            ]);
            
            return $this->db->lastInsertId();
        } catch (Exception $e) {
            error_log("Erreur create contrat: " . $e->getMessage());
            return false;
        }
    }

    public function update($id, $data) {
        try {
            $sql = "UPDATE {$this->table} 
                    SET statut = ? 
                    WHERE id_contrat = ?";
            
            $this->db->request($sql, [$data['statut'], $id]);
            return true;
        } catch (Exception $e) {
            error_log("Erreur update contrat: " . $e->getMessage());
            return false;
        }
    }

    public function getPaiements($contrat_id) {
        try {
            $sql = "SELECT * FROM paiement 
                    WHERE id_contrat = ? 
                    ORDER BY date_paiement DESC";
            
            $stmt = $this->db->request($sql, [$contrat_id]);
            return $this->db->recover($stmt, false) ?: [];
        } catch (Exception $e) {
            error_log("Erreur getPaiements: " . $e->getMessage());
            return [];
        }
    }

    public function getStats($user_id, $role) {
        $stats = [
            'total' => 0,
            'actifs' => 0,
            'en_attente' => 0,
            'termines' => 0,
            'total_paye' => 0,
            'total_du' => 0
        ];

        try {
            if ($role === 'locataire') {
                $contrats = $this->getByLocataire($user_id);
            } else {
                $contrats = $this->getByProprietaire($user_id);
            }

            foreach ($contrats as $c) {
                $stats['total']++;
                switch ($c->statut) {
                    case 'actif':
                        $stats['actifs']++;
                        break;
                    case 'en_attente':
                        $stats['en_attente']++;
                        break;
                    case 'termine':
                        $stats['termines']++;
                        break;
                }
                
                if ($role === 'locataire') {
                    $stats['total_du'] += ($c->montant ?? 0) * 12;
                } else {
                    $stats['total_paye'] += ($c->total_recu ?? 0);
                }
            }
        } catch (Exception $e) {
            error_log("Erreur getStats: " . $e->getMessage());
        }

        return $stats;
    }
}
?>