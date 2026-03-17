<?php
session_start();
ini_set('display_errors',1);
ini_set('display_startup_errors',1);
error_reporting(E_ALL);


// Vérification stricte de la session
if (!isset($_SESSION['user']) || !is_object($_SESSION['user']) || !isset($_SESSION['user']->id)) {
    error_log("Profile.php: Session invalide - redirection vers login");
    header("Location: login.php");
    exit();
}

$user = $_SESSION['user'];

// Vérification que l'utilisateur a bien un rôle
if (!isset($user->role)) {
    error_log("Profile.php: Rôle utilisateur manquant");
    header("Location: login.php");
    exit();
}

// ... reste du code ...
if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit();
}

require_once __DIR__ . '/../../config/Database.php';

$user = $_SESSION['user'];
$db = new Database();

// ajout chemins images absolus depuis la racine web
$imgBase = '/Agence_immo2/public/images/biens/';
$imgDefault = '/Agence_immo2/public/images/default.jpg';

// === INITIALISATION DES VARIABLES ===
$q = trim($_GET['q'] ?? '');
$search_results = [];
$stats = (object)[
    'properties' => 0,
    'contracts' => 0,
    'revenue' => 0,
    'pending' => 0,
    'recent_properties' => [],
    'pending_contracts' => 0,
    'active_contracts' => 0,
    'amount_due' => 0,
    'my_contracts' => [],
    'upcoming_payments' => [],
    'unread_messages' => 0
];

// === PROFIL UTILISATEUR ===
$stmt = $db->request("SELECT * FROM utilisateur WHERE id = ?", [$user->id]);
$user_data = $db->recover($stmt, true) ?: $user;

// === STATS SELON RÔLE ===
try {
    if (in_array($user->role, ['bailleur','agence','gerant','admin'])) {
        $stmt = $db->request("SELECT COUNT(*) as count FROM bien WHERE id_proprietaire = ?", [$user->id]);
        $stats->properties = $db->recover($stmt, true)->count ?? 0;

        $stmt = $db->request("SELECT COUNT(*) as count FROM contrat WHERE id_bien IN (SELECT id_bien FROM bien WHERE id_proprietaire = ?)", [$user->id]);
        $stats->contracts = $db->recover($stmt, true)->count ?? 0;

        $stmt = $db->request("SELECT SUM(montant) as total FROM paiement WHERE statut = 'payé' AND id_contrat IN (SELECT id_contrat FROM contrat WHERE id_bien IN (SELECT id_bien FROM bien WHERE id_proprietaire = ?))", [$user->id]);
        $stats->revenue = $db->recover($stmt, true)->total ?? 0;

        $stmt = $db->request("SELECT COUNT(*) as count FROM paiement WHERE statut = 'en attente' AND id_contrat IN (SELECT id_contrat FROM contrat WHERE id_bien IN (SELECT id_bien FROM bien WHERE id_proprietaire = ?))", [$user->id]);
        $stats->pending = $db->recover($stmt, true)->count ?? 0;

        $stmt = $db->request("SELECT * FROM bien WHERE id_proprietaire = ? ORDER BY id_bien DESC LIMIT 5", [$user->id]);
        $stats->recent_properties = $db->recover($stmt, false) ?: [];

        $stmt = $db->request("SELECT COUNT(*) as count FROM contrat WHERE id_bien IN (SELECT id_bien FROM bien WHERE id_proprietaire = ?) AND statut = 'en attente'", [$user->id]);
        $stats->pending_contracts = $db->recover($stmt, true)->count ?? 0;
    }

    if ($user->role === 'locataire') {
        $stmt = $db->request("SELECT COUNT(*) as count FROM contrat WHERE id_locataire = ?", [$user->id]);
        $stats->contracts = $db->recover($stmt, true)->count ?? 0;

        $stmt = $db->request("SELECT COUNT(*) as count FROM contrat WHERE id_locataire = ? AND statut = 'actif'", [$user->id]);
        $stats->active_contracts = $db->recover($stmt, true)->count ?? 0;

        $stmt = $db->request("SELECT COUNT(*) as count FROM paiement WHERE statut = 'en attente' AND id_contrat IN (SELECT id_contrat FROM contrat WHERE id_locataire = ?)", [$user->id]);
        $stats->pending = $db->recover($stmt, true)->count ?? 0;

        $stmt = $db->request("SELECT SUM(montant) as total FROM paiement WHERE statut = 'en attente' AND id_contrat IN (SELECT id_contrat FROM contrat WHERE id_locataire = ?)", [$user->id]);
        $stats->amount_due = $db->recover($stmt, true)->total ?? 0;

        $stmt = $db->request("SELECT c.*, b.adresse, b.type, b.image, u.nom, u.prenom FROM contrat c JOIN bien b ON c.id_bien = b.id_bien JOIN utilisateur u ON b.id_proprietaire = u.id WHERE c.id_locataire = ? ORDER BY c.date_debut DESC LIMIT 5", [$user->id]);
        $stats->my_contracts = $db->recover($stmt, false) ?: [];

        $stmt = $db->request("SELECT c.*, b.adresse, p.montant, p.date_paiement, p.statut FROM contrat c JOIN bien b ON c.id_bien = b.id_bien LEFT JOIN paiement p ON c.id_contrat = p.id_contrat WHERE c.id_locataire = ? AND c.statut = 'actif' AND p.date_paiement <= DATE_ADD(NOW(), INTERVAL 30 DAY) ORDER BY p.date_paiement ASC LIMIT 5", [$user->id]);
        $stats->upcoming_payments = $db->recover($stmt, false) ?: [];
    }
} catch (Exception $e) {
    // silent fallback: laisse stats par défaut
}

// === DETECTION COLONNE 'lu' ET MESSAGES NON LUS ===
try {
    $req = $db->request("SELECT TABLE_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND COLUMN_NAME = 'lu' AND TABLE_NAME IN ('message','messages') LIMIT 1");
    $res = $db->recover($req, true);
    $tableWithLu = $res->TABLE_NAME ?? null;

    if ($tableWithLu === 'message') {
        $stmt = $db->request("SELECT COUNT(*) as count FROM message m WHERE m.lu = 0 AND EXISTS (SELECT 1 FROM conversation_utilisateur cu WHERE cu.id_conversation = m.id_conversation AND cu.id_utilisateur = ?)", [$user->id]);
        $stats->unread_messages = $db->recover($stmt, true)->count ?? 0;
    } elseif ($tableWithLu === 'messages') {
        $stmt = $db->request("SELECT COUNT(*) as count FROM messages WHERE id_utilisateur = ? AND lu = 0", [$user->id]);
        $stats->unread_messages = $db->recover($stmt, true)->count ?? 0;
    } else {
        $stats->unread_messages = 0;
    }
} catch (Exception $e) {
    $stats->unread_messages = 0;
}

// === RECHERCHE DE BIENS (GET q) ===
if ($q !== '') {
    $like = "%{$q}%";
    try {
        if (in_array($user->role, ['gerant','admin','agence'])) {
            $stmt = $db->request("SELECT * FROM bien WHERE adresse LIKE ? OR type LIKE ? OR description LIKE ? LIMIT 50", [$like, $like, $like]);
            $search_results = $db->recover($stmt, false) ?: [];
        } elseif ($user->role === 'bailleur') {
            $stmt = $db->request("SELECT * FROM bien WHERE id_proprietaire = ? AND (adresse LIKE ? OR type LIKE ? OR description LIKE ?) LIMIT 50", [$user->id, $like, $like, $like]);
            $search_results = $db->recover($stmt, false) ?: [];
        } else {
            $stmt = $db->request("SELECT * FROM bien WHERE statut = 'disponible' AND (adresse LIKE ? OR type LIKE ? OR description LIKE ?) LIMIT 50", [$like, $like, $like]);
            $search_results = $db->recover($stmt, false) ?: [];
        }
    } catch (Exception $e) {
        $search_results = [];
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Tableau de bord - Agence Immo</title>
<link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Roboto', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
        }

        /* ==================== LAYOUT ==================== */
        .dashboard {
            display: flex;
            min-height: 100vh;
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
            border-left-color: #667eea;
            padding-left: 25px;
        }

        .sidebar a.active {
            background: rgba(102, 126, 234, 0.2);
            color: #667eea;
            border-left-color: #667eea;
        }

        .sidebar .badge {
            margin-left: auto;
            background: #ef4444;
            padding: 2px 8px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: 700;
        }

        /* ==================== CONTENT ==================== */
        .content {
            flex: 1;
            margin-left: 280px;
            padding: 40px;
            overflow-y: auto;
        }

        .content::-webkit-scrollbar {
            width: 8px;
        }

        .content::-webkit-scrollbar-track {
            background: transparent;
        }

        .content::-webkit-scrollbar-thumb {
            background: rgba(255, 255, 255, 0.2);
            border-radius: 4px;
        }

        /* ==================== PAGE HEADER ==================== */
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 40px;
            gap: 20px;
        }

        .header-left h1 {
            font-size: 36px;
            color: #fff;
            margin-bottom: 8px;
            font-weight: 700;
        }

        .header-left p {
            color: #e2e8f0;
            font-size: 16px;
        }

        .header-right {
            display: flex;
            gap: 15px;
            align-items: center;
        }

        .user-card {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            padding: 16px 24px;
            border-radius: 12px;
            border: 1px solid rgba(255, 255, 255, 0.2);
            color: #fff;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .user-card i {
            font-size: 24px;
            color: #667eea;
        }

        .user-card .info h3 {
            font-size: 14px;
            color: #94a3b8;
            font-weight: 500;
            margin-bottom: 4px;
        }

        .user-card .info p {
            font-size: 16px;
            color: #fff;
            font-weight: 600;
        }

        .btn-logout {
            background: rgba(239, 68, 68, 0.2);
            color: #fca5a5;
            border: 1px solid rgba(239, 68, 68, 0.4);
            padding: 12px 20px;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 8px;
            font-weight: 600;
        }

        .btn-logout:hover {
            background: rgba(239, 68, 68, 0.3);
            border-color: rgba(239, 68, 68, 0.6);
        }

        /* ==================== CARDS GRID ==================== */
        .cards-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
            gap: 25px;
            margin-bottom: 40px;
        }

        .card {
            background: #fff;
            border-radius: 16px;
            padding: 28px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.1);
            transition: all 0.3s ease;
            border: none;
            position: relative;
            overflow: hidden;
        }

        .card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, #667eea 0%, #764ba2 100%);
        }

        .card:hover {
            transform: translateY(-8px);
            box-shadow: 0 20px 50px rgba(0, 0, 0, 0.15);
        }

        .card-icon {
            font-size: 44px;
            margin-bottom: 16px;
            display: inline-block;
        }

        .card h3 {
            color: #1e293b;
            margin-bottom: 12px;
            font-size: 16px;
            font-weight: 600;
        }

        .card-value {
            font-size: 42px;
            font-weight: 700;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin: 16px 0;
        }

        .card p {
            color: #64748b;
            font-size: 14px;
        }

        .card.warning::before {
            background: linear-gradient(90deg, #f59e0b 0%, #f97316 100%);
        }

        .card.warning .card-value {
            background: linear-gradient(135deg, #f59e0b 0%, #f97316 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .card.success::before {
            background: linear-gradient(90deg, #10b981 0%, #059669 100%);
        }

        .card.success .card-value {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        /* ==================== SECTION TITLE ==================== */
        .section-title {
            font-size: 24px;
            font-weight: 700;
            color: #fff;
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .section-title i {
            font-size: 28px;
            color: #667eea;
        }

        /* ==================== TABLES ==================== */
        .table-container {
            background: #fff;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.1);
            margin-bottom: 40px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        thead {
            background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);
        }

        th {
            padding: 18px 24px;
            text-align: left;
            font-weight: 700;
            color: #475569;
            border-bottom: 2px solid #e2e8f0;
            font-size: 13px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        td {
            padding: 18px 24px;
            border-bottom: 1px solid #e2e8f0;
            color: #475569;
            font-size: 14px;
        }

        tbody tr:hover {
            background: #f8fafc;
        }

        tbody tr:last-child td {
            border-bottom: none;
        }

        .status-badge {
            display: inline-block;
            padding: 8px 14px;
            border-radius: 8px;
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .status-actif {
            background: #d1fae5;
            color: #065f46;
        }

        .status-en-attente {
            background: #fef3c7;
            color: #78350f;
        }

        .status-payé {
            background: #d1fae5;
            color: #065f46;
        }

        .status-termine {
            background: #fee2e2;
            color: #7f1d1d;
        }

        .action-btn {
            display: inline-block;
            padding: 10px 18px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: #fff;
            text-decoration: none;
            border-radius: 8px;
            font-size: 12px;
            font-weight: 600;
            transition: all 0.3s ease;
            cursor: pointer;
            border: none;
        }

        .action-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(102, 126, 234, 0.3);
        }

        .property-item {
            display: flex;
            gap: 16px;
            padding: 16px 0;
            border-bottom: 1px solid #e2e8f0;
            align-items: start;
        }

        .property-item:last-child {
            border-bottom: none;
        }

        .property-image {
            width: 100px;
            height: 100px;
            border-radius: 12px;
            object-fit: cover;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        }

        .property-info {
            flex: 1;
        }

        .property-info h4 {
            color: #1e293b;
            margin-bottom: 4px;
            font-size: 16px;
            font-weight: 600;
        }

        .property-info p {
            color: #64748b;
            font-size: 13px;
            margin-bottom: 8px;
        }

        .property-price {
            color: #667eea;
            font-weight: 700;
            font-size: 14px;
        }

        /* ==================== EMPTY STATE ==================== */
        .empty-state {
            text-align: center;
            padding: 60px 24px;
            color: #64748b;
        }

        .empty-state i {
            font-size: 64px;
            color: #cbd5e1;
            margin-bottom: 20px;
        }

        .empty-state h3 {
            color: #1e293b;
            margin-bottom: 10px;
            font-size: 18px;
        }

        /* ==================== ACTION BUTTONS ==================== */
        .action-buttons {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 40px;
        }

        .btn {
            padding: 16px 24px;
            border-radius: 10px;
            text-decoration: none;
            font-weight: 600;
            text-align: center;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            cursor: pointer;
            border: none;
            font-size: 15px;
        }

        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: #fff;
            box-shadow: 0 10px 25px rgba(102, 126, 234, 0.3);
        }

        .btn-primary:hover {
            transform: translateY(-3px);
            box-shadow: 0 15px 35px rgba(102, 126, 234, 0.4);
        }

        /* ==================== RESPONSIVE ==================== */
        @media (max-width: 1200px) {
            .sidebar {
                width: 240px;
            }

            .content {
                margin-left: 240px;
                padding: 30px;
            }

            .cards-grid {
                grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            }
        }

        @media (max-width: 768px) {
            .sidebar {
                width: 100%;
                height: auto;
                position: relative;
                padding: 20px 0;
            }

            .content {
                margin-left: 0;
                padding: 20px;
            }

            .page-header {
                flex-direction: column;
            }

            .header-right {
                width: 100%;
                flex-direction: column;
            }

            .user-card,
            .btn-logout {
                width: 100%;
                justify-content: center;
            }

            .cards-grid {
                grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
                gap: 15px;
            }

            .card {
                padding: 20px;
            }

            .card-value {
                font-size: 32px;
            }

            .cards-grid table {
                font-size: 12px;
            }

            th, td {
                padding: 12px 16px;
            }

            .action-buttons {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 480px) {
            .header-left h1 {
                font-size: 28px;
            }

            .section-title {
                font-size: 20px;
            }

            .cards-grid {
                grid-template-columns: 1fr;
            }

            .card-icon {
                font-size: 36px;
            }

            .card-value {
                font-size: 28px;
            }

            .property-image {
                width: 80px;
                height: 80px;
            }

            table {
                font-size: 12px;
            }

            th, td {
                padding: 10px 12px;
            }
        }
    </style>
</head>
<body>
<div class="dashboard">
    <!-- SIDEBAR (unique, propre) -->
    <aside class="sidebar">
        <div class="sidebar-header">
            <h2>🏢 Agence Immo</h2>
            <span class="sidebar-role"><?= ucfirst(htmlspecialchars($user->role)) ?></span>
        </div>
        <nav class="sidebar-menu">
            <div class="menu-section">
                <div class="menu-section-title">Principal</div>
                <a href="profile.php" class="active"><i class="fas fa-home"></i> Tableau de bord</a>
            </div>

            <?php if (in_array($user->role, ['bailleur','agence','gerant','admin'])): ?>
            <div class="menu-section">
                <div class="menu-section-title">Gestion des biens</div>
                <a href="/Agence_immo2/views/bien/bien.php"><i class="fas fa-building"></i> Mes biens</a>
                <a href="ajouter-bien.php"><i class="fas fa-plus-circle"></i> Ajouter un bien</a>
            </div>
            <?php endif; ?>

            <div class="menu-section">
                <div class="menu-section-title">Gestion</div>
                <a href="/Agence_immo2/views/contrat/mes-contrats.php"><i class="fas fa-file-contract"></i> Contrats <?php if($stats->pending_contracts>0): ?><span class="badge"><?= $stats->pending_contracts ?></span><?php endif; ?></a>
                <?php if ($user->role === 'locataire'): ?><a href="/Agence_immo2/views/paiement/mes-paiements.php"><i class="fas fa-credit-card"></i> Paiements</a><?php endif; ?>
            </div>

            <div class="menu-section">
                <div class="menu-section-title">Communication</div>
                <a href="../../views/chat/chat.php"><i class="fas fa-comments"></i> Messages <?php if($stats->unread_messages>0): ?><span class="badge"><?= $stats->unread_messages ?></span><?php endif; ?></a>
                <a href="notifications.php"><i class="fas fa-bell"></i> Notifications</a>
            </div>

            <div class="menu-section">
                <div class="menu-section-title">Compte</div>
                <a href="mon-profil.php"><i class="fas fa-user-circle"></i> Mon profil</a>
                <a href="parametres.php"><i class="fas fa-cog"></i> Paramètres</a>
                <a href="logout.php" style="color:#fca5a5;"><i class="fas fa-sign-out-alt"></i> Déconnexion</a>
            </div>
        </nav>
    </aside>

    <!-- CONTENU -->
    <main class="content">
        <header class="page-header">
            <div class="header-left">
                <h1>Bienvenue, <?= htmlspecialchars($user_data->prenom) ?> 👋</h1>
                <p><?=
                    $user->role === 'bailleur' ? 'Gérez vos propriétés et revenus' :
                    ($user->role === 'locataire' ? 'Gérez vos locations et paiements' :
                    ($user->role === 'gerant' ? 'Supervisez la plateforme' :
                    ($user->role === 'admin' ? 'Administration complète' : 'Gérez votre portefeuille')));
                ?></p>
            </div>
            <div class="header-right">
                <div class="user-card"><i class="fas fa-user-circle"></i>
                    <div class="info"><h3>Connecté en tant que</h3><p><?= htmlspecialchars($user_data->prenom . ' ' . $user_data->nom) ?></p></div>
                </div>
                <a href="logout.php" class="btn-logout"><i class="fas fa-sign-out-alt"></i> Déconnexion</a>
            </div>
        </header>

        <!-- BARRE DE RECHERCHE (placée ici, visible selon rôle) -->
        <?php if (in_array($user->role, ['bailleur','locataire','gerant','admin','agence'])): ?>
            <form method="get" action="profile.php" style="display:flex;gap:10px;margin-bottom:20px;">
                <input name="q" type="search" value="<?= htmlspecialchars($q) ?>" placeholder="<?= $user->role === 'bailleur' ? 'Rechercher dans mes biens...' : ($user->role === 'locataire' ? 'Rechercher biens disponibles...' : 'Rechercher des biens...') ?>" style="flex:1;padding:12px;border-radius:8px;border:1px solid rgba(0,0,0,0.08);">
                <button type="submit" class="btn btn-primary">Rechercher</button>
                <?php if($q !== ''): ?><a href="profile.php" class="btn" style="background:#fff;color:#333;border-radius:8px;padding:10px 14px;text-decoration:none;">Réinitialiser</a><?php endif; ?>
            </form>
        <?php endif; ?>

        <!-- RÉSULTATS DE RECHERCHE -->
        <?php if ($q !== ''): ?>
            <section>
                <div class="section-title"><i class="fas fa-search"></i> Résultats pour « <?= htmlspecialchars($q) ?> »</div>
                <div class="table-container" style="padding:16px;">
                    <?php if (!empty($search_results)): foreach($search_results as $p): ?>
                        <div class="property-item">
                            <img src="<?= !empty($p->image) ? $imgBase . htmlspecialchars($p->image) : $imgDefault ?>" class="property-image" alt="<?= htmlspecialchars($p->type ?? '') ?>">
                            <div class="property-info">
                                <h4><?= htmlspecialchars($p->adresse ?? $p->type) ?></h4>
                                <p><?= htmlspecialchars(substr(($p->description ?? ''),0,140)) ?>...</p>
                                <div class="property-price"><?= number_format($p->prix ?? 0,0,',',' ') ?> FCFA</div>
                            </div>
                            <div style="display:flex;flex-direction:column;gap:8px;align-items:flex-end;">
                                <a href="/../../Agence_immo2/views/bien/bien.php?id=<?= $p->id_bien ?>" class="action-btn"><i class="fas fa-eye"></i> Voir</a>
                                <?php if (in_array($user->role, ['bailleur','gerant','admin','agence']) && isset($p->id_proprietaire) && $p->id_proprietaire == $user->id): ?>
                                    <a href="editer-bien.php?id=<?= $p->id_bien ?>" class="action-btn" style="background:#10b981;"><i class="fas fa-edit"></i> Éditer</a>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; else: ?>
                        <div class="empty-state"><i class="fas fa-search"></i><h3>Aucun bien trouvé</h3><p>Aucun bien ne correspond à votre recherche.</p></div>
                    <?php endif; ?>
                </div>
            </section>
        <?php endif; ?>

        <!-- STATISTIQUES / CONTENU PAR RÔLE (conserver l'affichage existant mais unique) -->
        <!-- ==================== PROPRIÉTAIRE / BAILLEUR ==================== -->
        <?php if (in_array($user->role, ['bailleur', 'agence', 'gerant', 'admin'])): ?>

        <!-- STATISTIQUES PROPRIÉTAIRE -->
        <div class="cards-grid">
            <div class="card">
                <div class="card-icon">🏠</div>
                <h3>Mes biens</h3>
                <div class="card-value"><?= $stats->properties ?></div>
                <p>Propriétés publiées</p>
            </div>

            <div class="card">
                <div class="card-icon">📄</div>
                <h3>Contrats actifs</h3>
                <div class="card-value"><?= $stats->contracts ?></div>
                <p>Locations en cours</p>
            </div>

            <div class="card warning">
                <div class="card-icon">⏳</div>
                <h3>En attente</h3>
                <div class="card-value"><?= $stats->pending_contracts ?></div>
                <p>Signatures en attente</p>
            </div>

            <div class="card success">
                <div class="card-icon">💰</div>
                <h3>Revenus totaux</h3>
                <div class="card-value"><?= number_format($stats->revenue, 0, ',', ' ') ?></div>
                <p>Montant collecté</p>
            </div>

            <div class="card warning">
                <div class="card-icon">⚠️</div>
                <h3>Paiements en attente</h3>
                <div class="card-value"><?= $stats->pending ?></div>
                <p>À recevoir</p>
            </div>

            <div class="card">
                <div class="card-icon">💬</div>
                <h3>Messages</h3>
                <div class="card-value"><?= $stats->unread_messages ?></div>
                <p>Non lus</p>
            </div>
        </div>

        <!-- ACTION RAPIDES -->
        <div class="action-buttons">
            <a href="/Agence_immo2/views/bien/edit.php" class="btn btn-primary">
                <i class="fas fa-plus"></i>
                Ajouter un bien
            </a>
            <a href="/Agence_immo2/views/bien/bien.php" class="btn btn-primary">
                <i class="fas fa-list"></i>
                Voir tous mes biens
            </a>
            <a href="/Agence_immo2/views/bien/mes-contrats.php" class="btn btn-primary">
                <i class="fas fa-file-contract"></i>
                Gérer les contrats
            </a>
        </div>

        <!-- DERNIERS BIENS -->
        <?php if (count($stats->recent_properties) > 0): ?>
        <div class="section-title">
            <i class="fas fa-clock"></i>
            Biens récemment ajoutés
        </div>

        <div class="table-container">
            <div style="padding: 24px;">
                <?php foreach ($stats->recent_properties as $property): ?>
                    <div class="property-item">
                        <img src="<?= !empty($property->image) ? 'public/images/biens/'.$property->image : 'public/images/default.jpg' ?>" 
                             alt="<?= htmlspecialchars($property->type) ?>" 
                             class="property-image">
                        <div class="property-info">
                            <h4><?= htmlspecialchars($property->adresse) ?></h4>
                            <p><?= htmlspecialchars($property->type) ?> - <?= htmlspecialchars(substr($property->description, 0, 60)) ?>...</p>
                            <div class="property-price"><?= number_format($property->prix, 0, ',', ' ') ?> FCFA/mois</div>
                        </div>
                        <a href="editer-bien.php?id=<?= $property->id_bien ?>" class="action-btn">
                            <i class="fas fa-edit"></i> Éditer
                        </a>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- ==================== LOCATAIRE ==================== -->
        <?php elseif ($user->role === 'locataire'): ?>

        <!-- STATISTIQUES LOCATAIRE -->
        <div class="cards-grid">
            <div class="card">
                <div class="card-icon">📄</div>
                <h3>Contrats</h3>
                <div class="card-value"><?= $stats->contracts ?></div>
                <p><?= $stats->active_contracts ?> actif(s)</p>
            </div>

            <div class="card warning">
                <div class="card-icon">💳</div>
                <h3>À payer</h3>
                <div class="card-value"><?= $stats->pending ?></div>
                <p><?= number_format($stats->amount_due, 0, ',', ' ') ?> FCFA</p>
            </div>

            <div class="card">
                <div class="card-icon">💬</div>
                <h3>Messages</h3>
                <div class="card-value"><?= $stats->unread_messages ?></div>
                <p>Non lus</p>
            </div>
        </div>

        <!-- PAIEMENTS À VENIR -->
        <?php if (count($stats->upcoming_payments) > 0): ?>
        <div class="section-title">
            <i class="fas fa-calendar-alt"></i>
            Paiements à venir (30 jours)
        </div>

        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>Adresse</th>
                        <th>Montant</th>
                        <th>Date de paiement</th>
                        <th>Statut</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($stats->upcoming_payments as $payment): ?>
                    <tr>
                        <td>
                            <strong><?= htmlspecialchars($payment->adresse) ?></strong>
                        </td>
                        <td><?= number_format($payment->montant, 0, ',', ' ') ?> FCFA</td>
                        <td><?= date('d/m/Y', strtotime($payment->date_paiement)) ?></td>
                        <td>
                            <span class="status-badge status-<?= strtolower(str_replace(' ', '-', $payment->statut)) ?>">
                                <?= ucfirst($payment->statut) ?>
                            </span>
                        </td>
                        <td>
                            <a href="effectuer-paiement.php?id=<?= $payment->id_contrat ?>" class="action-btn">
                                <i class="fas fa-credit-card"></i> Payer
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php else: ?>
        <div class="section-title">
            <i class="fas fa-calendar-alt"></i>
            Paiements à venir
        </div>
        <div class="table-container">
            <div class="empty-state">
                <i class="fas fa-check-circle"></i>
                <h3>Aucun paiement prévu</h3>
                <p>Vous n'avez pas de paiement prévu dans les 30 prochains jours</p>
            </div>
        </div>
        <?php endif; ?>

        <!-- MES CONTRATS -->
        <?php if (count($stats->my_contracts) > 0): ?>
        <div class="section-title">
            <i class="fas fa-file-contract"></i>
            Mes contrats
        </div>

        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>Adresse</th>
                        <th>Type</th>
                        <th>Période</th>
                        <th>Bailleur</th>
                        <th>Statut</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($stats->my_contracts as $contract): ?>
                    <tr>
                        <td><strong><?= htmlspecialchars($contract->adresse) ?></strong></td>
                        <td><?= ucfirst($contract->type) ?></td>
                        <td>
                            <?= date('d/m/Y', strtotime($contract->date_debut)) ?> - 
                            <?= date('d/m/Y', strtotime($contract->date_fin)) ?>
                        </td>
                        <td><?= htmlspecialchars($contract->prenom . ' ' . $contract->nom) ?></td>
                        <td>
                            <span class="status-badge status-<?= strtolower($contract->statut) ?>">
                                <?= ucfirst($contract->statut) ?>
                            </span>
                        </td>
                        <td>
                            <a href="contrat-details.php?id=<?= $contract->id_contrat ?>" class="action-btn">
                                <i class="fas fa-eye"></i> Voir
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php else: ?>
        <div class="section-title">
            <i class="fas fa-file-contract"></i>
            Mes contrats
        </div>
        <div class="table-container">
            <div class="empty-state">
                <i class="fas fa-folder-open"></i>
                <h3>Aucun contrat</h3>
                <p>Vous n'avez pas encore de contrat de location actif</p>
            </div>
        </div>
        <?php endif; ?>

        <?php endif; ?>

    </main>
</div>
</body>
</html>