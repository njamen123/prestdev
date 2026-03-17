<?php
session_start();

if (!isset($_SESSION['user']) || empty($_SESSION['user'])) {
    header("Location: /Agence_immo2/views/user/login.php");
    exit();
}

$user = $_SESSION['user'];

require_once __DIR__ . '/../../config/Database.php';
require_once __DIR__ . '/../../app/models/Facture.php';
require_once __DIR__ . '/../../app/models/ChatMessage.php';

$factureModel = new Facture();
$messageModel = new ChatMessage();
$unread_count = $messageModel->getUnreadCount($user->id);

// Récupérer les factures
$factures = $factureModel->getByUser($user->id, $user->role);
$stats = $factureModel->getStats($user->id, $user->role);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mes Factures - Agence Immo</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* Mêmes styles que les pages précédentes */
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

        /* Factures Grid */
        .invoices-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 25px;
            margin-top: 20px;
        }

        .invoice-card {
            background: white;
            border-radius: var(--radius-xl);
            overflow: hidden;
            box-shadow: var(--shadow-lg);
            transition: all 0.3s;
            border: 1px solid var(--gray-200);
            position: relative;
        }

        .invoice-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-xl);
        }

        .invoice-header {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
            padding: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .invoice-number {
            font-size: 18px;
            font-weight: 700;
        }

        .invoice-date {
            font-size: 13px;
            opacity: 0.9;
        }

        .invoice-body {
            padding: 20px;
        }

        .invoice-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 12px;
            padding-bottom: 12px;
            border-bottom: 1px dashed var(--gray-200);
        }

        .invoice-label {
            color: var(--gray-500);
            font-size: 14px;
        }

        .invoice-value {
            font-weight: 600;
            color: var(--gray-800);
        }

        .invoice-total {
            font-size: 20px;
            color: var(--success);
            font-weight: 700;
            margin: 15px 0;
            text-align: right;
        }

        .invoice-footer {
            padding: 20px;
            border-top: 1px solid var(--gray-200);
            display: flex;
            gap: 10px;
        }

        .invoice-btn {
            flex: 1;
            padding: 10px;
            border: none;
            border-radius: var(--radius-md);
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        .btn-primary {
            background: var(--primary);
            color: white;
        }

        .btn-primary:hover {
            background: var(--primary-dark);
        }

        .btn-outline {
            background: white;
            border: 1px solid var(--gray-300);
            color: var(--gray-700);
        }

        .btn-outline:hover {
            background: var(--gray-50);
            border-color: var(--primary);
            color: var(--primary);
        }

        .invoice-badge {
            position: absolute;
            top: 10px;
            right: 10px;
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            z-index: 1;
        }

        .badge-paye {
            background: rgba(16, 185, 129, 0.9);
            color: white;
        }

        .badge-impaye {
            background: rgba(245, 158, 11, 0.9);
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
            .invoices-grid {
                grid-template-columns: 1fr;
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
                <a href="../paiement/mes-paiements.php"><i class="fas fa-credit-card"></i> Paiements</a>
                <a href="mes-factures.php" class="active"><i class="fas fa-file-invoice"></i> Factures</a>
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
                    <h1><i class="fas fa-file-invoice" style="color: var(--primary); margin-right: 10px;"></i>Mes Factures</h1>
                    <p>Gérez toutes vos factures de location</p>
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
                        <i class="fas fa-file-invoice"></i>
                    </div>
                    <div class="stat-value"><?= $stats['total'] ?? 0 ?></div>
                    <div class="stat-label">Total factures</div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon green">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <div class="stat-value"><?= $stats['payees'] ?? 0 ?></div>
                    <div class="stat-label">Factures payées</div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon yellow">
                        <i class="fas fa-clock"></i>
                    </div>
                    <div class="stat-value"><?= $stats['impayees'] ?? 0 ?></div>
                    <div class="stat-label">Factures impayées</div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon red">
                        <i class="fas fa-euro-sign"></i>
                    </div>
                    <div class="stat-value"><?= number_format($stats['total_montant'] ?? 0, 0, ',', ' ') ?> FCFA</div>
                    <div class="stat-label">Montant total</div>
                </div>
            </div>
        </div>

        <!-- Liste des factures -->
        <?php if (empty($factures)): ?>
            <div style="text-align: center; padding: 60px 20px; background: white; border-radius: var(--radius-xl);">
                <i class="fas fa-file-invoice" style="font-size: 60px; color: var(--gray-300); margin-bottom: 20px;"></i>
                <h3 style="color: var(--gray-700); margin-bottom: 10px;">Aucune facture</h3>
                <p style="color: var(--gray-500);">Vous n'avez pas encore de facture</p>
            </div>
        <?php else: ?>
            <div class="invoices-grid">
                <?php foreach ($factures as $facture): ?>
                    <div class="invoice-card">
                        <div class="invoice-badge <?= $facture->statut === 'payé' ? 'badge-paye' : 'badge-impaye' ?>">
                            <?= ucfirst($facture->statut ?? 'Impayé') ?>
                        </div>
                        
                        <div class="invoice-header">
                            <span class="invoice-number">#<?= $facture->numero ?? 'FACT-' . str_pad($facture->id_facture, 6, '0', STR_PAD_LEFT) ?></span>
                            <span class="invoice-date"><?= date('d/m/Y', strtotime($facture->date_emission)) ?></span>
                        </div>
                        
                        <div class="invoice-body">
                            <div class="invoice-row">
                                <span class="invoice-label"><i class="fas fa-home"></i> Bien</span>
                                <span class="invoice-value"><?= htmlspecialchars(substr($facture->adresse ?? 'Bien immobilier', 0, 30)) ?></span>
                            </div>
                            
                            <div class="invoice-row">
                                <span class="invoice-label"><i class="fas fa-user"></i> Locataire</span>
                                <span class="invoice-value"><?= htmlspecialchars(($facture->locataire_prenom ?? '') . ' ' . ($facture->locataire_nom ?? '')) ?></span>
                            </div>
                            
                            <div class="invoice-row">
                                <span class="invoice-label"><i class="fas fa-calendar"></i> Période</span>
                                <span class="invoice-value"><?= date('M Y', strtotime($facture->periode ?? $facture->date_emission)) ?></span>
                            </div>
                            
                            <div class="invoice-row">
                                <span class="invoice-label"><i class="fas fa-credit-card"></i> Mode</span>
                                <span class="invoice-value">
                                    <?php if ($facture->mode_paiement === 'orange'): ?>
                                        <i class="fas fa-mobile-alt" style="color: #ff6b00;"></i> Orange Money
                                    <?php elseif ($facture->mode_paiement === 'mtn'): ?>
                                        <i class="fas fa-mobile-alt" style="color: #ffcc00;"></i> MTN Money
                                    <?php else: ?>
                                        <i class="fas fa-credit-card"></i> Carte
                                    <?php endif; ?>
                                </span>
                            </div>
                            
                            <div class="invoice-total">
                                <?= number_format($facture->montant, 0, ',', ' ') ?> FCFA
                            </div>
                        </div>
                        
                        <div class="invoice-footer">
                            <button class="invoice-btn btn-primary" onclick="downloadInvoice(<?= $facture->id_facture ?>)">
                                <i class="fas fa-download"></i> PDF
                            </button>
                            <button class="invoice-btn btn-outline" onclick="viewInvoice(<?= $facture->id_facture ?>)">
                                <i class="fas fa-eye"></i> Détails
                            </button>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </main>
</div>

<script>
    function downloadInvoice(id) {
        window.location.href = `download.php?id=${id}`;
    }

    function viewInvoice(id) {
        window.location.href = `details.php?id=${id}`;
    }
</script>
</body>
</html>