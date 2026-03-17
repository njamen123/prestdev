<?php
require_once __DIR__ . '/../../config/Database.php';

class Facture {
    private $db;
    private $table = 'facture';

    public function __construct() {
        $this->db = new Database();
    }

    public function getAll() {
        try {
            $sql = "SELECT f.*, p.id_paiement, p.montant, p.mode_paiement, p.date_paiement,
                           c.id_contrat, b.adresse, u.nom, u.prenom
                    FROM {$this->table} f
                    LEFT JOIN paiement p ON f.id_paiement = p.id_paiement
                    LEFT JOIN contrat c ON p.id_contrat = c.id_contrat
                    LEFT JOIN bien b ON c.id_bien = b.id_bien
                    LEFT JOIN utilisateur u ON c.id_locataire = u.id
                    ORDER BY f.date_emission DESC";
            
            $stmt = $this->db->request($sql);
            return $this->db->recover($stmt, false) ?: [];
        } catch (Exception $e) {
            error_log("Erreur getAll factures: " . $e->getMessage());
            return [];
        }
    }

    public function getByUser($user_id, $role) {
        try {
            if ($role === 'locataire') {
                $sql = "SELECT f.*, p.id_paiement, p.montant, p.mode_paiement, p.date_paiement,
                               c.id_contrat, b.adresse, b.type, b.image
                        FROM {$this->table} f
                        LEFT JOIN paiement p ON f.id_paiement = p.id_paiement
                        LEFT JOIN contrat c ON p.id_contrat = c.id_contrat
                        LEFT JOIN bien b ON c.id_bien = b.id_bien
                        WHERE c.id_locataire = ?
                        ORDER BY f.date_emission DESC";
            } else {
                $sql = "SELECT f.*, p.id_paiement, p.montant, p.mode_paiement, p.date_paiement,
                               c.id_contrat, b.adresse, b.type, u.nom, u.prenom
                        FROM {$this->table} f
                        LEFT JOIN paiement p ON f.id_paiement = p.id_paiement
                        LEFT JOIN contrat c ON p.id_contrat = c.id_contrat
                        LEFT JOIN bien b ON c.id_bien = b.id_bien
                        LEFT JOIN utilisateur u ON c.id_locataire = u.id
                        WHERE b.id_proprietaire = ?
                        ORDER BY f.date_emission DESC";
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
            $sql = "SELECT f.*, p.*, c.*, b.*, u.nom, u.prenom, u.email
                    FROM {$this->table} f
                    LEFT JOIN paiement p ON f.id_paiement = p.id_paiement
                    LEFT JOIN contrat c ON p.id_contrat = c.id_contrat
                    LEFT JOIN bien b ON c.id_bien = b.id_bien
                    LEFT JOIN utilisateur u ON c.id_locataire = u.id
                    WHERE f.id_facture = ?";
            
            $stmt = $this->db->request($sql, [$id]);
            return $this->db->recover($stmt, true);
        } catch (Exception $e) {
            error_log("Erreur getById: " . $e->getMessage());
            return null;
        }
    }

    public function create($id_paiement) {
        try {
            // Récupérer les infos du paiement
            $paiement = $this->db->request(
                "SELECT p.*, c.id_contrat FROM paiement p 
                 LEFT JOIN contrat c ON p.id_contrat = c.id_contrat 
                 WHERE p.id_paiement = ?",
                [$id_paiement]
            );
            $p = $this->db->recover($paiement, true);
            
            if (!$p) return false;

            $sql = "INSERT INTO {$this->table} 
                    (date_emission, montant, statut, id_paiement) 
                    VALUES (NOW(), ?, ?, ?)";
            
            $this->db->request($sql, [
                $p->montant,
                $p->statut,
                $id_paiement
            ]);
            
            return $this->db->lastInsertId();
        } catch (Exception $e) {
            error_log("Erreur create facture: " . $e->getMessage());
            return false;
        }
    }

    public function update($id, $statut) {
        try {
            $sql = "UPDATE {$this->table} 
                    SET statut = ? 
                    WHERE id_facture = ?";
            
            $this->db->request($sql, [$statut, $id]);
            return true;
        } catch (Exception $e) {
            error_log("Erreur update facture: " . $e->getMessage());
            return false;
        }
    }

    public function getStats($user_id, $role) {
        $stats = [
            'total' => 0,
            'payees' => 0,
            'impayees' => 0,
            'total_montant' => 0
        ];

        try {
            $factures = $this->getByUser($user_id, $role);
            
            foreach ($factures as $f) {
                $stats['total']++;
                $stats['total_montant'] += $f->montant;
                
                if ($f->statut === 'payé') {
                    $stats['payees']++;
                } else {
                    $stats['impayees']++;
                }
            }
        } catch (Exception $e) {
            error_log("Erreur getStats: " . $e->getMessage());
        }

        return $stats;
    }

    public function generatePDF($id) {
        // Génération du PDF de la facture
        $facture = $this->getById($id);
        if (!$facture) return null;
        
        $data = [
            'numero' => 'FACT-' . date('Y') . '-' . str_pad($id, 5, '0', STR_PAD_LEFT),
            'date' => $facture->date_emission,
            'montant' => $facture->montant,
            'statut' => $facture->statut,
            'bien' => $facture->adresse,
            'locataire' => $facture->prenom . ' ' . $facture->nom,
            'email' => $facture->email,
            'mode_paiement' => $facture->mode_paiement
        ];
        
        return $data;
    }
}
?>