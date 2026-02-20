<?php
// --- CONFIGURATION ET LOGIQUE PHP ---
 
// Liste des villes disponibles
$villes = [
    "Paris"     => ["lat" => 48.8566, "lon" => 2.3522],
    "Lyon"      => ["lat" => 45.7640, "lon" => 4.8357],
    "Marseille" => ["lat" => 43.2965, "lon" => 5.3699],
    "Bordeaux"  => ["lat" => 44.8378, "lon" => -0.5792],
    "Lille"     => ["lat" => 50.6292, "lon" => 3.0573],
    "Nantes"    => ["lat" => 47.2184, "lon" => -1.5536],
    "Strasbourg"=> ["lat" => 48.5734, "lon" => 7.7521],
    "Nice"      => ["lat" => 43.7102, "lon" => 7.2620]
];
 
// Récupération de la ville (Paris par défaut)
$villeChoisie = isset($_GET['ville']) ? $_GET['ville'] : "Paris";
 
// Vérification si la ville existe dans notre liste (sécurité)
if (!array_key_exists($villeChoisie, $villes)) {
    $villeChoisie = "Paris";
}
 
$lat = $villes[$villeChoisie]["lat"];
$lon = $villes[$villeChoisie]["lon"];
 
// URL de l'API Open-Meteo
$url = "https://api.open-meteo.com/v1/forecast?latitude=$lat&longitude=$lon&current_weather=true&daily=temperature_2m_max,temperature_2m_min,weathercode&timezone=Europe/Paris";
 
// Récupération des données (suppression des erreurs avec @ pour gérer manuellement)
$json = @file_get_contents($url);
$data = json_decode($json, true);
 
// Fonction pour traduire les codes WMO en texte français
function traduireMeteo($code) {
    $codes = [
        0 => "Ciel dégagé",
        1 => "Peu nuageux",
        2 => "Partiellement nuageux",
        3 => "Couvert",
        45 => "Brouillard",
        51 => "Bruine",
        61 => "Pluie faible",
        63 => "Pluie modérée",
        65 => "Forte pluie",
        71 => "Neige",
        95 => "Orage"
    ];
    return isset($codes[$code]) ? $codes[$code] : "Code inconnu ($code)";
}
 
/**
 * Fonction pour obtenir une icône (émoji) basée sur le code météo WMO.
 * Ajout pour répondre à la demande de l'utilisateur.
 */
function getIconeMeteo($code) {
    // Les codes sont simplifiés pour les émojis
    if (in_array($code, [0])) return '☀️'; // Dégagé
    if (in_array($code, [1, 2])) return '🌤️'; // Peu/Partiellement nuageux
    if (in_array($code, [3])) return '☁️'; // Couvert
    if (in_array($code, [45])) return '🌫️'; // Brouillard
    if (in_array($code, [51, 61])) return '🌦️'; // Bruine/Pluie faible
    if (in_array($code, [63, 65])) return '🌧️'; // Pluie modérée/forte
    if (in_array($code, [71])) return '❄️'; // Neige
    if (in_array($code, [95])) return '🌩️'; // Orage
    return '❓'; // Icône par défaut
}
?>
 
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Météo - <?= $villeChoisie ?></title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; background-color: #f4f4f4; color: #333; }
        .container { max-width: 800px; margin: 0 auto; background: #fff; padding: 20px; border: 1px solid #ddd; }
       
        h1, h2 { text-align: center; color: #2c3e50; }
       
        /* Formulaire */
        .form-group { text-align: center; margin-bottom: 30px; padding: 15px; background: #ecf0f1; }
        select, button { padding: 8px; font-size: 1rem; }
 
        /* Bloc Actuel */
        .actuel { text-align: center; padding: 20px; border: 1px solid #ccc; margin-bottom: 20px; background: #eaf2f8; }
        .temperature-grosse { font-size: 2.5em; font-weight: bold; margin: 10px 0; }
        /* Style pour l'icône météo */
        .icone-meteo { font-size: 3em; margin-bottom: 10px; display: block; }
       
 
        /* Tableau */
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { border: 1px solid #ccc; padding: 10px; text-align: center; }
        th { background-color: #34495e; color: white; }
       
        /* Indication visuelle simple */
        .max { color: #c0392b; font-weight: bold; } /* Rouge pour le chaud */
        .min { color: #2980b9; font-weight: bold; } /* Bleu pour le froid */
    </style>
</head>
<body>
 
<div class="container">
    <h1>Application Météo</h1>
 
    <div class="form-group">
        <form method="GET">
            <label for="ville">Sélectionnez une ville : </label>
            <select name="ville" id="ville">
                <?php foreach($villes as $nom => $coords): ?>
                    <option value="<?= $nom ?>" <?= ($nom === $villeChoisie) ? 'selected' : '' ?>>
                        <?= $nom ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <button type="submit">Afficher</button>
        </form>
    </div>
 
    <?php if($data): ?>
       
        <div class="actuel">
            <h2>Météo actuelle à <?= $villeChoisie ?></h2>
           
            <span class="icone-meteo">
                <?= getIconeMeteo($data['current_weather']['weathercode']) ?>
            </span>
           
            <div class="temperature-grosse"><?= $data['current_weather']['temperature'] ?> &deg;C</div>
            <p>Condition : <strong><?= traduireMeteo($data['current_weather']['weathercode']) ?></strong></p>
            <p>Vitesse du vent : <?= $data['current_weather']['windspeed'] ?> km/h</p>
        </div>
 
        <h2>Prévisions sur 7 jours</h2>
        <table>
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Maximum</th>
                    <th>Minimum</th>
                    <th>Condition</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $jours = $data['daily'];
                $nbJours = count($jours['time']);
               
                for($i = 0; $i < $nbJours; $i++):
                    // Formatage de la date (Année-Mois-Jour vers Jour/Mois/Année)
                    $dateFr = date("d/m/Y", strtotime($jours['time'][$i]));
                ?>
                <tr>
                    <td><?= $dateFr ?></td>
                    <td class="max"><?= $jours['temperature_2m_max'][$i] ?> &deg;C</td>
                    <td class="min"><?= $jours['temperature_2m_min'][$i] ?> &deg;C</td>
                    <td><?= traduireMeteo($jours['weathercode'][$i]) ?></td>
                </tr>
                <?php endfor; ?>
            </tbody>
        </table>
 
    <?php else: ?>
        <p style="color: red; text-align: center; font-weight: bold;">
            Erreur : Impossible de récupérer les données météo pour le moment.
        </p>
    <?php endif; ?>
 
</div>
 
</body>
</html>