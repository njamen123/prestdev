<?php
require_once __DIR__ . '/../../config/Database.php';

class Paiement {
    private $db;
    private $table = 'paiement';

    public function __construct() {
        $this->db = new Database();
    }

    public function getAll() {
        try {
            $sql = "SELECT p.*, c.id_contrat, b.adresse, b.type, u.nom, u.prenom
                    FROM {$this->table} p
                    LEFT JOIN contrat c ON p.id_contrat = c.id_contrat
                    LEFT JOIN bien b ON c.id_bien = b.id_bien
                    LEFT JOIN utilisateur u ON c.id_locataire = u.id
                    ORDER BY p.date_paiement DESC";
            
            $stmt = $this->db->request($sql);
            return $this->db->recover($stmt, false) ?: [];
        } catch (Exception $e) {
            error_log("Erreur getAll paiements: " . $e->getMessage());
            return [];
        }
    }

    public function getByUser($user_id, $role) {
        try {
            if ($role === 'locataire') {
                $sql = "SELECT p.*, c.id_contrat, b.adresse, b.type, b.image
                        FROM {$this->table} p
                        LEFT JOIN contrat c ON p.id_contrat = c.id_contrat
                        LEFT JOIN bien b ON c.id_bien = b.id_bien
                        WHERE c.id_locataire = ?
                        ORDER BY p.date_paiement DESC";
            } else {
                $sql = "SELECT p.*, c.id_contrat, b.adresse, b.type, b.image, u.nom, u.prenom
                        FROM {$this->table} p
                        LEFT JOIN contrat c ON p.id_contrat = c.id_contrat
                        LEFT JOIN bien b ON c.id_bien = b.id_bien
                        LEFT JOIN utilisateur u ON c.id_locataire = u.id
                        WHERE b.id_proprietaire = ?
                        ORDER BY p.date_paiement DESC";
            }
            
            $stmt = $this->db->request($sql, [$user_id]);
            return $this->db->recover($stmt, false) ?: [];
        } catch (Exception $e) {
            error_log("Erreur getByUser: " . $e->getMessage());
            return [];
        }
    }

    public function getById($id) {
        try {
            $sql = "SELECT p.*, c.*, b.*, u.nom, u.prenom, u.email
                    FROM {$this->table} p
                    LEFT JOIN contrat c ON p.id_contrat = c.id_contrat
                    LEFT JOIN bien b ON c.id_bien = b.id_bien
                    LEFT JOIN utilisateur u ON c.id_locataire = u.id
                    WHERE p.id_paiement = ?";
            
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
                    (date_paiement, montant, mode_paiement, statut, id_contrat) 
                    VALUES (NOW(), ?, ?, 'en_attente', ?)";
            
            $this->db->request($sql, [
                $data['montant'],
                $data['mode_paiement'],
                $data['id_contrat']
            ]);
            
            return $this->db->lastInsertId();
        } catch (Exception $e) {
            error_log("Erreur create paiement: " . $e->getMessage());
            return false;
        }
    }

    public function update($id, $statut) {
        try {
            $sql = "UPDATE {$this->table} 
                    SET statut = ? 
                    WHERE id_paiement = ?";
            
            $this->db->request($sql, [$statut, $id]);
            return true;
        } catch (Exception $e) {
            error_log("Erreur update paiement: " . $e->getMessage());
            return false;
        }
    }

    public function getStats($user_id, $role) {
        $stats = [
            'payes' => 0,
            'en_attente' => 0,
            'echoue' => 0,
            'total_paye' => 0,
            'total_du' => 0
        ];

        try {
            $paiements = $this->getByUser($user_id, $role);
            
            foreach ($paiements as $p) {
                switch ($p->statut) {
                    case 'payé':
                        $stats['payes']++;
                        $stats['total_paye'] += $p->montant;
                        break;
                    case 'en_attente':
                        $stats['en_attente']++;
                        $stats['total_du'] += $p->montant;
                        break;
                    case 'echoue':
                        $stats['echoue']++;
                        break;
                }
            }
        } catch (Exception $e) {
            error_log("Erreur getStats: " . $e->getMessage());
        }

        return $stats;
    }

    public function generateReceipt($id) {
        // Génération d'un reçu PDF
        $paiement = $this->getById($id);
        if (!$paiement) return null;
        
        return [
            'numero' => 'FACT-' . date('Y') . '-' . str_pad($id, 5, '0', STR_PAD_LEFT),
            'date' => $paiement->date_paiement,
            'montant' => $paiement->montant,
            'mode' => $paiement->mode_paiement,
            'bien' => $paiement->adresse,
            'locataire' => $paiement->prenom . ' ' . $paiement->nom,
            'proprietaire' => 'Agence Immo'
        ];
    }
}
?>