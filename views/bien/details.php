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
require_once __DIR__ . '/../../app/models/Bien.php';
require_once __DIR__ . '/../../app/models/ChatMessage.php';

$bienModel = new Bien();
$messageModel = new ChatMessage();
$user = $_SESSION['user'];

if (!isset($_GET['id'])) {
    header("Location: bien.php");
    exit();
}

$bien = $bienModel->getById($_GET['id']);
if (!$bien) {
    header("Location: bien.php");
    exit();
}

$unread_count = $messageModel->getUnreadCount($user->id);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($bien->type) ?> - Agence Immo</title>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../../public/css/bien.css">
</head>
<body>
<div class="dashboard">
    <aside class="sidebar">
        <div class="sidebar-header">
            <h2>Agence Immo</h2>
            <span class="sidebar-role"><?= ucfirst(htmlspecialchars($user->role)) ?></span>
        </div>
        <nav class="sidebar-menu">
            <div class="menu-section">
                <div class="menu-section-title">Principal</div>
                <a href="../user/profile.php"><i class="fas fa-home"></i> Tableau de bord</a>
                <a href="bien.php" class="active"><i class="fas fa-building"></i> Mes biens</a>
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
                <a href="../user/logout.php" style="color:#fca5a5"><i class="fas fa-sign-out-alt"></i> Déconnexion</a>
            </div>
        </nav>
    </aside>

    <main class="content">
        <a href="bien.php" class="back-link" style="display: inline-block; margin-bottom: 20px; color: #fff; text-decoration: none;">
            <i class="fas fa-arrow-left"></i> Retour à la liste
        </a>

        <div style="background: white; border-radius: 20px; padding: 30px; box-shadow: 0 20px 60px rgba(0,0,0,0.1);">
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 30px;">
                <!-- Image -->
                <div>
                    <img src="<?= !empty($bien->image) ? '/Agence_immo/public/images/biens/' . $bien->image : '/Agence_immo/public/images/default.jpg' ?>" 
                         alt="<?= htmlspecialchars($bien->type) ?>" 
                         style="width: 100%; height: 400px; object-fit: cover; border-radius: 12px;">
                </div>

                <!-- Infos -->
                <div>
                    <span class="detail-status <?= $bien->statut ?>">
                        <?= ucfirst($bien->statut) ?>
                    </span>
                    
                    <h1 style="font-size: 32px; margin: 20px 0 10px;"><?= htmlspecialchars($bien->type) ?></h1>
                    
                    <p style="font-size: 16px; color: #666; margin-bottom: 20px;">
                        <i class="fas fa-map-marker-alt" style="color: #667eea;"></i>
                        <?= htmlspecialchars($bien->adresse) ?>
                    </p>

                    <div style="background: #f5f5f5; padding: 20px; border-radius: 12px; margin-bottom: 20px;">
                        <p style="font-size: 28px; font-weight: 700; color: #10b981;">
                            <?= number_format($bien->prix, 0, ',', ' ') ?> FCFA
                            <span style="font-size: 14px; color: #666;">/mois</span>
                        </p>
                    </div>

                    <div style="margin-bottom: 30px;">
                        <h3 style="margin-bottom: 10px;">Description</h3>
                        <p style="color: #666; line-height: 1.6;"><?= nl2br(htmlspecialchars($bien->description)) ?></p>
                    </div>

                    <!-- Propriétaire -->
                    <div class="owner-card">
                        <h3>Propriétaire</h3>
                        <p><strong><?= htmlspecialchars($bien->prenom . ' ' . $bien->nom) ?></strong></p>
                        <p><i class="fas fa-envelope"></i> <a href="mailto:<?= $bien->email ?>" class="email"><?= $bien->email ?></a></p>
                        <?php if (!empty($bien->telephone)): ?>
                            <p><i class="fas fa-phone"></i> <?= htmlspecialchars($bien->telephone) ?></p>
                        <?php endif; ?>
                    </div>

                    <!-- Actions -->
                    <div style="display: flex; gap: 15px; margin-top: 30px;">
                        <?php if ($bien->id_proprietaire != $user->id && $bien->statut === 'disponible'): ?>
                            <form method="POST" action="../chat/chat.php" style="flex: 1;">
                                <input type="hidden" name="start_conversation" value="1">
                                <input type="hidden" name="target_user" value="<?= $bien->id_proprietaire ?>">
                                <button type="submit" class="action-btn" style="width: 100%;">
                                    <i class="fas fa-comment"></i> Contacter le propriétaire
                                </button>
                            </form>
                        <?php endif; ?>
                        
                        <?php if ($bien->id_proprietaire == $user->id || $user->role === 'admin'): ?>
                            <a href="edit.php?id=<?= $bien->id_bien ?>" class="action-btn" style="flex: 1; background: #f59e0b;">
                                <i class="fas fa-edit"></i> Modifier
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </main>
</div>
</body>
</html>