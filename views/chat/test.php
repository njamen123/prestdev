<?php
session_start();
require_once 'config/Database.php';
require_once 'app/models/ChatMessage.php';

// Activer l'affichage des erreurs
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

echo "<h2>Test d'envoi de message</h2>";

try {
    $db = new Database();
    $chat = new ChatMessage();
    
    // Test 1: Vérifier les tables
    echo "<h3>1. Vérification des tables :</h3>";
    
    $tables = ['conversation', 'conversation_utilisateur', 'messages', 'utilisateur'];
    foreach ($tables as $table) {
        $result = $db->request("SHOW TABLES LIKE '$table'");
        if ($db->recover($result, true)) {
            echo "✅ Table '$table' existe<br>";
            
            // Afficher la structure
            $desc = $db->request("DESCRIBE $table");
            $columns = $db->recover($desc, false);
            echo "   Colonnes : ";
            foreach ($columns as $col) {
                echo $col->Field . " (" . $col->Type . "), ";
            }
            echo "<br>";
        } else {
            echo "❌ Table '$table' n'existe pas<br>";
        }
    }
    
    // Test 2: Créer une conversation de test
    echo "<h3>2. Création d'une conversation de test :</h3>";
    
    // Prendre deux utilisateurs existants
    $users = $db->request("SELECT id FROM utilisateur LIMIT 2");
    $userList = $db->recover($users, false);
    
    if (count($userList) >= 2) {
        $user1 = $userList[0]->id;
        $user2 = $userList[1]->id;
        
        echo "Utilisateurs trouvés : $user1 et $user2<br>";
        
        $conv_id = $chat->createConversation($user1, $user2);
        
        if ($conv_id) {
            echo "✅ Conversation créée avec ID: $conv_id<br>";
            
            // Test 3: Envoyer un message
            echo "<h3>3. Test d'envoi de message :</h3>";
            
            $result = $chat->sendMessage($conv_id, $user1, "Message de test à " . date('H:i:s'));
            
            if ($result) {
                echo "✅ Message envoyé avec succès<br>";
                
                // Test 4: Récupérer les messages
                echo "<h3>4. Récupération des messages :</h3>";
                
                $messages = $chat->getMessages($conv_id);
                
                if (!empty($messages)) {
                    echo "✅ Messages récupérés (" . count($messages) . ")<br>";
                    foreach ($messages as $msg) {
                        echo "   - [" . $msg->date_envoi . "] " . 
                             ($msg->prenom ?? 'User') . ": " . 
                             $msg->contenu . "<br>";
                    }
                } else {
                    echo "❌ Aucun message récupéré<br>";
                }
                
            } else {
                echo "❌ Échec de l'envoi du message<br>";
            }
            
        } else {
            echo "❌ Échec de création de la conversation<br>";
        }
    } else {
        echo "❌ Pas assez d'utilisateurs dans la base<br>";
    }
    
} catch (Exception $e) {
    echo "❌ Erreur : " . $e->getMessage() . "<br>";
    echo "Fichier : " . $e->getFile() . " ligne " . $e->getLine() . "<br>";
}

echo "<h3>Session :</h3>";
echo "<pre>";
print_r($_SESSION);
echo "</pre>";
?>

<style>
    body { font-family: Arial; padding: 20px; }
    h2 { color: #333; }
    h3 { color: #667eea; margin-top: 20px; }
    .success { color: green; }
    .error { color: red; }
</style>