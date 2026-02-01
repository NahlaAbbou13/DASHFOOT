<?php
$serveur = "localhost";
$utilisateur = "root";
$mot_de_passe = ""; // Par défaut, le mot de passe est vide avec XAMPP
$base_de_donnees = "championnat_db";

$connexion = new mysqli($serveur, $utilisateur, $mot_de_passe, $base_de_donnees);

// Vérifier la connexion
if ($connexion->connect_error) {
    die("Échec de la connexion : " . $connexion->connect_error);
}

// S'assurer que les données sont encodées en UTF-8
$connexion->set_charset("utf8mb4");
?>