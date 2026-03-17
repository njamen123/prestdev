<?php
session_start();

if (!isset($_SESSION['user']) || empty($_SESSION['user'])) {
    header("Location: /Agence_immo2/views/user/login.php");
    exit();
}

$user = $_SESSION['user'];

require_once __DIR__ . '/../../config/Database.php';
require_once __DIR__ . '/../../app/models/Contrat.php';
require_once __DIR__ . '/../../app/models/ChatMessage.php';

$contratModel = new Contrat();
$messageModel = new ChatMessage();
$unread_count = $messageModel->getUnreadCount($user->id);

// Récupérer les contrats selon le rôle
if ($user->role === 'locataire') {
    $contrats = $contratModel->getByLocataire($user->id);
} elseif (in_array($user->role, ['bailleur', 'agence', 'admin'])) {
    $contrats = $contratModel->getByProprietaire($user->id);
} else {
    $contrats = $contratModel->getAll();
}

// Statistiques
$stats = [
    'actifs' => array_filter($contrats, fn($c) => $c->statut === 'actif'),
    'en_attente' => array_filter($contrats, fn($c) => $c->statut === 'en_attente'),
    'termines' => array_filter($contrats, fn($c) => $c->statut === 'termine')
];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mes Contrats - Agence Immo</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        :root {
            --primary: #2563eb;
            --primary-dark: #1d4ed8;
            --primary-light: #3b82f6;
            --secondary: #7c3aed;
            --success: #10b981;
            --warning: #f59e0b;
            --danger: #ef4444;
            --info: #3b82f6;
            --dark: #1e293b;
            --light: #f8fafc;
            --gray-50: #f8fafc;
            --gray-100: #f1f5f9;
            --gray-200: #e2e8f0;
            --gray-300: #cbd5e1;
            --gray-400: #94a3b8;
            --gray-500: #64748b;
            --gray-600: #475569;
            --gray-700: #334155;
            --gray-800: #1e293b;
            --gray-900: #0f172a;
            --shadow-sm: 0 1px 2px 0 rgb(0 0 0 / 0.05);
            --shadow-md: 0 4px 6px -1px rgb(0 0 0 / 0.1);
            --shadow-lg: 0 10px 15px -3px rgb(0 0 0 / 0.1);
            --shadow-xl: 0 20px 25px -5px rgb(0 0 0 / 0.1);
            --radius-sm: 0.375rem;
            --radius-md: 0.5rem;
            --radius-lg: 0.75rem;
            --radius-xl: 1rem;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
        }

        .dashboard {
            display: flex;
            min-height: 100vh;
        }

        /* Sidebar */
        .sidebar {
            width: 280px;
            background: linear-gradient(180deg, #1e293b 0%, #0f172a 100%);
            color: white;
            padding: 30px 0;
            position: fixed;
            height: 100vh;
            overflow-y: auto;
            z-index: 50;
            box-shadow: 4px 0 20px rgba(0,0,0,0.2);
        }

        .sidebar-header {
            text-align: center;
            padding: 0 24px 30px;
            border-bottom: 1px solid #334155;
        }

        .sidebar-header h2 {
            font-size: 24px;
            font-weight: 700;
            background: linear-gradient(135deg, #fff 0%, #cbd5e1 100%);
            background-clip: text;
            -webkit-text-fill-color: transparent;
            margin-bottom: 10px;
        }

        .sidebar-role {
            display: inline-block;
            padding: 6px 16px;
            background: rgba(255,255,255,0.1);
            border-radius: 30px;
            font-size: 12px;
            font-weight: 500;
            color: #94a3b8;
            border: 1px solid #334155;
        }

        .sidebar-menu {
            padding: 20px 0;
        }

        .menu-section {
            margin-bottom: 25px;
        }

        .menu-section-title {
            padding: 0 24px 10px;
            font-size: 11px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #64748b;
        }

        .sidebar a {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 24px;
            color: #cbd5e1;
            text-decoration: none;
            transition: all 0.3s;
            border-left: 3px solid transparent;
            font-size: 14px;
            font-weight: 500;
        }

        .sidebar a:hover {
            background: rgba(37, 99, 235, 0.1);
            color: white;
            border-left-color: var(--primary);
        }

        .sidebar a.active {
            background: rgba(37, 99, 235, 0.15);
            color: white;
            border-left-color: var(--primary);
        }

        .sidebar a i {
            width: 20px;
            font-size: 16px;
        }

        .sidebar .badge {
            margin-left: auto;
            background: var(--danger);
            color: white;
            padding: 2px 8px;
            border-radius: 30px;
            font-size: 11px;
            font-weight: 600;
        }

        /* Main Content */
        .content {
            flex: 1;
            margin-left: 280px;
            padding: 30px;
        }

        /* Header */
        .page-header {
            background: white;
            border-radius: var(--radius-xl);
            padding: 30px;
            margin-bottom: 30px;
            box-shadow: var(--shadow-lg);
            border: 1px solid rgba(255,255,255,0.1);
            backdrop-filter: blur(10px);
        }

        .header-top {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }

        .header-title h1 {
            font-size: 28px;
            font-weight: 700;
            color: var(--gray-800);
            margin-bottom: 5px;
        }

        .header-title p {
            color: var(--gray-500);
            font-size: 14px;
        }

        .user-card {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 10px 20px;
            background: var(--gray-50);
            border-radius: var(--radius-lg);
            border: 1px solid var(--gray-200);
        }

        .user-avatar {
            width: 45px;
            height: 45px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
            font-size: 18px;
        }

        .user-info h3 {
            font-size: 12px;
            color: var(--gray-500);
            margin-bottom: 2px;
        }

        .user-info p {
            font-size: 14px;
            font-weight: 600;
            color: var(--gray-800);
        }

        /* Stats Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            border-radius: var(--radius-lg);
            padding: 20px;
            box-shadow: var(--shadow-md);
            transition: all 0.3s;
            border: 1px solid var(--gray-100);
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-xl);
        }

        .stat-icon {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 15px;
            font-size: 20px;
        }

        .stat-icon.blue {
            background: rgba(37, 99, 235, 0.1);
            color: var(--primary);
        }

        .stat-icon.green {
            background: rgba(16, 185, 129, 0.1);
            color: var(--success);
        }

        .stat-icon.yellow {
            background: rgba(245, 158, 11, 0.1);
            color: var(--warning);
        }

        .stat-icon.red {
            background: rgba(239, 68, 68, 0.1);
            color: var(--danger);
        }

        .stat-value {
            font-size: 28px;
            font-weight: 700;
            color: var(--gray-800);
            margin-bottom: 5px;
        }

        .stat-label {
            font-size: 13px;
            color: var(--gray-500);
            font-weight: 500;
        }

        /* Filters */
        .filters-section {
            background: white;
            border-radius: var(--radius-lg);
            padding: 20px;
            margin-bottom: 30px;
            box-shadow: var(--shadow-md);
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
        }

        .filter-group {
            flex: 1;
            min-width: 150px;
        }

        .filter-group label {
            display: block;
            font-size: 12px;
            color: var(--gray-500);
            margin-bottom: 5px;
            font-weight: 500;
        }

        .filter-group select,
        .filter-group input {
            width: 100%;
            padding: 10px 15px;
            border: 1px solid var(--gray-200);
            border-radius: var(--radius-md);
            font-size: 14px;
            transition: all 0.3s;
        }

        .filter-group select:focus,
        .filter-group input:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1);
        }

        .filter-btn {
            padding: 10px 25px;
            background: var(--primary);
            color: white;
            border: none;
            border-radius: var(--radius-md);
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s;
            align-self: flex-end;
        }

        .filter-btn:hover {
            background: var(--primary-dark);
            transform: translateY(-2px);
            box-shadow: var(--shadow-lg);
        }

        /* Contracts Table */
        .contracts-table-container {
            background: white;
            border-radius: var(--radius-xl);
            overflow: hidden;
            box-shadow: var(--shadow-lg);
        }

        .table-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 20px 25px;
            border-bottom: 1px solid var(--gray-200);
        }

        .table-header h2 {
            font-size: 18px;
            font-weight: 600;
            color: var(--gray-800);
        }

        .table-actions {
            display: flex;
            gap: 10px;
        }

        .table-actions button {
            padding: 8px 15px;
            border: 1px solid var(--gray-200);
            background: white;
            border-radius: var(--radius-md);
            color: var(--gray-600);
            cursor: pointer;
            transition: all 0.3s;
            font-size: 13px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .table-actions button:hover {
            background: var(--gray-50);
            border-color: var(--primary);
            color: var(--primary);
        }

        .contracts-table {
            width: 100%;
            border-collapse: collapse;
        }

        .contracts-table th {
            text-align: left;
            padding: 20px 25px;
            background: var(--gray-50);
            color: var(--gray-600);
            font-size: 13px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            border-bottom: 1px solid var(--gray-200);
        }

        .contracts-table td {
            padding: 20px 25px;
            border-bottom: 1px solid var(--gray-200);
            color: var(--gray-700);
            font-size: 14px;
        }

        .contracts-table tbody tr {
            transition: all 0.3s;
            cursor: pointer;
        }

        .contracts-table tbody tr:hover {
            background: var(--gray-50);
            transform: scale(1.01);
            box-shadow: var(--shadow-md);
        }

        .property-info {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .property-image {
            width: 50px;
            height: 50px;
            border-radius: var(--radius-md);
            object-fit: cover;
        }

        .property-name {
            font-weight: 600;
            color: var(--gray-800);
            margin-bottom: 3px;
        }

        .property-address {
            font-size: 12px;
            color: var(--gray-500);
        }

        .tenant-info {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .tenant-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: var(--primary-light);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
            font-size: 14px;
        }

        .tenant-name {
            font-weight: 500;
            color: var(--gray-800);
        }

        .tenant-email {
            font-size: 12px;
            color: var(--gray-500);
        }

        .status-badge {
            display: inline-flex;
            align-items: center;
            padding: 6px 12px;
            border-radius: 30px;
            font-size: 12px;
            font-weight: 600;
            gap: 5px;
        }

        .status-actif {
            background: rgba(16, 185, 129, 0.1);
            color: var(--success);
            border: 1px solid rgba(16, 185, 129, 0.2);
        }

        .status-en_attente {
            background: rgba(245, 158, 11, 0.1);
            color: var(--warning);
            border: 1px solid rgba(245, 158, 11, 0.2);
        }

        .status-termine {
            background: rgba(100, 116, 139, 0.1);
            color: var(--gray-600);
            border: 1px solid rgba(100, 116, 139, 0.2);
        }

        .amount {
            font-weight: 700;
            color: var(--success);
            font-size: 16px;
        }

        .action-buttons {
            display: flex;
            gap: 8px;
        }

        .btn-icon {
            width: 35px;
            height: 35px;
            border-radius: 50%;
            border: none;
            background: var(--gray-100);
            color: var(--gray-600);
            cursor: pointer;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .btn-icon:hover {
            background: var(--primary);
            color: white;
            transform: scale(1.1);
        }

        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 60px 20px;
        }

        .empty-state i {
            font-size: 60px;
            color: var(--gray-300);
            margin-bottom: 20px;
        }

        .empty-state h3 {
            font-size: 20px;
            color: var(--gray-700);
            margin-bottom: 10px;
        }

        .empty-state p {
            color: var(--gray-500);
        }

        /* Modal */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            z-index: 1000;
            align-items: center;
            justify-content: center;
        }

        .modal.active {
            display: flex;
        }

        .modal-content {
            background: white;
            border-radius: var(--radius-xl);
            width: 90%;
            max-width: 600px;
            max-height: 80vh;
            overflow-y: auto;
            box-shadow: var(--shadow-xl);
        }

        .modal-header {
            padding: 20px 25px;
            border-bottom: 1px solid var(--gray-200);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .modal-header h3 {
            font-size: 18px;
            font-weight: 600;
            color: var(--gray-800);
        }

        .modal-close {
            background: none;
            border: none;
            font-size: 20px;
            color: var(--gray-500);
            cursor: pointer;
            transition: all 0.3s;
        }

        .modal-close:hover {
            color: var(--danger);
            transform: rotate(90deg);
        }

        .modal-body {
            padding: 25px;
        }

        .detail-row {
            display: flex;
            justify-content: space-between;
            padding: 12px 0;
            border-bottom: 1px dashed var(--gray-200);
        }

        .detail-label {
            color: var(--gray-500);
            font-weight: 500;
        }

        .detail-value {
            font-weight: 600;
            color: var(--gray-800);
        }

        .detail-value.highlight {
            color: var(--success);
            font-size: 18px;
        }

        /* Responsive */
        @media (max-width: 1200px) {
            .sidebar {
                width: 240px;
            }
            .content {
                margin-left: 240px;
            }
        }

        @media (max-width: 992px) {
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            .filters-section {
                flex-direction: column;
            }
        }

        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
                transition: transform 0.3s;
            }
            .sidebar.active {
                transform: translateX(0);
            }
            .content {
                margin-left: 0;
            }
            .contracts-table {
                display: block;
                overflow-x: auto;
            }
        }
    </style>
</head>
<body>
<div class="dashboard">
    <!-- Sidebar -->
    <aside class="sidebar">
        <div class="sidebar-header">
            <h2>Agence Immo</h2>
            <span class="sidebar-role"><?= ucfirst($user->role) ?></span>
        </div>
        <nav class="sidebar-menu">
            <div class="menu-section">
                <div class="menu-section-title">Principal</div>
                <a href="../user/profile.php"><i class="fas fa-home"></i> Tableau de bord</a>
                <a href="../bien/bien.php"><i class="fas fa-building"></i> Rechercher</a>
            </div>
            <div class="menu-section">
                <div class="menu-section-title">Gestion</div>
                <a href="mes-contrats.php" class="active"><i class="fas fa-file-contract"></i> Contrats</a>
                <a href="../paiement/mes-paiements.php"><i class="fas fa-credit-card"></i> Paiements</a>
                <a href="../facture/mes-factures.php"><i class="fas fa-file-invoice"></i> Factures</a>
            </div>
            <div class="menu-section">
                <div class="menu-section-title">Communication</div>
                <a href="../chat/chat.php"><i class="fas fa-comments"></i> Messages 
                    <?php if($unread_count > 0): ?>
                        <span class="badge"><?= $unread_count ?></span>
                    <?php endif; ?>
                </a>
            </div>
            <div class="menu-section">
                <div class="menu-section-title">Compte</div>
                <a href="../user/mon-profil.php"><i class="fas fa-user-circle"></i> Mon profil</a>
                <a href="../user/logout.php"><i class="fas fa-sign-out-alt"></i> Déconnexion</a>
            </div>
        </nav>
    </aside>

    <!-- Main Content -->
    <main class="content">
        <!-- Header -->
        <div class="page-header">
            <div class="header-top">
                <div class="header-title">
                    <h1><i class="fas fa-file-contract" style="color: var(--primary); margin-right: 10px;"></i>Mes Contrats</h1>
                    <p>Gérez tous vos contrats de location en un seul endroit</p>
                </div>
                <div class="user-card">
                    <div class="user-avatar">
                        <?= strtoupper(substr($user->prenom ?? 'U', 0, 1) . substr($user->nom ?? 'U', 0, 1)) ?>
                    </div>
                    <div class="user-info">
                        <h3>Connecté en tant que</h3>
                        <p><?= htmlspecialchars(($user->prenom ?? '') . ' ' . ($user->nom ?? '')) ?></p>
                    </div>
                </div>
            </div>

            <!-- Stats Cards -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon blue">
                        <i class="fas fa-file-contract"></i>
                    </div>
                    <div class="stat-value"><?= count($contrats) ?></div>
                    <div class="stat-label">Total contrats</div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon green">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <div class="stat-value"><?= count($stats['actifs']) ?></div>
                    <div class="stat-label">Contrats actifs</div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon yellow">
                        <i class="fas fa-clock"></i>
                    </div>
                    <div class="stat-value"><?= count($stats['en_attente']) ?></div>
                    <div class="stat-label">En attente</div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon red">
                        <i class="fas fa-history"></i>
                    </div>
                    <div class="stat-value"><?= count($stats['termines']) ?></div>
                    <div class="stat-label">Terminés</div>
                </div>
            </div>

            <!-- Filters -->
            <div class="filters-section">
                <div class="filter-group">
                    <label>Statut</label>
                    <select id="statusFilter">
                        <option value="all">Tous les statuts</option>
                        <option value="actif">Actif</option>
                        <option value="en_attente">En attente</option>
                        <option value="termine">Terminé</option>
                    </select>
                </div>
                <div class="filter-group">
                    <label>Période</label>
                    <select id="periodFilter">
                        <option value="all">Toutes les périodes</option>
                        <option value="2024">2024</option>
                        <option value="2023">2023</option>
                        <option value="2022">2022</option>
                    </select>
                </div>
                <div class="filter-group">
                    <label>Rechercher</label>
                    <input type="text" id="searchFilter" placeholder="Adresse, locataire...">
                </div>
                <button class="filter-btn" onclick="applyFilters()">
                    <i class="fas fa-filter"></i> Appliquer
                </button>
            </div>
        </div>

        <!-- Contracts Table -->
        <div class="contracts-table-container">
            <div class="table-header">
                <h2>Liste des contrats</h2>
                <div class="table-actions">
                    <button onclick="exportPDF()">
                        <i class="fas fa-file-pdf"></i> PDF
                    </button>
                    <button onclick="exportExcel()">
                        <i class="fas fa-file-excel"></i> Excel
                    </button>
                </div>
            </div>

            <?php if (empty($contrats)): ?>
                <div class="empty-state">
                    <i class="fas fa-file-contract"></i>
                    <h3>Aucun contrat trouvé</h3>
                    <p>Vous n'avez pas encore de contrat de location</p>
                </div>
            <?php else: ?>
                <table class="contracts-table">
                    <thead>
                        <tr>
                            <th>Bien</th>
                            <th>Locataire</th>
                            <th>Période</th>
                            <th>Montant</th>
                            <th>Statut</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($contrats as $contrat): ?>
                            <tr onclick="showDetails(<?= htmlspecialchars(json_encode($contrat)) ?>)">
                                <td>
                                    <div class="property-info">
                                        <img src="<?= !empty($contrat->image) ? '/Agence_immo2/public/images/biens/' . $contrat->image : '/Agence_immo2/public/images/default.jpg' ?>" 
                                             alt="" class="property-image">
                                        <div>
                                            <div class="property-name"><?= htmlspecialchars($contrat->adresse ?? 'Bien') ?></div>
                                            <div class="property-address"><?= htmlspecialchars($contrat->type ?? 'Appartement') ?></div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <div class="tenant-info">
                                        <div class="tenant-avatar">
                                            <?= strtoupper(substr($contrat->locataire_prenom ?? 'L', 0, 1) . substr($contrat->locataire_nom ?? 'L', 0, 1)) ?>
                                        </div>
                                        <div>
                                            <div class="tenant-name"><?= htmlspecialchars(($contrat->locataire_prenom ?? '') . ' ' . ($contrat->locataire_nom ?? '')) ?></div>
                                            <div class="tenant-email"><?= htmlspecialchars($contrat->locataire_email ?? '') ?></div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <?= date('d/m/Y', strtotime($contrat->date_debut)) ?> - 
                                    <?= date('d/m/Y', strtotime($contrat->date_fin)) ?>
                                </td>
                                <td class="amount"><?= number_format($contrat->montant ?? 0, 0, ',', ' ') ?> FCFA</td>
                                <td>
                                    <span class="status-badge status-<?= str_replace(' ', '_', $contrat->statut ?? 'termine') ?>">
                                        <i class="fas fa-<?= ($contrat->statut ?? '') === 'actif' ? 'check-circle' : (($contrat->statut ?? '') === 'en_attente' ? 'clock' : 'history') ?>"></i>
                                        <?= ucfirst(str_replace('_', ' ', $contrat->statut ?? 'Terminé')) ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="action-buttons">
                                        <button class="btn-icon" onclick="event.stopPropagation(); viewContract(<?= $contrat->id_contrat ?>)">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                        <button class="btn-icon" onclick="event.stopPropagation(); downloadContract(<?= $contrat->id_contrat ?>)">
                                            <i class="fas fa-download"></i>
                                        </button>
                                        <button class="btn-icon" onclick="event.stopPropagation(); renewContract(<?= $contrat->id_contrat ?>)">
                                            <i class="fas fa-sync-alt"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </main>
</div>

<!-- Modal Détails Contrat -->
<div class="modal" id="contractModal">
    <div class="modal-content">
        <div class="modal-header">
            <h3><i class="fas fa-file-contract" style="color: var(--primary); margin-right: 10px;"></i>Détails du contrat</h3>
            <button class="modal-close" onclick="closeModal()">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div class="modal-body" id="contractDetails">
            <!-- Rempli dynamiquement -->
        </div>
    </div>
</div>

<script>
    // Fonctions de filtrage
    function applyFilters() {
        const status = document.getElementById('statusFilter').value;
        const period = document.getElementById('periodFilter').value;
        const search = document.getElementById('searchFilter').value.toLowerCase();
        
        const rows = document.querySelectorAll('.contracts-table tbody tr');
        
        rows.forEach(row => {
            const statusCell = row.querySelector('.status-badge').textContent.toLowerCase();
            const text = row.textContent.toLowerCase();
            
            let show = true;
            
            if (status !== 'all' && !statusCell.includes(status)) show = false;
            if (search && !text.includes(search)) show = false;
            
            row.style.display = show ? '' : 'none';
        });
    }

    // Détails du contrat
    function showDetails(contrat) {
        const modal = document.getElementById('contractModal');
        const details = document.getElementById('contractDetails');
        
        details.innerHTML = `
            <div style="margin-bottom: 20px; text-align: center;">
                <img src="${contrat.image ? '/Agence_immo2/public/images/biens/' + contrat.image : '/Agence_immo2/public/images/default.jpg'}" 
                     style="width: 100%; height: 200px; object-fit: cover; border-radius: var(--radius-lg);">
            </div>
            
            <div class="detail-row">
                <span class="detail-label"><i class="fas fa-home"></i> Bien</span>
                <span class="detail-value">${contrat.adresse || 'Non spécifié'}</span>
            </div>
            
            <div class="detail-row">
                <span class="detail-label"><i class="fas fa-user"></i> Locataire</span>
                <span class="detail-value">${contrat.locataire_prenom || ''} ${contrat.locataire_nom || ''}</span>
            </div>
            
            <div class="detail-row">
                <span class="detail-label"><i class="fas fa-calendar"></i> Date de début</span>
                <span class="detail-value">${new Date(contrat.date_debut).toLocaleDateString('fr-FR')}</span>
            </div>
            
            <div class="detail-row">
                <span class="detail-label"><i class="fas fa-calendar"></i> Date de fin</span>
                <span class="detail-value">${new Date(contrat.date_fin).toLocaleDateString('fr-FR')}</span>
            </div>
            
            <div class="detail-row">
                <span class="detail-label"><i class="fas fa-money-bill"></i> Montant mensuel</span>
                <span class="detail-value highlight">${new Intl.NumberFormat('fr-FR').format(contrat.montant || 0)} FCFA</span>
            </div>
            
            <div class="detail-row">
                <span class="detail-label"><i class="fas fa-tag"></i> Statut</span>
                <span class="detail-value">
                    <span class="status-badge status-${(contrat.statut || '').replace(' ', '_')}">
                        ${contrat.statut || 'Terminé'}
                    </span>
                </span>
            </div>
            
            <div style="margin-top: 30px; display: flex; gap: 15px;">
                <button onclick="window.location.href='../paiement/effectuer.php?id=${contrat.id_contrat}'" 
                        style="flex: 1; padding: 12px; background: var(--success); color: white; border: none; border-radius: var(--radius-md); cursor: pointer;">
                    <i class="fas fa-credit-card"></i> Payer
                </button>
                <button onclick="window.location.href='../facture/mes-factures.php?contrat=${contrat.id_contrat}'" 
                        style="flex: 1; padding: 12px; background: var(--primary); color: white; border: none; border-radius: var(--radius-md); cursor: pointer;">
                    <i class="fas fa-file-invoice"></i> Voir factures
                </button>
            </div>
        `;
        
        modal.classList.add('active');
    }

    function closeModal() {
        document.getElementById('contractModal').classList.remove('active');
    }

    // Export PDF
    function exportPDF() {
        alert('Export PDF en cours de développement...');
    }

    function exportExcel() {
        alert('Export Excel en cours de développement...');
    }

    // Actions sur les contrats
    function viewContract(id) {
        alert('Visualisation du contrat #' + id);
    }

    function downloadContract(id) {
        alert('Téléchargement du contrat #' + id);
    }

    function renewContract(id) {
        if (confirm('Voulez-vous renouveler ce contrat ?')) {
            alert('Renouvellement du contrat #' + id);
        }
    }

    // Recherche en temps réel
    document.getElementById('searchFilter').addEventListener('keyup', function(e) {
        if (e.key === 'Enter') {
            applyFilters();
        }
    });

    // Fermer le modal en cliquant dehors
    window.addEventListener('click', function(e) {
        const modal = document.getElementById('contractModal');
        if (e.target === modal) {
            closeModal();
        }
    });
</script>
</body>
</html>