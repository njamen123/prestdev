<?php
session_start();
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

if (!isset($_SESSION['user'])) {
    header("Location: ../user/login.php");
    exit();
}

require_once __DIR__ . '/../../config/Database.php';
require_once __DIR__ . '/../../app/models/ChatMessage.php';
require_once __DIR__ . '/../../app/models/User.php';

$db = new Database();
$messageModel = new ChatMessage();
$userModel = new User();
$user = $_SESSION['user'];

// Récupérer les données utilisateur
$user_data = $userModel->getById($user->id);

// Statistiques pour la sidebar
$stats = (object)[
    'pending_contracts' => 0,
    'unread_messages' => 0
];

try {
    if (in_array($user->role, ['bailleur', 'agence', 'gerant', 'admin'])) {
        $s = $db->request("SELECT COUNT(*) as count FROM contrat WHERE id_bien IN (SELECT id_bien FROM bien WHERE id_proprietaire = ?) AND statut = 'en attente'", [$user->id]);
        $stats->pending_contracts = $db->recover($s, true)->count ?? 0;
    }
    
    // Compter les messages non lus
    $s = $db->request("SELECT COUNT(*) as count FROM messages WHERE id_utilisateur != ? AND (lu = 0 OR lu IS NULL) AND id_conversation IN (SELECT id_conversation FROM conversation_utilisateur WHERE id_utilisateur = ?)", [$user->id, $user->id]);
    $stats->unread_messages = $db->recover($s, true)->count ?? 0;
} catch (Exception $e) {
    error_log("Erreur stats : " . $e->getMessage());
}

// Créer une nouvelle conversation
if (isset($_POST['start_conversation']) && isset($_POST['target_user'])) {
    $conv_id = $messageModel->createConversation($user->id, $_POST['target_user']);
    if ($conv_id) {
        header("Location: chat.php?conv=" . $conv_id);
        exit();
    }
}

// Envoyer un message
if (isset($_POST['send_message']) && isset($_POST['conversation_id']) && !empty($_POST['message'])) {
    $messageModel->sendMessage($_POST['conversation_id'], $user->id, trim($_POST['message']));
    
    // Redirection pour éviter la resoumission du formulaire
    header("Location: chat.php?conv=" . $_POST['conversation_id']);
    exit();
}

// Récupérer les conversations
$conversations = $messageModel->getConversations($user->id);

// Récupérer les messages si une conversation est sélectionnée
$selected_conversation = isset($_GET['conv']) ? intval($_GET['conv']) : null;
$messages = [];
$contact = null;

if ($selected_conversation) {
    // Vérifier l'accès
    $check = $db->request("SELECT id_conversation FROM conversation_utilisateur WHERE id_conversation = ? AND id_utilisateur = ?", [$selected_conversation, $user->id]);
    if ($db->recover($check, true)) {
        // Marquer comme lu
        $messageModel->markAsRead($selected_conversation, $user->id);
        
        // Récupérer les messages
        $messages = $messageModel->getMessages($selected_conversation);
        
        // Récupérer l'autre participant
        $sql = "SELECT u.* FROM conversation_utilisateur cu 
                INNER JOIN utilisateur u ON cu.id_utilisateur = u.id 
                WHERE cu.id_conversation = ? AND cu.id_utilisateur != ?";
        $stmt = $db->request($sql, [$selected_conversation, $user->id]);
        $contact = $db->recover($stmt, true);
    } else {
        $selected_conversation = null;
    }
}

// Récupérer les autres utilisateurs
$other_users = $userModel->getAllExcept($user->id);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Messages - Agence Immo</title>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* ==================== VARIABLES PROJET ==================== */
        :root {
            --primary: #667eea;
            --primary-dark: #5a67d8;
            --primary-light: #eef2ff;
            --secondary: #764ba2;
            --success: #10b981;
            --danger: #ef4444;
            --warning: #f59e0b;
            --gray-50: #f9fafb;
            --gray-100: #f3f4f6;
            --gray-200: #e5e7eb;
            --gray-300: #d1d5db;
            --gray-400: #9ca3af;
            --gray-500: #6b7280;
            --gray-600: #4b5563;
            --gray-700: #374151;
            --gray-800: #1f2937;
            --gray-900: #0f172a;
            --shadow-sm: 0 1px 2px 0 rgba(0, 0, 0, 0.05);
            --shadow-md: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
            --shadow-lg: 0 10px 15px -3px rgba(0, 0, 0, 0.1);
            --shadow-xl: 0 20px 25px -5px rgba(0, 0, 0, 0.1);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Roboto', sans-serif;
            background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
            height: 100vh;
            overflow: hidden;
        }

        /* ==================== LAYOUT PRINCIPAL ==================== */
        .dashboard {
            display: flex;
            height: 100vh;
            background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
        }

        /* ==================== SIDEBAR ==================== */
        .sidebar {
            width: 280px;
            background: linear-gradient(180deg, #1e293b 0%, #0f172a 100%);
            color: #fff;
            padding: 30px 0;
            box-shadow: 2px 0 20px rgba(0, 0, 0, 0.3);
            position: fixed;
            height: 100vh;
            overflow-y: auto;
            z-index: 1000;
        }

        .sidebar::-webkit-scrollbar {
            width: 6px;
        }

        .sidebar::-webkit-scrollbar-track {
            background: transparent;
        }

        .sidebar::-webkit-scrollbar-thumb {
            background: #334155;
            border-radius: 3px;
        }

        .sidebar-header {
            padding: 0 20px 30px;
            border-bottom: 1px solid #334155;
            margin-bottom: 20px;
            text-align: center;
        }

        .sidebar-header h2 {
            font-size: 24px;
            font-weight: 700;
            color: #fff;
            margin-bottom: 5px;
        }

        .sidebar-role {
            font-size: 12px;
            color: #94a3b8;
            text-transform: uppercase;
            letter-spacing: 1px;
            padding: 8px 12px;
            background: rgba(102, 126, 234, 0.1);
            border-radius: 6px;
            display: inline-block;
            margin-top: 10px;
        }

        .sidebar-menu {
            display: flex;
            flex-direction: column;
            gap: 5px;
        }

        .menu-section {
            padding: 20px 0 0;
        }

        .menu-section-title {
            padding: 0 20px 10px;
            font-size: 11px;
            color: #64748b;
            text-transform: uppercase;
            letter-spacing: 1px;
            font-weight: 700;
        }

        .sidebar a {
            display: flex;
            align-items: center;
            gap: 12px;
            color: #cbd5e1;
            text-decoration: none;
            padding: 14px 20px;
            transition: all 0.3s ease;
            border-left: 3px solid transparent;
            position: relative;
        }

        .sidebar a:hover {
            background: rgba(102, 126, 234, 0.15);
            color: #fff;
            border-left-color: var(--primary);
            padding-left: 25px;
        }

        .sidebar a.active {
            background: rgba(102, 126, 234, 0.2);
            color: var(--primary);
            border-left-color: var(--primary);
        }

        .sidebar .badge {
            margin-left: auto;
            background: var(--danger);
            padding: 2px 8px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: 700;
            color: white;
        }

        /* ==================== CONTENU PRINCIPAL ==================== */
        .content {
            flex: 1;
            margin-left: 280px;
            height: 100vh;
            display: flex;
            flex-direction: column;
            background: white;
        }

        /* ==================== HEADER DU CHAT ==================== */
        .chat-header {
            background: white;
            padding: 15px 25px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            box-shadow: var(--shadow-md);
            z-index: 10;
            border-bottom: 1px solid var(--gray-200);
        }

        .chat-header-left {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .chat-header-left .avatar {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 22px;
            font-weight: 700;
            color: white;
            text-transform: uppercase;
            box-shadow: var(--shadow-md);
        }

        .chat-header-left .info h2 {
            font-size: 18px;
            color: var(--gray-800);
            margin-bottom: 5px;
            font-weight: 600;
        }

        .chat-header-left .info p {
            font-size: 13px;
            color: var(--gray-500);
        }

        .chat-header-right {
            display: flex;
            gap: 20px;
        }

        .chat-header-right i {
            font-size: 20px;
            color: var(--gray-600);
            cursor: pointer;
            padding: 8px;
            border-radius: 50%;
            transition: all 0.2s;
        }

        .chat-header-right i:hover {
            background: var(--gray-100);
            color: var(--primary);
        }

        /* ==================== ZONE DES MESSAGES ==================== */
        .messages-container {
            flex: 1;
            overflow-y: auto;
            padding: 25px;
            background: var(--gray-50);
            background-image: url('data:image/svg+xml;utf8,<svg xmlns="http://www.w3.org/2000/svg" width="40" height="40" viewBox="0 0 40 40" opacity="0.03"><path d="M20 0c-11 0-20 9-20 20s9 20 20 20 20-9 20-20-9-20-20-20z" fill="%23667eea"/></svg>');
        }

        .messages-container::-webkit-scrollbar {
            width: 6px;
        }

        .messages-container::-webkit-scrollbar-track {
            background: transparent;
        }

        .messages-container::-webkit-scrollbar-thumb {
            background: var(--gray-300);
            border-radius: 3px;
        }

        /* ==================== MESSAGES ==================== */
        .message-wrapper {
            display: flex;
            flex-direction: column;
            margin-bottom: 15px;
            animation: fadeIn 0.3s ease;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .message {
            display: flex;
            max-width: 65%;
        }

        .message.sent {
            align-self: flex-end;
            margin-left: auto;
        }

        .message.received {
            align-self: flex-start;
        }

        .message-bubble {
            padding: 12px 18px;
            border-radius: 18px;
            position: relative;
            word-wrap: break-word;
            box-shadow: var(--shadow-sm);
            font-size: 14px;
            line-height: 1.5;
        }

        .message.sent .message-bubble {
            background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
            color: white;
            border-bottom-right-radius: 4px;
        }

        .message.received .message-bubble {
            background: white;
            color: var(--gray-800);
            border-bottom-left-radius: 4px;
            border: 1px solid var(--gray-200);
        }

        .message-sender {
            font-size: 12px;
            font-weight: 600;
            color: var(--primary);
            margin-bottom: 5px;
            margin-left: 5px;
        }

        .message-time {
            font-size: 11px;
            color: rgba(255,255,255,0.8);
            margin-top: 5px;
            text-align: right;
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: 5px;
        }

        .message.received .message-time {
            color: var(--gray-500);
        }

        .message-tick {
            font-size: 14px;
        }

        .message.sent .message-tick {
            color: rgba(255,255,255,0.9);
        }

        /* ==================== DATE SEPARATOR ==================== */
        .date-divider {
            text-align: center;
            margin: 20px 0;
        }

        .date-divider span {
            background: var(--primary-light);
            padding: 6px 20px;
            border-radius: 20px;
            font-size: 12px;
            color: var(--primary-dark);
            font-weight: 500;
            box-shadow: var(--shadow-sm);
            display: inline-block;
        }

        /* ==================== ZONE DE SAISIE ==================== */
        .message-input-area {
            background: white;
            padding: 15px 25px;
            display: flex;
            align-items: center;
            gap: 15px;
            border-top: 1px solid var(--gray-200);
            box-shadow: 0 -2px 10px rgba(0,0,0,0.02);
        }

        .message-input-area .emoji-btn,
        .message-input-area .attach-btn {
            background: none;
            border: none;
            font-size: 24px;
            color: var(--gray-500);
            cursor: pointer;
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            transition: all 0.2s;
        }

        .message-input-area .emoji-btn:hover,
        .message-input-area .attach-btn:hover {
            background: var(--gray-100);
            color: var(--primary);
        }

        .message-input-form {
            flex: 1;
            display: flex;
            background: var(--gray-100);
            border-radius: 30px;
            padding: 5px 10px 5px 20px;
            align-items: center;
            border: 1px solid var(--gray-200);
            transition: all 0.2s;
        }

        .message-input-form:focus-within {
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

        .message-input-form input {
            flex: 1;
            border: none;
            padding: 12px 5px;
            font-size: 14px;
            background: transparent;
            outline: none;
            color: var(--gray-800);
        }

        .message-input-form input::placeholder {
            color: var(--gray-400);
        }

        .message-input-form button {
            background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
            color: white;
            border: none;
            width: 45px;
            height: 45px;
            border-radius: 50%;
            cursor: pointer;
            font-size: 18px;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.2s;
            box-shadow: var(--shadow-md);
        }

        .message-input-form button:hover {
            transform: scale(1.05);
            box-shadow: var(--shadow-lg);
        }

        /* ==================== LISTE DES CHATS ==================== */
        .chats-sidebar {
            width: 350px;
            background: white;
            border-right: 1px solid var(--gray-200);
            display: flex;
            flex-direction: column;
            height: 100vh;
            box-shadow: 2px 0 10px rgba(0,0,0,0.02);
        }

        .chats-header {
            background: white;
            padding: 20px;
            border-bottom: 1px solid var(--gray-200);
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .chats-header h3 {
            font-size: 20px;
            font-weight: 600;
            color: var(--gray-800);
        }

        .chats-header-actions {
            display: flex;
            gap: 15px;
        }

        .chats-header-actions i {
            font-size: 18px;
            color: var(--gray-600);
            cursor: pointer;
            padding: 8px;
            border-radius: 50%;
            transition: all 0.2s;
        }

        .chats-header-actions i:hover {
            background: var(--gray-100);
            color: var(--primary);
        }

        .chat-search {
            padding: 15px;
            background: var(--gray-50);
        }

        .chat-search input {
            width: 100%;
            padding: 12px 20px;
            border: 1px solid var(--gray-200);
            border-radius: 30px;
            background: white;
            font-size: 14px;
            outline: none;
            transition: all 0.2s;
        }

        .chat-search input:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

        .chats-list {
            flex: 1;
            overflow-y: auto;
            background: white;
        }

        .chats-list::-webkit-scrollbar {
            width: 6px;
        }

        .chats-list::-webkit-scrollbar-track {
            background: transparent;
        }

        .chats-list::-webkit-scrollbar-thumb {
            background: var(--gray-300);
            border-radius: 3px;
        }

        .chat-item {
            display: flex;
            padding: 15px 20px;
            gap: 15px;
            cursor: pointer;
            transition: all 0.2s;
            border-bottom: 1px solid var(--gray-100);
            text-decoration: none;
            color: inherit;
        }

        .chat-item:hover {
            background: var(--gray-50);
        }

        .chat-item.active {
            background: var(--primary-light);
            border-left: 3px solid var(--primary);
        }

        .chat-item-avatar {
            width: 55px;
            height: 55px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 22px;
            font-weight: 700;
            color: white;
            text-transform: uppercase;
            flex-shrink: 0;
            box-shadow: var(--shadow-sm);
        }

        .chat-item-content {
            flex: 1;
            min-width: 0;
        }

        .chat-item-header {
            display: flex;
            justify-content: space-between;
            margin-bottom: 8px;
        }

        .chat-item-name {
            font-weight: 600;
            font-size: 15px;
            color: var(--gray-800);
        }

        .chat-item-time {
            font-size: 11px;
            color: var(--gray-500);
        }

        .chat-item-preview {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .chat-item-message {
            font-size: 13px;
            color: var(--gray-600);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            max-width: 180px;
        }

        .chat-item-badge {
            background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
            color: white;
            font-size: 11px;
            font-weight: 700;
            padding: 3px 8px;
            border-radius: 12px;
            min-width: 20px;
            text-align: center;
            box-shadow: var(--shadow-sm);
        }

        /* ==================== NOUVELLE DISCUSSION ==================== */
        .new-chat-section {
            padding: 20px;
            border-top: 1px solid var(--gray-200);
            background: white;
        }

        .new-chat-title {
            font-size: 13px;
            color: var(--gray-600);
            font-weight: 600;
            margin-bottom: 15px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .new-chat-title i {
            color: var(--primary);
            margin-right: 8px;
        }

        .users-list {
            max-height: 150px;
            overflow-y: auto;
        }

        .users-list::-webkit-scrollbar {
            width: 4px;
        }

        .users-list::-webkit-scrollbar-thumb {
            background: var(--gray-300);
            border-radius: 2px;
        }

        .user-button {
            width: 100%;
            padding: 12px 15px;
            margin-bottom: 8px;
            background: var(--gray-50);
            border: 1px solid var(--gray-200);
            border-radius: 12px;
            cursor: pointer;
            text-align: left;
            font-size: 14px;
            color: var(--gray-700);
            transition: all 0.2s;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .user-button:hover {
            background: var(--primary-light);
            border-color: var(--primary);
            color: var(--primary-dark);
        }

        .user-button i {
            color: var(--primary);
            font-size: 14px;
        }

        /* ==================== ETATS VIDES ==================== */
        .no-chat-selected {
            flex: 1;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            background: var(--gray-50);
            color: var(--gray-600);
            padding: 40px;
        }

        .no-chat-selected i {
            font-size: 80px;
            color: var(--primary);
            margin-bottom: 20px;
            opacity: 0.3;
        }

        .no-chat-selected h2 {
            font-size: 24px;
            color: var(--gray-700);
            margin-bottom: 10px;
            font-weight: 600;
        }

        .no-chat-selected p {
            color: var(--gray-500);
            text-align: center;
        }

        /* ==================== EMOJI PICKER ==================== */
        .emoji-picker {
            position: absolute;
            bottom: 90px;
            left: 320px;
            background: white;
            border-radius: 16px;
            box-shadow: var(--shadow-xl);
            display: grid;
            grid-template-columns: repeat(6, 1fr);
            gap: 8px;
            padding: 20px;
            z-index: 1000;
            max-width: 300px;
            display: none;
            border: 1px solid var(--gray-200);
        }

        .emoji-picker.active {
            display: grid;
            animation: slideUp 0.2s ease;
        }

        @keyframes slideUp {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .emoji-picker div {
            text-align: center;
            font-size: 28px;
            padding: 8px;
            cursor: pointer;
            border-radius: 12px;
            transition: all 0.2s;
        }

        .emoji-picker div:hover {
            background: var(--primary-light);
            transform: scale(1.1);
        }

        /* ==================== MENU CONTEXTUEL ==================== */
        .context-menu {
            position: fixed;
            background: white;
            border-radius: 12px;
            box-shadow: var(--shadow-xl);
            padding: 8px 0;
            z-index: 2000;
            display: none;
            min-width: 180px;
            border: 1px solid var(--gray-200);
        }

        .context-menu.active {
            display: block;
            animation: fadeIn 0.1s ease;
        }

        .context-menu button {
            display: block;
            width: 100%;
            padding: 12px 20px;
            border: none;
            background: none;
            text-align: left;
            cursor: pointer;
            font-size: 14px;
            color: var(--gray-700);
            transition: all 0.2s;
        }

        .context-menu button:hover {
            background: var(--primary-light);
            color: var(--primary);
        }

        .context-menu button i {
            width: 20px;
            color: var(--primary);
            margin-right: 12px;
        }

        /* ==================== RESPONSIVE ==================== */
        @media (max-width: 1200px) {
            .sidebar {
                width: 240px;
            }
            .content {
                margin-left: 240px;
            }
        }

        @media (max-width: 992px) {
            .chats-sidebar {
                width: 300px;
            }
        }

        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
                transition: transform 0.3s;
                position: absolute;
            }
            .sidebar.active {
                transform: translateX(0);
            }
            .content {
                margin-left: 0;
            }
            .chats-sidebar {
                display: none;
            }
        }
    </style>
</head>
<body>
<div class="dashboard">
    <!-- Sidebar -->
    <aside class="sidebar">
        <div class="sidebar-header">
            <h2>🏢 Agence Immo</h2>
            <span class="sidebar-role"><?= ucfirst(htmlspecialchars($user->role)) ?></span>
        </div>
        <nav class="sidebar-menu">
            <div class="menu-section">
                <div class="menu-section-title">Principal</div>
                <a href="../user/profile.php"><i class="fas fa-home"></i> Tableau de bord</a>
            </div>

            <?php if (in_array($user->role, ['bailleur','agence','gerant','admin'])): ?>
            <div class="menu-section">
                <div class="menu-section-title">Gestion des biens</div>
                <a href="../bien/bien.php"><i class="fas fa-building"></i> Mes biens</a>
                <a href="../bien/edit.php"><i class="fas fa-plus-circle"></i> Ajouter un bien</a>
            </div>
            <?php endif; ?>

            <div class="menu-section">
                <div class="menu-section-title">Gestion</div>
                <a href="../contrat/mes-contrats.php"><i class="fas fa-file-contract"></i> Contrats <?php if($stats->pending_contracts>0): ?><span class="badge"><?= $stats->pending_contracts ?></span><?php endif; ?></a>
                <?php if ($user->role === 'locataire'): ?><a href="../paiement/mes-paiements.php"><i class="fas fa-credit-card"></i> Paiements</a><?php endif; ?>
            </div>

            <div class="menu-section">
                <div class="menu-section-title">Communication</div>
                <a href="chat.php" class="active"><i class="fas fa-comments"></i> Messages <?php if($stats->unread_messages>0): ?><span class="badge"><?= $stats->unread_messages ?></span><?php endif; ?></a>
            </div>

            <div class="menu-section">
                <div class="menu-section-title">Compte</div>
                <a href="../user/mon-profil.php"><i class="fas fa-user-circle"></i> Mon profil</a>
                <a href="../user/logout.php" style="color:#fca5a5;"><i class="fas fa-sign-out-alt"></i> Déconnexion</a>
            </div>
        </nav>
    </aside>

    <!-- Interface de chat -->
    <div class="content">
        <?php if ($selected_conversation && $contact): ?>
            <!-- Header du chat -->
            <div class="chat-header">
                <div class="chat-header-left">
                    <div class="avatar">
                        <?= strtoupper(substr($contact->prenom, 0, 1) . substr($contact->nom, 0, 1)) ?>
                    </div>
                    <div class="info">
                        <h2><?= htmlspecialchars($contact->prenom . ' ' . $contact->nom) ?></h2>
                        <p><i class="fas fa-circle" style="color: var(--success); font-size: 8px;"></i> <?= ucfirst($contact->role) ?></p>
                    </div>
                </div>
                <div class="chat-header-right">
                    <i class="fas fa-search" title="Rechercher"></i>
                    <i class="fas fa-phone-alt" title="Appel audio"></i>
                    <i class="fas fa-video" title="Appel vidéo"></i>
                    <i class="fas fa-ellipsis-v" title="Options"></i>
                </div>
            </div>

            <!-- Zone des messages -->
            <div class="messages-container" id="messagesContainer">
                <?php 
                $lastDate = '';
                if (!empty($messages)): 
                    foreach ($messages as $msg):
                        $currentDate = date('d/m/Y', strtotime($msg->date_envoi));
                        if ($lastDate !== $currentDate):
                            $lastDate = $currentDate;
                ?>
                            <div class="date-divider">
                                <span>
                                    <?php 
                                    $today = date('d/m/Y');
                                    $yesterday = date('d/m/Y', strtotime('-1 day'));
                                    if ($currentDate === $today) {
                                        echo "Aujourd'hui";
                                    } elseif ($currentDate === $yesterday) {
                                        echo "Hier";
                                    } else {
                                        echo date('d F Y', strtotime($msg->date_envoi));
                                    }
                                    ?>
                                </span>
                            </div>
                <?php 
                        endif;
                        
                        // Utiliser la colonne 'message' au lieu de 'contenu'
                        $messageContent = isset($msg->message) ? $msg->message : (isset($msg->contenu) ? $msg->contenu : '');
                ?>
                        <div class="message-wrapper">
                            <?php if ($msg->id_utilisateur != $user->id): ?>
                                <div class="message-sender"><?= htmlspecialchars($msg->prenom . ' ' . $msg->nom) ?></div>
                            <?php endif; ?>
                            <div class="message <?= ($msg->id_utilisateur == $user->id) ? 'sent' : 'received' ?>" 
                                data-message-id="<?= $msg->id_message ?>"
                                data-message-content="<?= htmlspecialchars($messageContent) ?>"
                                oncontextmenu="showContextMenu(event,this)">
                                <div class="message-bubble">
                                    <?= nl2br(htmlspecialchars($messageContent)) ?>
                                    <div class="message-time">
                                        <?= date('H:i', strtotime($msg->date_envoi)) ?>
                                        <?php if ($msg->id_utilisateur == $user->id): ?>
                                            <?php if (isset($msg->lu) && $msg->lu == 1): ?>
                                                <span class="message-tick">✓✓</span>
                                            <?php else: ?>
                                                <span class="message-tick">✓</span>
                                            <?php endif; ?>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                <?php 
                    endforeach;
                ?>
                
                <?php else: ?>
                    <div class="no-chat-selected" style="height: 100%;">
                        <i class="fas fa-comments"></i>
                        <h2>Bienvenue !</h2>
                        <p>Envoyez votre premier message à <?= htmlspecialchars($contact->prenom ?? '') ?></p>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Zone de saisie -->
            <div class="message-input-area">
                <button class="emoji-btn" id="emojiBtn"><i class="far fa-smile"></i></button>
                <button class="attach-btn"><i class="fas fa-paperclip"></i></button>
                <form class="message-input-form" method="POST" id="messageForm">
                    <input type="hidden" name="conversation_id" value="<?= $selected_conversation ?>">
                    <input type="text" name="message" placeholder="Tapez votre message..." autocomplete="off" id="messageInput" required>
                    <button type="submit" name="send_message"><i class="fas fa-paper-plane"></i></button>
                </form>
                
                <!-- Emoji Picker -->
                <div class="emoji-picker" id="emojiPicker">
                    <div>😊</div><div>😂</div><div>❤️</div><div>👍</div><div>😍</div><div>😘</div>
                    <div>🎉</div><div>😢</div><div>😡</div><div>🔥</div><div>💯</div><div>👏</div>
                    <div>🙏</div><div>💪</div><div>🤔</div><div>😎</div><div>🥰</div><div>😇</div>
                    <div>😴</div><div>🥳</div><div>🤯</div><div>🥺</div><div>🤩</div><div>🤗</div>
                </div>
            </div>
        <?php else: ?>
            <!-- Aucune conversation sélectionnée -->
            <div class="no-chat-selected">
                <i class="fas fa-comments"></i>
                <h2>Messages</h2>
                <p>Sélectionnez une conversation à gauche ou démarrez-en une nouvelle</p>
            </div>
        <?php endif; ?>
    </div>

    <!-- Liste des conversations (sidebar droite) -->
    <div class="chats-sidebar">
        <div class="chats-header">
            <h3>Discussions</h3>
            <div class="chats-header-actions">
                <i class="fas fa-comment" title="Nouvelle discussion"></i>
                <i class="fas fa-sliders-h" title="Filtrer"></i>
            </div>
        </div>
        
        <div class="chat-search">
            <input type="text" placeholder="Rechercher une discussion..." id="searchChats">
        </div>

        <div class="chats-list" id="chatsList">
            <?php if (!empty($conversations)): ?>
                <?php foreach ($conversations as $conv): 
                    $lastMsgDate = $conv->last_message_date ?? $conv->date_creation;
                    $timeDiff = time() - strtotime($lastMsgDate);
                    
                    if ($timeDiff < 60) {
                        $timeDisplay = "À l'instant";
                    } elseif ($timeDiff < 3600) {
                        $minutes = floor($timeDiff / 60);
                        $timeDisplay = $minutes . ' min';
                    } elseif ($timeDiff < 86400) {
                        $hours = floor($timeDiff / 3600);
                        $timeDisplay = $hours . ' h';
                    } elseif ($timeDiff < 604800) {
                        $days = floor($timeDiff / 86400);
                        $timeDisplay = $days . ' j';
                    } else {
                        $timeDisplay = date('d/m', strtotime($lastMsgDate));
                    }
                    
                    $unread = isset($conv->unread) ? $conv->unread : 0;
                ?>
                    <a href="chat.php?conv=<?= $conv->id_conversation ?>" class="chat-item <?= ($selected_conversation == $conv->id_conversation) ? 'active' : '' ?>">
                        <div class="chat-item-avatar">
                            <?= strtoupper(substr(preg_replace('/[^a-zA-Z]/', '', $conv->participants), 0, 1)) ?>
                        </div>
                        <div class="chat-item-content">
                            <div class="chat-item-header">
                                <span class="chat-item-name"><?= htmlspecialchars(substr($conv->participants, 0, 25)) ?></span>
                                <span class="chat-item-time"><?= $timeDisplay ?></span>
                            </div>
                            <div class="chat-item-preview">
                                <span class="chat-item-message">
                                    <?php if ($conv->last_message): ?>
                                        <?= htmlspecialchars(substr($conv->last_message, 0, 40)) ?>
                                        <?= strlen($conv->last_message) > 40 ? '...' : '' ?>
                                    <?php else: ?>
                                        <span style="color: var(--gray-400);">Aucun message</span>
                                    <?php endif; ?>
                                </span>
                                <?php if ($unread > 0): ?>
                                    <span class="chat-item-badge"><?= $unread ?></span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </a>
                <?php endforeach; ?>
            <?php else: ?>
                <div style="text-align: center; padding: 40px 20px; color: var(--gray-500);">
                    <i class="fas fa-inbox" style="font-size: 48px; margin-bottom: 15px; opacity: 0.3;"></i>
                    <p>Aucune discussion</p>
                    <p style="font-size: 12px;">Démarrez une nouvelle conversation</p>
                </div>
            <?php endif; ?>
        </div>

        <!-- Nouvelle discussion -->
        <?php if (!empty($other_users)): ?>
            <div class="new-chat-section">
                <div class="new-chat-title">
                    <i class="fas fa-user-plus"></i> Nouvelle discussion
                </div>
                <div class="users-list">
                    <?php foreach (array_slice($other_users, 0, 8) as $ou): ?>
                        <form method="POST" style="display: inline; width: 100%;">
                            <input type="hidden" name="target_user" value="<?= $ou->id ?>">
                            <button type="submit" name="start_conversation" class="user-button">
                                <i class="fas fa-plus-circle"></i> 
                                <?= htmlspecialchars($ou->prenom . ' ' . $ou->nom) ?>
                                <small style="color: var(--gray-500); margin-left: auto;"><?= ucfirst(substr($ou->role, 0, 1)) ?></small>
                            </button>
                        </form>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <!-- Menu contextuel (clic droit) -->
    <div class="context-menu" id="contextMenu">
        <button id="copyMessage"><i class="fas fa-copy"></i> Copier</button>
        <button id="replyMessage"><i class="fas fa-reply"></i> Répondre</button>
        <button id="deleteMessage"><i class="fas fa-trash"></i> Supprimer</button>
        <button id="forwardMessage"><i class="fas fa-share"></i> Transférer</button>
    </div>
</div>

<script>
    // Variables globales
    let selectedMessage = null;
    let selectedMessageContent = '';
    const currentUser = <?= $user->id ?>;
    const currentConv = <?= $selected_conversation ?: 0 ?>;

    // Auto-scroll vers le bas au chargement
    document.addEventListener('DOMContentLoaded', function() {
        const messagesContainer = document.getElementById('messagesContainer');
        if (messagesContainer) {
            messagesContainer.scrollTop = messagesContainer.scrollHeight;
        }
        
        // Focus sur l'input
        const messageInput = document.getElementById('messageInput');
        if (messageInput) {
            messageInput.focus();
        }
    });

    // Recherche dans les conversations
    const searchChats = document.getElementById('searchChats');
    if (searchChats) {
        searchChats.addEventListener('input', function(e) {
            const searchTerm = e.target.value.toLowerCase().trim();
            const chatItems = document.querySelectorAll('.chat-item');
            
            chatItems.forEach(item => {
                const name = item.querySelector('.chat-item-name')?.textContent.toLowerCase() || '';
                const message = item.querySelector('.chat-item-message')?.textContent.toLowerCase() || '';
                
                if (name.includes(searchTerm) || message.includes(searchTerm)) {
                    item.style.display = 'flex';
                } else {
                    item.style.display = 'none';
                }
            });
        });
    }

    // Emoji Picker
    const emojiBtn = document.getElementById('emojiBtn');
    const emojiPicker = document.getElementById('emojiPicker');
    const messageInput = document.getElementById('messageInput');

    if (emojiBtn) {
        emojiBtn.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            emojiPicker.classList.toggle('active');
            
            // Positionner le picker
            const rect = emojiBtn.getBoundingClientRect();
            emojiPicker.style.left = rect.left + 'px';
            emojiPicker.style.bottom = (window.innerHeight - rect.top + 10) + 'px';
        });
    }

    // Ajouter emoji au message
    document.querySelectorAll('.emoji-picker div').forEach(emoji => {
        emoji.addEventListener('click', function() {
            if (messageInput) {
                messageInput.value += this.textContent;
                messageInput.focus();
                emojiPicker.classList.remove('active');
            }
        });
    });

    // Fermer l'emoji picker
    document.addEventListener('click', function(e) {
        if (emojiPicker && !emojiPicker.contains(e.target) && !emojiBtn?.contains(e.target)) {
            emojiPicker.classList.remove('active');
        }
    });

    // Menu contextuel
    const contextMenu = document.getElementById('contextMenu');

    window.showContextMenu = function(event, element) {
        event.preventDefault();
        selectedMessage = element;
        selectedMessageContent = element.dataset.messageContent;
        
        contextMenu.style.left = event.pageX + 'px';
        contextMenu.style.top = event.pageY + 'px';
        contextMenu.classList.add('active');
    };

    document.addEventListener('click', function() {
        contextMenu.classList.remove('active');
    });

    // Copier message
    document.getElementById('copyMessage')?.addEventListener('click', function() {
        if (selectedMessageContent) {
            navigator.clipboard.writeText(selectedMessageContent).then(() => {
                alert('Message copié !');
            });
        }
        contextMenu.classList.remove('active');
    });

    // Répondre
    document.getElementById('replyMessage')?.addEventListener('click', function() {
        if (selectedMessageContent && messageInput) {
            messageInput.value = `"${selectedMessageContent}"\n\n`;
            messageInput.focus();
        }
        contextMenu.classList.remove('active');
    });

    // Supprimer (simulé)
    document.getElementById('deleteMessage')?.addEventListener('click', function() {
        if (selectedMessage) {
            const isSent = selectedMessage.classList.contains('sent');
            if (isSent) {
                if (confirm('Supprimer ce message ?')) {
                    selectedMessage.closest('.message-wrapper').remove();
                }
            } else {
                alert('Vous ne pouvez supprimer que vos propres messages');
            }
        }
        contextMenu.classList.remove('active');
    });

    // Entrée pour envoyer
    if (messageInput) {
        messageInput.addEventListener('keypress', function(e) {
            if (e.key === 'Enter' && !e.shiftKey) {
                e.preventDefault();
                document.getElementById('messageForm').submit();
            }
        });
    }
</script>
</body>
</html>