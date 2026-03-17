<?php
session_start();

// Vérification de session avec gestion d'erreur
if (!isset($_SESSION['user']) || empty($_SESSION['user'])) {
    header("Location: /Agence_immo2/views/user/login.php");
    exit();
}

// Récupération de l'utilisateur depuis la session
$user = $_SESSION['user'];

// Vérification que l'utilisateur a un rôle valide
if (!isset($user->role)) {
    error_log("Erreur: rôle utilisateur non défini");
    header("Location: /Agence_immo2/views/user/login.php");
    exit();
}

require_once __DIR__ . '/../../config/Database.php';
require_once __DIR__ . '/../../app/models/Bien.php';
require_once __DIR__ . '/../../app/models/ChatMessage.php';

try {
    $bienModel = new Bien();
    $messageModel = new ChatMessage();
    
    // Récupérer les biens selon le rôle
    if (in_array($user->role, ['bailleur', 'agence', 'admin'])) {
        $biens = $bienModel->getByProprietaire($user->id);
    } else {
        $biens = $bienModel->getAll();
    }
    
    $unread_count = $messageModel->getUnreadCount($user->id);
    
} catch (Exception $e) {
    error_log("Erreur dans bien.php: " . $e->getMessage());
    $biens = [];
    $unread_count = 0;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des biens - Agence Immo</title>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@300;400;500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* ===== RESET & VARIABLES ===== */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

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
            --gray-900: #111827;
            --shadow-sm: 0 1px 2px 0 rgba(0, 0, 0, 0.05);
            --shadow-md: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
            --shadow-lg: 0 10px 15px -3px rgba(0, 0, 0, 0.1);
            --shadow-xl: 0 20px 25px -5px rgba(0, 0, 0, 0.1);
        }

        body {
            font-family: 'Roboto', sans-serif;
            background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
            min-height: 100vh;
        }

        /* ===== LAYOUT ===== */
        .dashboard {
            display: flex;
            min-height: 100vh;
        }

        /* ===== SIDEBAR ===== */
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
            transition: all 0.3s ease;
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
            letter-spacing: 0.5px;
        }

        .sidebar-role {
            font-size: 12px;
            color: #94a3b8;
            text-transform: uppercase;
            letter-spacing: 1px;
            padding: 8px 12px;
            background: rgba(102, 126, 234, 0.15);
            border-radius: 6px;
            display: inline-block;
            margin-top: 10px;
            font-weight: 500;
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
            padding: 12px 20px;
            transition: all 0.3s ease;
            border-left: 3px solid transparent;
            font-size: 14px;
            font-weight: 500;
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

        /* ===== CONTENU PRINCIPAL ===== */
        .content {
            flex: 1;
            margin-left: 280px;
            padding: 30px;
            background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
            min-height: 100vh;
        }

        /* ===== PAGE HEADER ===== */
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            padding: 20px 25px;
            border-radius: 12px;
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        .header-left h1 {
            font-size: 28px;
            color: #fff;
            margin-bottom: 5px;
            font-weight: 600;
        }

        .header-left p {
            color: rgba(255, 255, 255, 0.8);
            font-size: 14px;
        }

        .header-right {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .user-card {
            background: rgba(255, 255, 255, 0.15);
            padding: 10px 20px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            gap: 12px;
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        .user-card i {
            font-size: 24px;
            color: #fff;
        }

        .user-card .info h3 {
            font-size: 12px;
            color: rgba(255, 255, 255, 0.7);
            margin-bottom: 2px;
        }

        .user-card .info p {
            font-size: 14px;
            color: #fff;
            font-weight: 500;
        }

        /* ===== GRILLE DES BIENS ===== */
        .properties-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
            gap: 25px;
            animation: fadeIn 0.5s ease;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .property-card {
            background: white;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: var(--shadow-lg);
            transition: all 0.3s ease;
            position: relative;
        }

        .property-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-xl);
        }

        .property-image {
            position: relative;
            height: 200px;
            overflow: hidden;
        }

        .property-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.5s ease;
        }

        .property-card:hover .property-image img {
            transform: scale(1.1);
        }

        .property-status {
            position: absolute;
            top: 15px;
            right: 15px;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            z-index: 2;
        }

        .status-disponible {
            background: rgba(16, 185, 129, 0.9);
            color: white;
        }

        .status-loue {
            background: rgba(59, 130, 246, 0.9);
            color: white;
        }

        .status-indisponible {
            background: rgba(239, 68, 68, 0.9);
            color: white;
        }

        .property-content {
            padding: 20px;
        }

        .property-type {
            font-size: 18px;
            font-weight: 600;
            color: var(--gray-800);
            margin-bottom: 8px;
            text-transform: capitalize;
        }

        .property-address {
            font-size: 14px;
            color: var(--gray-500);
            margin-bottom: 12px;
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .property-address i {
            color: var(--primary);
            font-size: 12px;
        }

        .property-price {
            font-size: 24px;
            font-weight: 700;
            color: var(--success);
            margin: 15px 0;
            display: flex;
            align-items: baseline;
            gap: 5px;
        }

        .property-price span {
            font-size: 14px;
            color: var(--gray-500);
            font-weight: 400;
        }

        .property-description {
            font-size: 14px;
            color: var(--gray-600);
            line-height: 1.6;
            margin-bottom: 20px;
            display: -webkit-box;
            line-clamp: 3;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }

        .property-actions {
            display: flex;
            gap: 10px;
            margin-top: 15px;
        }

        .btn {
            flex: 1;
            padding: 10px 15px;
            border: none;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
            color: white;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(102, 126, 234, 0.3);
        }

        .btn-warning {
            background: var(--warning);
            color: white;
        }

        .btn-warning:hover {
            background: #e67e22;
            transform: translateY(-2px);
        }

        .btn-outline {
            background: transparent;
            border: 1px solid var(--gray-300);
            color: var(--gray-700);
        }

        .btn-outline:hover {
            background: var(--gray-100);
        }

        /* ===== ÉTAT VIDE ===== */
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            background: white;
            border-radius: 16px;
            box-shadow: var(--shadow-lg);
        }

        .empty-state i {
            font-size: 80px;
            color: var(--primary);
            opacity: 0.3;
            margin-bottom: 20px;
        }

        .empty-state h3 {
            font-size: 24px;
            color: var(--gray-700);
            margin-bottom: 10px;
        }

        .empty-state p {
            color: var(--gray-500);
            margin-bottom: 25px;
        }

        /* ===== RESPONSIVE ===== */
        @media (max-width: 1024px) {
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
                position: fixed;
            }
            .sidebar.active {
                transform: translateX(0);
            }
            .content {
                margin-left: 0;
                padding: 20px;
            }
            .page-header {
                flex-direction: column;
                gap: 15px;
                text-align: center;
            }
            .properties-grid {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 480px) {
            .header-left h1 {
                font-size: 22px;
            }
            .property-actions {
                flex-direction: column;
            }
            .btn {
                width: 100%;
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
            <span class="sidebar-role"><?= ucfirst(htmlspecialchars($user->role ?? 'utilisateur')) ?></span>
        </div>
        <nav class="sidebar-menu">
            <div class="menu-section">
                <div class="menu-section-title">Principal</div>
                <a href="../user/profile.php"><i class="fas fa-home"></i> Tableau de bord</a>
                <a href="bien.php" class="active"><i class="fas fa-building"></i> Mes biens</a>
                <?php if (in_array($user->role ?? '', ['bailleur', 'agence', 'admin'])): ?>
                    <a href="edit.php"><i class="fas fa-plus-circle"></i> Ajouter un bien</a>
                <?php endif; ?>
            </div>

            <?php if (in_array($user->role ?? '', ['bailleur', 'agence', 'admin'])): ?>
            <div class="menu-section">
                <div class="menu-section-title">Gestion</div>
                <a href="../contrat/mes-contrats.php"><i class="fas fa-file-contract"></i> Contrats</a>
            </div>
            <?php endif; ?>

            <div class="menu-section">
                <div class="menu-section-title">Communication</div>
                <a href="../chat/chat.php"><i class="fas fa-comments"></i> Messages 
                    <?php if(($unread_count ?? 0) > 0): ?>
                        <span class="badge"><?= $unread_count ?></span>
                    <?php endif; ?>
                </a>
            </div>

            <div class="menu-section">
                <div class="menu-section-title">Compte</div>
                <a href="../user/mon-profil.php"><i class="fas fa-user-circle"></i> Mon profil</a>
                <a href="../user/logout.php" style="color: #fca5a5;"><i class="fas fa-sign-out-alt"></i> Déconnexion</a>
            </div>
        </nav>
    </aside>

    <!-- Contenu principal -->
    <main class="content">
        <header class="page-header">
            <div class="header-left">
                <h1><i class="fas fa-building"></i> Gestion des biens</h1>
                <p><?= count($biens ?? []) ?> bien(s) trouvé(s)</p>
            </div>
            <div class="header-right">
                <div class="user-card">
                    <i class="fas fa-user-circle"></i>
                    <div class="info">
                        <h3>Connecté en tant que</h3>
                        <p><?= htmlspecialchars(($user->prenom ?? '') . ' ' . ($user->nom ?? '')) ?></p>
                    </div>
                </div>
            </div>
        </header>

        <?php if (empty($biens)): ?>
            <!-- État vide -->
            <div class="empty-state">
                <i class="fas fa-home"></i>
                <h3>Aucun bien trouvé</h3>
                <p>Commencez par ajouter votre premier bien immobilier</p>
                <?php if (in_array($user->role ?? '', ['bailleur', 'agence', 'admin'])): ?>
                    <a href="edit.php" class="btn btn-primary" style="display: inline-block; padding: 12px 30px;">
                        <i class="fas fa-plus"></i> Ajouter un bien
                    </a>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <!-- Grille des biens -->
            <div class="properties-grid">
                <?php foreach ($biens as $bien): ?>
                    <div class="property-card">
                        <div class="property-image">
                            <img src="<?= !empty($bien->image) ? '/Agence_immo2/public/images/biens/' . $bien->image : '/Agence_immo2/public/images/default.jpg' ?>" 
                                 alt="<?= htmlspecialchars($bien->type ?? 'Bien') ?>">
                            <span class="property-status status-<?= $bien->statut ?? 'disponible' ?>">
                                <?= ucfirst($bien->statut ?? 'disponible') ?>
                            </span>
                        </div>
                        
                        <div class="property-content">
                            <h3 class="property-type"><?= htmlspecialchars($bien->type ?? 'Bien immobilier') ?></h3>
                            
                            <div class="property-address">
                                <i class="fas fa-map-marker-alt"></i>
                                <?= htmlspecialchars(substr($bien->adresse ?? 'Adresse non spécifiée', 0, 50)) ?>
                            </div>
                            
                            <div class="property-price">
                                <?= number_format($bien->prix ?? 0, 0, ',', ' ') ?> FCFA
                                <span>/mois</span>
                            </div>
                            
                            <p class="property-description">
                                <?= htmlspecialchars(substr($bien->description ?? 'Aucune description', 0, 150)) ?>...
                            </p>
                            
                            <div class="property-actions">
                                <a href="details.php?id=<?= $bien->id_bien ?>" class="btn btn-primary">
                                    <i class="fas fa-eye"></i> Voir
                                </a>
                                
                                <?php if (($bien->id_proprietaire ?? 0) == ($user->id ?? 0) || ($user->role ?? '') === 'admin'): ?>
                                    <a href="edit.php?id=<?= $bien->id_bien ?>" class="btn btn-warning">
                                        <i class="fas fa-edit"></i> Modifier
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </main>
</div>

<script>
    // Menu mobile
    document.addEventListener('DOMContentLoaded', function() {
        // Gestion du menu mobile (si nécessaire)
        const menuToggle = document.createElement('button');
        menuToggle.innerHTML = '<i class="fas fa-bars"></i>';
        menuToggle.style.cssText = 'position: fixed; top: 20px; left: 20px; z-index: 1001; background: var(--primary); color: white; border: none; padding: 10px 15px; border-radius: 8px; cursor: pointer; display: none;';
        
        document.body.appendChild(menuToggle);
        
        menuToggle.addEventListener('click', function() {
            document.querySelector('.sidebar').classList.toggle('active');
        });
        
        if (window.innerWidth <= 768) {
            menuToggle.style.display = 'block';
        }
        
        window.addEventListener('resize', function() {
            if (window.innerWidth <= 768) {
                menuToggle.style.display = 'block';
            } else {
                menuToggle.style.display = 'none';
                document.querySelector('.sidebar').classList.remove('active');
            }
        });
    });
</script>
</body>
</html>