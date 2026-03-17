<?php
require_once __DIR__ . '/../../config/Database.php';

class ChatMessage {
    private $db;
    private $table = 'messages';

    public function __construct() {
        $this->db = new Database();
    }

    /**
     * Envoyer un message
     */
    public function sendMessage($conversation_id, $user_id, $message) {
        try {
            // Vérifier que la conversation existe
            $checkConv = $this->db->request(
                "SELECT id_conversation FROM conversation WHERE id_conversation = ?",
                [$conversation_id]
            );
            
            if (!$this->db->recover($checkConv, true)) {
                error_log("Erreur: Conversation $conversation_id n'existe pas");
                return false;
            }

            // Vérifier que l'utilisateur est dans la conversation
            $checkUser = $this->db->request(
                "SELECT id_conversation FROM conversation_utilisateur 
                 WHERE id_conversation = ? AND id_utilisateur = ?",
                [$conversation_id, $user_id]
            );
            
            if (!$this->db->recover($checkUser, true)) {
                error_log("Erreur: Utilisateur $user_id n'est pas dans la conversation $conversation_id");
                return false;
            }

            // Insérer le message
            $sql = "INSERT INTO messages (id_conversation, id_utilisateur, message, date_envoi, lu) 
                    VALUES (?, ?, ?, NOW(), 0)";
            
            $this->db->request($sql, [$conversation_id, $user_id, $message]);
            
            error_log("Message envoyé avec succès: conv=$conversation_id, user=$user_id");
            return true;
            
        } catch (Exception $e) {
            error_log("Erreur envoi message: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Récupérer les messages d'une conversation
     */
    public function getMessages($conversation_id) {
        try {
            $sql = "SELECT m.*, u.prenom, u.nom, u.role 
                    FROM messages m
                    INNER JOIN utilisateur u ON m.id_utilisateur = u.id
                    WHERE m.id_conversation = ?
                    ORDER BY m.date_envoi ASC";
            
            $stmt = $this->db->request($sql, [$conversation_id]);
            return $this->db->recover($stmt, false) ?: [];
            
        } catch (Exception $e) {
            error_log("Erreur récupération messages: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Marquer les messages comme lus
     */
    public function markAsRead($conversation_id, $user_id) {
        try {
            $this->db->request(
                "UPDATE messages SET lu = 1 
                 WHERE id_conversation = ? AND id_utilisateur != ?",
                [$conversation_id, $user_id]
            );
            return true;
        } catch (Exception $e) {
            error_log("Erreur marquage lecture: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Compter les messages non lus
     */
    public function getUnreadCount($user_id) {
        try {
            $sql = "SELECT COUNT(*) as total FROM messages m
                    WHERE m.id_utilisateur != ? AND (m.lu = 0 OR m.lu IS NULL)
                    AND m.id_conversation IN (
                        SELECT id_conversation 
                        FROM conversation_utilisateur 
                        WHERE id_utilisateur = ?
                    )";
            
            $stmt = $this->db->request($sql, [$user_id, $user_id]);
            $result = $this->db->recover($stmt, true);
            return $result->total ?? 0;
            
        } catch (Exception $e) {
            error_log("Erreur comptage messages non lus: " . $e->getMessage());
            return 0;
        }
    }

    /**
     * Récupérer les conversations d'un utilisateur
     */
    public function getConversations($user_id) {
        try {
            $sql = "SELECT 
                        c.id_conversation, 
                        c.date_creation,
                        c.statut,
                        (
                            SELECT GROUP_CONCAT(CONCAT(u2.prenom, ' ', u2.nom) SEPARATOR ', ') 
                            FROM conversation_utilisateur cu2 
                            INNER JOIN utilisateur u2 ON cu2.id_utilisateur = u2.id 
                            WHERE cu2.id_conversation = c.id_conversation 
                            AND cu2.id_utilisateur != ?
                        ) AS participants,
                        (
                            SELECT message FROM messages 
                            WHERE id_conversation = c.id_conversation 
                            ORDER BY date_envoi DESC LIMIT 1
                        ) AS last_message,
                        (
                            SELECT date_envoi FROM messages 
                            WHERE id_conversation = c.id_conversation 
                            ORDER BY date_envoi DESC LIMIT 1
                        ) AS last_message_date,
                        (
                            SELECT COUNT(*) FROM messages 
                            WHERE id_conversation = c.id_conversation 
                            AND id_utilisateur != ? AND (lu = 0 OR lu IS NULL)
                        ) AS unread
                    FROM conversation c
                    INNER JOIN conversation_utilisateur cu ON c.id_conversation = cu.id_conversation
                    WHERE cu.id_utilisateur = ?
                    ORDER BY IFNULL(last_message_date, c.date_creation) DESC";
            
            $stmt = $this->db->request($sql, [$user_id, $user_id, $user_id]);
            return $this->db->recover($stmt, false) ?: [];
            
        } catch (Exception $e) {
            error_log("Erreur récupération conversations: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Créer une nouvelle conversation
     */
    public function createConversation($user1_id, $user2_id) {
        try {
            // Vérifier si une conversation existe déjà
            $sql = "SELECT c.id_conversation
                    FROM conversation c
                    INNER JOIN conversation_utilisateur cu1 ON c.id_conversation = cu1.id_conversation
                    INNER JOIN conversation_utilisateur cu2 ON c.id_conversation = cu2.id_conversation
                    WHERE cu1.id_utilisateur = ? AND cu2.id_utilisateur = ? 
                    AND cu1.id_utilisateur != cu2.id_utilisateur
                    LIMIT 1";
            
            $stmt = $this->db->request($sql, [$user1_id, $user2_id]);
            $existing = $this->db->recover($stmt, true);
            
            if ($existing && isset($existing->id_conversation)) {
                return $existing->id_conversation;
            }

            // Créer nouvelle conversation
            $this->db->request("INSERT INTO conversation (date_creation, statut) VALUES (NOW(), 'active')");
            $conv_id = $this->db->lastInsertId();

            if (!$conv_id) {
                error_log("Erreur: impossible de créer la conversation");
                return false;
            }

            // Ajouter les participants
            $this->db->request(
                "INSERT INTO conversation_utilisateur (id_conversation, id_utilisateur) VALUES (?, ?)",
                [$conv_id, $user1_id]
            );
            $this->db->request(
                "INSERT INTO conversation_utilisateur (id_conversation, id_utilisateur) VALUES (?, ?)",
                [$conv_id, $user2_id]
            );

            return $conv_id;
            
        } catch (Exception $e) {
            error_log("Erreur création conversation: " . $e->getMessage());
            return false;
        }
    }
}
?>