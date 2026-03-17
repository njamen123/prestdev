<?php
session_start();

if (!isset($_SESSION['user']) || !in_array($_SESSION['user']->role, ['bailleur', 'agence', 'admin'])) {
    header("Location: ../user/login.php");
    exit();
}

require_once __DIR__ . '/../../config/Database.php';
require_once __DIR__ . '/../../app/models/Bien.php';

$bienModel = new Bien();
$user = $_SESSION['user'];
$bien = null;
$isEdit = false;
$error = '';
$success = '';

// Si c'est une modification
if (isset($_GET['id'])) {
    $bien = $bienModel->getById($_GET['id']);
    if ($bien && ($bien->id_proprietaire == $user->id || $user->role === 'admin')) {
        $isEdit = true;
    } else {
        header("Location: bien.php");
        exit();
    }
}

// Traitement du formulaire
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $image_name = $bien->image ?? '';
    
    // Upload d'image
    if (isset($_FILES['image']) && $_FILES['image']['error'] === 0) {
        $uploadDir = __DIR__ . '/../../public/images/biens/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }
        
        $extension = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
        $image_name = uniqid() . '.' . $extension;
        $uploadFile = $uploadDir . $image_name;
        
        if (!move_uploaded_file($_FILES['image']['tmp_name'], $uploadFile)) {
            $error = "Erreur lors de l'upload de l'image";
        }
    }
    
    if (!$error) {
        $data = [
            'type' => $_POST['type'],
            'description' => $_POST['description'],
            'adresse' => $_POST['adresse'],
            'prix' => $_POST['prix'],
            'image' => $image_name,
            'statut' => $_POST['statut'] ?? 'disponible'
        ];
        
        if ($isEdit) {
            if ($bienModel->update($bien->id_bien, $data)) {
                $success = "Bien modifié avec succès";
                $bien = $bienModel->getById($bien->id_bien);
            } else {
                $error = "Erreur lors de la modification";
            }
        } else {
            $id = $bienModel->create($data, $user->id);
            if ($id) {
                $success = "Bien ajouté avec succès";
                header("Location: details.php?id=" . $id);
                exit();
            } else {
                $error = "Erreur lors de l'ajout";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $isEdit ? 'Modifier' : 'Ajouter' ?> un bien - Agence Immo</title>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../../public/css/bien.css">
    <style>
        .form-container {
            background: white;
            border-radius: 20px;
            padding: 40px;
            max-width: 800px;
            margin: 0 auto;
            box-shadow: 0 20px 60px rgba(0,0,0,0.1);
        }
        .form-group {
            margin-bottom: 20px;
        }
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: #333;
        }
        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 14px;
        }
        .form-group textarea {
            min-height: 120px;
            resize: vertical;
        }
        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #667eea;
        }
        .current-image {
            margin-top: 10px;
            padding: 10px;
            background: #f5f5f5;
            border-radius: 8px;
        }
        .current-image img {
            max-width: 200px;
            border-radius: 8px;
        }
        .btn-submit {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            padding: 14px 30px;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            width: 100%;
        }
        .btn-submit:hover {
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
        }
        .message.error {
            background: #f8d7da;
            color: #721c24;
        }
        .back-link {
            display: inline-block;
            margin-bottom: 20px;
            color: #667eea;
            text-decoration: none;
        }
    </style>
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
                <div class="menu-section-title">Compte</div>
                <a href="../user/mon-profil.php"><i class="fas fa-user-circle"></i> Mon profil</a>
                <a href="../user/logout.php" style="color:#fca5a5"><i class="fas fa-sign-out-alt"></i> Déconnexion</a>
            </div>
        </nav>
    </aside>

    <main class="content">
        <a href="bien.php" class="back-link"><i class="fas fa-arrow-left"></i> Retour à la liste</a>
        
        <div class="form-container">
            <h1 style="margin-bottom: 30px;"><?= $isEdit ? 'Modifier' : 'Ajouter' ?> un bien</h1>
            
            <?php if ($error): ?>
                <div class="message error"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="message success"><?= htmlspecialchars($success) ?></div>
            <?php endif; ?>
            
            <form method="POST" enctype="multipart/form-data">
                <div class="form-group">
                    <label>Type de bien</label>
                    <select name="type" required>
                        <option value="">Sélectionnez un type</option>
                        <option value="appartement" <?= ($bien->type ?? '') == 'appartement' ? 'selected' : '' ?>>Appartement</option>
                        <option value="maison" <?= ($bien->type ?? '') == 'maison' ? 'selected' : '' ?>>Maison</option>
                        <option value="studio" <?= ($bien->type ?? '') == 'studio' ? 'selected' : '' ?>>Studio</option>
                        <option value="bureau" <?= ($bien->type ?? '') == 'bureau' ? 'selected' : '' ?>>Bureau</option>
                        <option value="commerce" <?= ($bien->type ?? '') == 'commerce' ? 'selected' : '' ?>>Local commercial</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>Adresse complète</label>
                    <input type="text" name="adresse" value="<?= htmlspecialchars($bien->adresse ?? '') ?>" required placeholder="Ex: Quartier, Rue, Ville">
                </div>
                
                <div class="form-group">
                    <label>Description</label>
                    <textarea name="description" required placeholder="Décrivez le bien (surface, nombre de pièces, équipements...)"><?= htmlspecialchars($bien->description ?? '') ?></textarea>
                </div>
                
                <div class="form-group">
                    <label>Prix mensuel (FCFA)</label>
                    <input type="number" name="prix" value="<?= htmlspecialchars($bien->prix ?? '') ?>" required min="0" step="1000">
                </div>
                
                <?php if ($isEdit): ?>
                    <div class="form-group">
                        <label>Statut</label>
                        <select name="statut">
                            <option value="disponible" <?= ($bien->statut ?? '') == 'disponible' ? 'selected' : '' ?>>Disponible</option>
                            <option value="loué" <?= ($bien->statut ?? '') == 'loué' ? 'selected' : '' ?>>Loué</option>
                            <option value="indisponible" <?= ($bien->statut ?? '') == 'indisponible' ? 'selected' : '' ?>>Indisponible</option>
                        </select>
                    </div>
                <?php endif; ?>
                
                <div class="form-group">
                    <label>Image du bien</label>
                    <input type="file" name="image" accept="image/*" <?= $isEdit ? '' : 'required' ?>>
                    <?php if ($isEdit && !empty($bien->image)): ?>
                        <div class="current-image">
                            <p>Image actuelle :</p>
                            <img src="/Agence_immo/public/images/biens/<?= $bien->image ?>" alt="Image actuelle">
                        </div>
                    <?php endif; ?>
                </div>
                
                <button type="submit" class="btn-submit">
                    <i class="fas fa-save"></i> <?= $isEdit ? 'Modifier' : 'Publier' ?> le bien
                </button>
            </form>
        </div>
    </main>
</div>
</body>
</html>