<?php
session_start();

if (!isset($_SESSION['user']) || empty($_SESSION['user'])) {
    header("Location: /Agence_immo2/views/user/login.php");
    exit();
}

$user = $_SESSION['user'];

require_once __DIR__ . '/../../config/Database.php';
require_once __DIR__ . '/../../app/models/Paiement.php';
require_once __DIR__ . '/../../app/models/ChatMessage.php';

$paiementModel = new Paiement();
$messageModel = new ChatMessage();
$unread_count = $messageModel->getUnreadCount($user->id);

// Récupérer les paiements selon le rôle
$paiements = $paiementModel->getByUser($user->id, $user->role);
$stats = $paiementModel->getStats($user->id, $user->role);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mes Paiements - Agence Immo</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* Mêmes styles que la page contrat */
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

        /* Sidebar (mêmes styles) */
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

        /* Payment Methods */
        .payment-methods {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .method-card {
            background: white;
            border-radius: var(--radius-lg);
            padding: 20px;
            display: flex;
            align-items: center;
            gap: 15px;
            box-shadow: var(--shadow-md);
            transition: all 0.3s;
            cursor: pointer;
            border: 2px solid transparent;
        }

        .method-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-xl);
            border-color: var(--primary);
        }

        .method-icon {
            width: 50px;
            height: 50px;
            border-radius: var(--radius-md);
            background: var(--primary-light);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            color: var(--primary);
        }

        .method-info h4 {
            font-size: 16px;
            font-weight: 600;
            color: var(--gray-800);
            margin-bottom: 5px;
        }

        .method-info p {
            font-size: 13px;
            color: var(--gray-500);
        }

        /* Timeline */
        .timeline-container {
            background: white;
            border-radius: var(--radius-xl);
            overflow: hidden;
            box-shadow: var(--shadow-lg);
        }

        .timeline-header {
            padding: 20px 25px;
            border-bottom: 1px solid var(--gray-200);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .timeline-header h2 {
            font-size: 18px;
            font-weight: 600;
            color: var(--gray-800);
        }

        .timeline {
            padding: 30px;
        }

        .timeline-item {
            display: flex;
            gap: 20px;
            margin-bottom: 30px;
            position: relative;
        }

        .timeline-item:last-child {
            margin-bottom: 0;
        }

        .timeline-item:not(:last-child)::before {
            content: '';
            position: absolute;
            left: 20px;
            top: 40px;
            bottom: -30px;
            width: 2px;
            background: var(--gray-200);
        }

        .timeline-icon {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: white;
            border: 2px solid var(--primary);
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--primary);
            font-size: 16px;
            z-index: 1;
        }

        .timeline-icon.success {
            background: var(--success);
            border-color: var(--success);
            color: white;
        }

        .timeline-icon.warning {
            background: var(--warning);
            border-color: var(--warning);
            color: white;
        }

        .timeline-content {
            flex: 1;
            background: var(--gray-50);
            padding: 15px 20px;
            border-radius: var(--radius-lg);
            border: 1px solid var(--gray-200);
        }

        .timeline-header-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 10px;
        }

        .timeline-title {
            font-weight: 600;
            color: var(--gray-800);
        }

        .timeline-date {
            font-size: 12px;
            color: var(--gray-500);
        }

        .timeline-amount {
            font-size: 18px;
            font-weight: 700;
            color: var(--success);
            margin-bottom: 5px;
        }

        .timeline-desc {
            font-size: 13px;
            color: var(--gray-600);
            margin-bottom: 10px;
        }

        .timeline-receipt {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 8px 15px;
            background: white;
            border: 1px solid var(--gray-300);
            border-radius: var(--radius-md);
            color: var(--gray-700);
            text-decoration: none;
            font-size: 13px;
            transition: all 0.3s;
        }

        .timeline-receipt:hover {
            background: var(--primary);
            color: white;
            border-color: var(--primary);
        }

        /* Tableau des paiements */
        .payments-table-container {
            background: white;
            border-radius: var(--radius-xl);
            overflow: hidden;
            box-shadow: var(--shadow-lg);
            margin-top: 30px;
        }

        .payments-table {
            width: 100%;
            border-collapse: collapse;
        }

        .payments-table th {
            text-align: left;
            padding: 20px 25px;
            background: var(--gray-50);
            color: var(--gray-600);
            font-size: 13px;
            font-weight: 600;
            text-transform: uppercase;
            border-bottom: 1px solid var(--gray-200);
        }

        .payments-table td {
            padding: 20px 25px;
            border-bottom: 1px solid var(--gray-200);
            color: var(--gray-700);
            font-size: 14px;
        }

        .payments-table tbody tr {
            transition: all 0.3s;
        }

        .payments-table tbody tr:hover {
            background: var(--gray-50);
        }

        .payment-status {
            display: inline-flex;
            align-items: center;
            padding: 6px 12px;
            border-radius: 30px;
            font-size: 12px;
            font-weight: 600;
            gap: 5px;
        }

        .status-paye {
            background: rgba(16, 185, 129, 0.1);
            color: var(--success);
            border: 1px solid rgba(16, 185, 129, 0.2);
        }

        .status-en_attente {
            background: rgba(245, 158, 11, 0.1);
            color: var(--warning);
            border: 1px solid rgba(245, 158, 11, 0.2);
        }

        .status-echoue {
            background: rgba(239, 68, 68, 0.1);
            color: var(--danger);
            border: 1px solid rgba(239, 68, 68, 0.2);
        }

        .btn-payer {
            padding: 8px 20px;
            background: var(--success);
            color: white;
            border: none;
            border-radius: var(--radius-md);
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s;
        }

        .btn-payer:hover {
            background: #0b9f6e;
            transform: translateY(-2px);
            box-shadow: var(--shadow-lg);
        }

        .btn-download {
            padding: 8px 15px;
            background: var(--gray-100);
            color: var(--gray-700);
            border: none;
            border-radius: var(--radius-md);
            cursor: pointer;
            transition: all 0.3s;
        }

        .btn-download:hover {
            background: var(--primary);
            color: white;
        }

        @media (max-width: 1200px) {
            .sidebar {
                width: 240px;
            }
            .content {
                margin-left: 240px;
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
            .stats-grid {
                grid-template-columns: 1fr;
            }
            .payments-table {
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
                <a href="../contrat/mes-contrats.php"><i class="fas fa-file-contract"></i> Contrats</a>
                <a href="mes-paiements.php" class="active"><i class="fas fa-credit-card"></i> Paiements</a>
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
                    <h1><i class="fas fa-credit-card" style="color: var(--primary); margin-right: 10px;"></i>Paiements</h1>
                    <p>Gérez tous vos paiements et abonnements</p>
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
                    <div class="stat-icon green">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <div class="stat-value"><?= $stats['payes'] ?? 0 ?></div>
                    <div class="stat-label">Paiements effectués</div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon yellow">
                        <i class="fas fa-clock"></i>
                    </div>
                    <div class="stat-value"><?= $stats['en_attente'] ?? 0 ?></div>
                    <div class="stat-label">En attente</div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon blue">
                        <i class="fas fa-coins"></i>
                    </div>
                    <div class="stat-value"><?= number_format($stats['total_paye'] ?? 0, 0, ',', ' ') ?> FCFA</div>
                    <div class="stat-label">Total payé</div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon red">
                        <i class="fas fa-exclamation-triangle"></i>
                    </div>
                    <div class="stat-value"><?= number_format($stats['total_du'] ?? 0, 0, ',', ' ') ?> FCFA</div>
                    <div class="stat-label">Restant dû</div>
                </div>
            </div>

            <!-- Méthodes de paiement -->
            <h3 style="margin-bottom: 15px; color: var(--gray-700);">Méthodes de paiement</h3>
            <div class="payment-methods">
                <div class="method-card" onclick="selectMethod('orange')">
                    <div class="method-icon" style="background: #ff6b00; color: white;">
                        <i class="fas fa-mobile-alt"></i>
                    </div>
                    <div class="method-info">
                        <h4>Orange Money</h4>
                        <p>Paiement mobile</p>
                    </div>
                </div>
                <div class="method-card" onclick="selectMethod('mtn')">
                    <div class="method-icon" style="background: #ffcc00; color: #0033a0;">
                        <i class="fas fa-mobile-alt"></i>
                    </div>
                    <div class="method-info">
                        <h4>MTN Money</h4>
                        <p>Paiement mobile</p>
                    </div>
                </div>
                <div class="method-card" onclick="selectMethod('card')">
                    <div class="method-icon" style="background: #1a1f71; color: white;">
                        <i class="fas fa-credit-card"></i>
                    </div>
                    <div class="method-info">
                        <h4>Carte bancaire</h4>
                        <p>Visa, Mastercard</p>
                    </div>
                </div>
                <div class="method-card" onclick="selectMethod('bank')">
                    <div class="method-icon" style="background: #0047ab; color: white;">
                        <i class="fas fa-university"></i>
                    </div>
                    <div class="method-info">
                        <h4>Virement bancaire</h4>
                        <p>Transfert direct</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Timeline des paiements -->
        <div class="timeline-container">
            <div class="timeline-header">
                <h2><i class="fas fa-history" style="color: var(--primary); margin-right: 10px;"></i>Historique des paiements</h2>
                <div class="table-actions">
                    <button onclick="exportPDF()">
                        <i class="fas fa-file-pdf"></i> PDF
                    </button>
                    <button onclick="exportExcel()">
                        <i class="fas fa-file-excel"></i> Excel
                    </button>
                </div>
            </div>

            <?php if (empty($paiements)): ?>
                <div style="text-align: center; padding: 60px 20px;">
                    <i class="fas fa-credit-card" style="font-size: 60px; color: var(--gray-300); margin-bottom: 20px;"></i>
                    <h3 style="color: var(--gray-700); margin-bottom: 10px;">Aucun paiement</h3>
                    <p style="color: var(--gray-500);">Vous n'avez pas encore effectué de paiement</p>
                </div>
            <?php else: ?>
                <div class="timeline">
                    <?php foreach ($paiements as $paiement): ?>
                        <div class="timeline-item">
                            <div class="timeline-icon <?= $paiement->statut === 'payé' ? 'success' : ($paiement->statut === 'en_attente' ? 'warning' : '') ?>">
                                <i class="fas fa-<?= $paiement->statut === 'payé' ? 'check' : ($paiement->statut === 'en_attente' ? 'clock' : 'times') ?>"></i>
                            </div>
                            <div class="timeline-content">
                                <div class="timeline-header-row">
                                    <span class="timeline-title">Paiement #<?= $paiement->id_paiement ?></span>
                                    <span class="timeline-date"><?= date('d/m/Y H:i', strtotime($paiement->date_paiement)) ?></span>
                                </div>
                                <div class="timeline-amount"><?= number_format($paiement->montant, 0, ',', ' ') ?> FCFA</div>
                                <div class="timeline-desc">
                                    <i class="fas fa-home" style="color: var(--primary); margin-right: 5px;"></i>
                                    <?= htmlspecialchars($paiement->adresse ?? 'Bien immobilier') ?> - 
                                    Mode: <?= ucfirst($paiement->mode_paiement ?? 'Carte') ?>
                                </div>
                                <div style="display: flex; gap: 10px;">
                                    <a href="recu.php?id=<?= $paiement->id_paiement ?>" class="timeline-receipt">
                                        <i class="fas fa-file-pdf"></i> Télécharger le reçu
                                    </a>
                                    <span class="payment-status status-<?= str_replace('é', 'e', $paiement->statut ?? 'paye') ?>">
                                        <i class="fas fa-<?= $paiement->statut === 'payé' ? 'check-circle' : 'info-circle' ?>"></i>
                                        <?= ucfirst($paiement->statut ?? 'Payé') ?>
                                    </span>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- Tableau détaillé -->
        <?php if (!empty($paiements)): ?>
        <div class="payments-table-container">
            <table class="payments-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Date</th>
                        <th>Bien</th>
                        <th>Montant</th>
                        <th>Mode</th>
                        <th>Statut</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($paiements as $paiement): ?>
                        <tr>
                            <td>#<?= $paiement->id_paiement ?></td>
                            <td><?= date('d/m/Y', strtotime($paiement->date_paiement)) ?></td>
                            <td><?= htmlspecialchars(substr($paiement->adresse ?? 'Bien', 0, 30)) ?></td>
                            <td style="font-weight: 700; color: var(--success);"><?= number_format($paiement->montant, 0, ',', ' ') ?> FCFA</td>
                            <td>
                                <?php if ($paiement->mode_paiement === 'orange'): ?>
                                    <i class="fas fa-mobile-alt" style="color: #ff6b00;"></i> Orange Money
                                <?php elseif ($paiement->mode_paiement === 'mtn'): ?>
                                    <i class="fas fa-mobile-alt" style="color: #ffcc00;"></i> MTN Money
                                <?php elseif ($paiement->mode_paiement === 'card'): ?>
                                    <i class="fas fa-credit-card"></i> Carte
                                <?php else: ?>
                                    <i class="fas fa-university"></i> Virement
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="payment-status status-<?= str_replace('é', 'e', $paiement->statut ?? 'paye') ?>">
                                    <?= ucfirst($paiement->statut ?? 'Payé') ?>
                                </span>
                            </td>
                            <td>
                                <?php if ($paiement->statut === 'en_attente' && $user->role === 'locataire'): ?>
                                    <button class="btn-payer" onclick="payer(<?= $paiement->id_paiement ?>)">
                                        <i class="fas fa-credit-card"></i> Payer
                                    </button>
                                <?php else: ?>
                                    <button class="btn-download" onclick="downloadReceipt(<?= $paiement->id_paiement ?>)">
                                        <i class="fas fa-download"></i> Reçu
                                    </button>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </main>
</div>

<script>
    let selectedMethod = null;

    function selectMethod(method) {
        selectedMethod = method;
        document.querySelectorAll('.method-card').forEach(card => {
            card.style.borderColor = 'transparent';
        });
        event.currentTarget.style.borderColor = 'var(--primary)';
    }

    function payer(id) {
        if (!selectedMethod) {
            alert('Veuillez d\'abord choisir un mode de paiement');
            return;
        }
        
        if (confirm(`Payer avec ${selectedMethod} ?`)) {
            alert('Redirection vers la page de paiement...');
            window.location.href = `effectuer.php?id=${id}&method=${selectedMethod}`;
        }
    }

    function downloadReceipt(id) {
        window.location.href = `recu.php?id=${id}`;
    }

    function exportPDF() {
        alert('Export PDF en cours de développement...');
    }

    function exportExcel() {
        alert('Export Excel en cours de développement...');
    }
</script>
</body>
</html>