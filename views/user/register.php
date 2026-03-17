<?php
session_start();
require_once __DIR__ . '/../../config/Database.php';
require_once __DIR__ . '/../../app/models/User.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user = new User();
    $result = $user->register($_POST);
    
    if ($result['success']) {
        $_SESSION['success'] = $result['message'];
        header('Location: login.php');
        exit;
    } else {
        $error = $result['message'];
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inscription - Agence Immo</title>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../../public/css/style.css">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Roboto', sans-serif;
        }
        .form-container {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            width: 100%;
            max-width: 450px;
            margin: 20px;
        }
    </style>
</head>
<body>
<div class="form-container">
    <h2>Créer un compte</h2>
    
    <?php if ($error): ?>
        <div class="error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
    
    <form method="POST" action="">
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px;">
            <input type="text" name="nom" placeholder="Nom" required value="<?= htmlspecialchars($_POST['nom'] ?? '') ?>">
            <input type="text" name="prenom" placeholder="Prénom" required value="<?= htmlspecialchars($_POST['prenom'] ?? '') ?>">
        </div>
        
        <input type="email" name="email" placeholder="Adresse email" required value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
        <input type="tel" name="telephone" placeholder="Téléphone (optionnel)" value="<?= htmlspecialchars($_POST['telephone'] ?? '') ?>">
        <input type="password" name="mot_de_passe" placeholder="Mot de passe" required>
        
        <select name="role" required>
            <option value="">Je suis...</option>
            <option value="locataire" <?= (isset($_POST['role']) && $_POST['role'] === 'locataire') ? 'selected' : '' ?>>Locataire (je cherche un logement)</option>
            <option value="bailleur" <?= (isset($_POST['role']) && $_POST['role'] === 'bailleur') ? 'selected' : '' ?>>Bailleur (je propose un logement)</option>
        </select>
        
        <button type="submit">S'inscrire</button>
    </form>
    
    <p style="margin-top: 20px;">
        Déjà inscrit ? <a href="login.php">Connectez-vous</a>
    </p>
</div>
</body>
</html>