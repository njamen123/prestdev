<?php
ini_set('display_errors',1);
ini_set('display_startup_errors',1);
error_reporting(E_ALL);

session_start();

if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit();
}

require_once __DIR__ . '/../../config/Database.php';
require_once __DIR__ . '/../../app/models/User.php';

$userModel = new User();
$user = $_SESSION['user'];
$message = '';

// Récupérer les informations complètes
$user_data = $userModel->getById($user->id);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($userModel->update($user->id, $_POST)) {
        // Mettre à jour la session
        $user_data = $userModel->getById($user->id);
        $_SESSION['user'] = $user_data;
        $message = ['type' => 'success', 'text' => 'Profil mis à jour avec succès'];
    } else {
        $message = ['type' => 'error', 'text' => 'Erreur lors de la mise à jour'];
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mon Profil - Agence Immo</title>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../../public/css/style.css">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            font-family: 'Roboto', sans-serif;
            padding: 20px;
        }
        .profile-container {
            max-width: 600px;
            margin: 0 auto;
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            padding: 40px;
        }
        .profile-header {
            text-align: center;
            margin-bottom: 30px;
        }
        .profile-avatar {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 40px;
            font-weight: 700;
            margin: 0 auto 20px;
        }
        .back-link {
            display: inline-block;
            margin-bottom: 20px;
            color: #667eea;
            text-decoration: none;
            font-weight: 500;
        }
        .back-link:hover {
            text-decoration: underline;
        }
        .form-group {
            margin-bottom: 20px;
        }
        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: 500;
            color: #333;
        }
        .form-group input {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 14px;
        }
        .form-group input:focus {
            outline: none;
            border-color: #667eea;
        }
        .btn-save {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            padding: 14px 20px;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            width: 100%;
        }
        .btn-save:hover {
            opacity: 0.9;
        }
        .message {
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        .message.success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        .message.error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        .info-text {
            font-size: 13px;
            color: #666;
            margin-top: 5px;
        }
    </style>
</head>
<body>
    <div class="profile-container">
        <a href="profile.php" class="back-link"><i class="fas fa-arrow-left"></i> Retour au tableau de bord</a>
        
        <div class="profile-header">
            <div class="profile-avatar">
                <?= strtoupper(substr($user_data->prenom, 0, 1) . substr($user_data->nom, 0, 1)) ?>
            </div>
            <h1><?= htmlspecialchars($user_data->prenom . ' ' . $user_data->nom) ?></h1>
            <p style="color: #666;"><?= ucfirst($user_data->role) ?></p>
        </div>

        <?php if ($message): ?>
            <div class="message <?= $message['type'] ?>">
                <?= htmlspecialchars($message['text']) ?>
            </div>
        <?php endif; ?>

        <form method="POST">
            <div class="form-group">
                <label>Nom</label>
                <input type="text" name="nom" value="<?= htmlspecialchars($user_data->nom) ?>" required>
            </div>

            <div class="form-group">
                <label>Prénom</label>
                <input type="text" name="prenom" value="<?= htmlspecialchars($user_data->prenom) ?>" required>
            </div>

            <div class="form-group">
                <label>Email</label>
                <input type="email" name="email" value="<?= htmlspecialchars($user_data->email) ?>" required>
                <div class="info-text">L'email est utilisé pour la connexion</div>
            </div>

            <div class="form-group">
                <label>Téléphone</label>
                <input type="tel" name="telephone" value="<?= htmlspecialchars($user_data->telephone ?? '') ?>">
            </div>

            <div class="form-group">
                <label>Rôle</label>
                <input type="text" value="<?= ucfirst($user_data->role) ?>" disabled style="background: #f5f5f5;">
                <div class="info-text">Le rôle ne peut pas être modifié</div>
            </div>

            <button type="submit" class="btn-save">
                <i class="fas fa-save"></i> Enregistrer les modifications
            </button>
        </form>
    </div>
</body>
</html>