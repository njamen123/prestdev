<?php
session_start();
require_once 'config/Database.php';

// Instanciation de la base de données
$db = new Database();

// ==================== CORRECTION ====================
// Utilisation correcte des méthodes request() et recover()
// recover($req, false) => false signifie récupérer plusieurs lignes en tableau d'objets
$req   = $db->request("SELECT * FROM bien WHERE statut='disponible'");
$biens = $db->recover($req, false);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Agence Immo | Accueil</title>

    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <style>
        /* ================= BASE ================= */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: 'Roboto', sans-serif;
            background: #f4f6fb;
            color: #333;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        /* ================= HEADER ================= */
        header {
            background: #003580;
            color: white;
            padding: 16px 5%;
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: relative;
        }
        header h1 {
            font-size: 26px;
        }

        /* NAV MENU */
        nav ul {
            list-style: none;
            display: flex;
            gap: 20px;
        }
        nav a {
            color: white;
            text-decoration: none;
            font-weight: 500;
            padding: 8px 14px;
            border-radius: 6px;
        }
        nav a:hover {
            background: rgba(255,255,255,0.15);
        }

        /* MENU MOBILE TOGGLE */
        .menu-toggle, .dashboard-toggle-btn {
            display: none;
            background: none;
            border: none;
            color: white;
            font-size: 28px;
            cursor: pointer;
        }

        /* ================= FILTER ================= */
        .filters a {
            color: white;
            text-decoration: none;
            font-weight: 500;
            padding: 8px 14px;
            border-radius: 6px;
        }
        .filters {
            background: white;
            margin: 25px 5%;
            padding: 25px;
            border-radius: 14px;
            box-shadow: 0 8px 25px rgba(0,0,0,0.08);
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px,1fr));
            gap: 15px;
        }
        .filters input, .filters select {
            padding: 12px;
            border-radius: 8px;
            border: 1px solid #ccc;
        }
        .filters button {
            background: #003580;
            color: white;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
        }

        /* ================= CONTENT ================= */
        .container {
            flex: 1;
            padding: 0 5%;
        }
        .section-title {
            font-size: 28px;
            font-weight: 700;
            margin: 35px 0 20px;
            color: #003580;
        }

        /* ================= BIENS ================= */
        .services {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px,1fr));
            gap: 25px;
        }
        .card {
            background: white;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            transition: transform 0.3s;
        }
        .card:hover {
            transform: translateY(-6px);
        }
        .card img {
            width: 100%;
            height: 200px;
            object-fit: cover;
        }
        .card-body {
            padding: 20px;
        }
        .card-body h3 {
            color: #003580;
        }
        .address {
            font-size: 13px;
            color: #777;
        }
        .price {
            font-weight: 700;
            color: #e63946;
            margin: 10px 0;
        }
        .btn {
            display: inline-block;
            padding: 10px 18px;
            background: #003580;
            color: white;
            border-radius: 6px;
            text-decoration: none;
        }

        /* ================= DASHBOARD ================= */
        .dashboard a {
            color: white;
            text-decoration: none;
            font-weight: 500;
        }
        .dashboard {
            display: grid;
            grid-template-columns: repeat(2,1fr);
            gap: 30px;
            margin: 40px 0;
        }
        .dashboard .block {
            background: linear-gradient(135deg,#003580,#0056d6);
            color: white;
            border-radius: 18px;
            padding: 40px;
            text-align: center;
            box-shadow: 0 15px 35px rgba(0,0,0,0.2);
            cursor: pointer;
            transition: transform 0.3s;
        }
        .dashboard .block:hover {
            transform: translateY(-6px);
        }
        .dashboard i {
            font-size: 46px;
            margin-bottom: 15px;
        }

        /* ================= MOBILE ================= */
        @media(max-width:768px){
            nav ul {
                display: none;
                flex-direction: column;
                position: absolute;
                top: 60px;
                right: 5%;
                background: #fff;
                width: 220px;
                border-radius: 12px;
                box-shadow: 0 15px 35px rgba(0,0,0,0.25);
                padding: 15px 0;
                z-index: 999;
                overflow: hidden;
                margin-bottom: 20px;
            }
            nav ul li {
                text-align: center;
                margin: 0;
            }
            nav ul li a {
                color: #003580;
                padding: 12px 20px;
                display: block;
                font-weight: 600;
                border-bottom: 1px solid #eee;
            }
            nav ul li a:last-child { border-bottom: none; }
            nav ul.active { display: flex; animation: slideDown 0.3s ease; }
            .menu-toggle { display: block; position: absolute; top: 50%; right: 5%; transform: translateY(-50%); }
            nav ul li:last-child { display: none; } /* masquer inscription sur mobile */
            .dashboard {
                display: none;
                grid-template-columns: 1fr;
                background: #fff;
                position: absolute;
                top: calc(60px + 20px);
                right: 5%;
                width: 250px;
                padding: 15px;
                border-radius: 12px;
                box-shadow: 0 15px 35px rgba(0,0,0,0.25);
                z-index: 998;
            }
            .dashboard a .block {
                background: #003580;
                padding: 20px;
                margin-bottom: 15px;
                border-radius: 12px;
            }
            .dashboard.active { display: grid; animation: slideDown 0.3s ease; }
            .dashboard-toggle-btn {
                display: block;
                position: absolute;
                top: 50%;
                right: 50px;
                transform: translateY(-50%);
            }
            .filters button{ height: 60px; }
        }

        /* ================= FOOTER ================= */
        footer {
            background: #003580;
            color: white;
            text-align: center;
            padding: 25px 5%;
        }
    </style>
</head>

<body>

<header>
    <h1 class="title">Agence Immo</h1>
    <button class="menu-toggle" id="menuToggle" onclick="toggleMenu('entete')">
        <i class="fa fa-bars"></i>
    </button>
    <button class="dashboard-toggle-btn" id="dashToggle" onclick="toggleMenu('dashboard')">
        <i class="fa fa-bars"></i>
    </button>

    <nav id="enteteMenu">
        <ul>
            <li><a href="visiteur.php">Accueil</a></li>
            <li><a href="views/user/login.php">Contrats</a></li>
            <li><a href="views/user/login.php">Chat</a></li>
            <li><a href="views/user/login.php">Connexion</a></li>
            <li><a href="views/user/register.php">Inscription</a></li>
        </ul>
    </nav>
</header>

<div class="filters">
    <select>
        <option>Type de bien</option>
        <option>Appartement</option>
        <option>Maison</option>
        <option>Studio</option>
        <option>Appartement de vente</option>
    </select>
    <input type="text" placeholder="Ville">
    <input type="number" placeholder="Prix max">
    <input type="number" placeholder="Chambres min">
    <button><a href="views/user/login.php">Filtrer</a></button>
</div>

<div class="container">
    <h2 class="section-title">Biens disponibles</h2>

    <div class="services">
        <?php if($biens): foreach($biens as $bien): ?>
            <div class="card">
                <?php 
                // Vérifie si l'image existe, sinon image par défaut
                $imgPath = !empty($bien->image) ? 'public/images/biens/'.$bien->image : 'public/images/default.jpg'; 
                ?>
                <img src="<?= $imgPath ?>" alt="<?= htmlspecialchars($bien->titre) ?>" class="bien-image">

                <div class="card-body">
                    <h3><?= htmlspecialchars($bien->titre) ?></h3>
                    <p class="address"><?= htmlspecialchars($bien->adresse) ?></p>
                    <p><?= htmlspecialchars($bien->description) ?></p>
                    <p class="price"><?= number_format($bien->prix,0,' ',' ') ?> FCFA</p>
                    <a class="btn" href="views/user/login.php">Voir détails</a>
                </div>
            </div>
        <?php endforeach; else: ?>
            <p>Aucun bien disponible.</p>
        <?php endif; ?>
    </div>

    <h2 class="section-title">Fonctionnalités clés</h2>

    <div class="dashboard" id="dashboardMenu">
        <a href="views/user/login.php">
            <div class="block">
                <i class="fa fa-home"></i>
                <h4>Publier un bien</h4>
                <p>Ajoutez et gérez vos biens.</p>
            </div>
        </a>
        <a href="views/user/login.php">
            <div class="block">
                <i class="fa fa-file-contract"></i>
                <h4>Contrats</h4>
                <p>Gérez vos contrats.</p>
            </div>
        </a>
        <a href="views/user/login.php">
            <div class="block">
                <i class="fa fa-comments"></i>
                <h4>Chat</h4>
                <p>Support en temps réel.</p>
            </div>
        </a>
        <a href="views/user/login.php">
            <div class="block">
                <i class="fa fa-chart-line"></i>
                <h4>Statistiques</h4>
                <p>Analyse de performance.</p>
            </div>
        </a>
    </div>
</div>

<footer>
    © 2026 Agence Immo – Plateforme immobilière professionnelle
</footer>

<script>
function toggleMenu(type){
    if(type==='entete'){
        const menu = document.querySelector('nav ul');
        const icon = document.querySelector('#menuToggle i');
        menu.classList.toggle('active');
        if(menu.classList.contains('active')){
            icon.classList.replace('fa-bars','fa-times');
        } else {
            icon.classList.replace('fa-times','fa-bars');
        }
    } else if(type==='dashboard'){
        const dash = document.getElementById('dashboardMenu');
        const icon = document.querySelector('#dashToggle i');
        dash.classList.toggle('active');
        if(dash.classList.contains('active')){
            icon.classList.replace('fa-bars','fa-times');
        } else {
            icon.classList.replace('fa-times','fa-bars');
        }
    }
}
</script>

</body>
</html>
