<?php
session_start();

require_once __DIR__ . '/config/Database.php';

header("Location: /Agence_immo2/visiteur.php");
exit();