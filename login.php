<?php
session_start();
require_once "config.php"; // Ensure this file exists

/**
 * Service Configuration
 * Centralized data for both PHP and JavaScript
 */
$services_config = [
    "bar" => [
        "label"    => "Bar & Lounge",
        "password" => "bar123", // In production, use password_hash()
        "bg"       => "https://images.unsplash.com/photo-1514362545857-3bc16c4c7d1b?auto=format&fit=crop&w=1600&q=80",
        "icon"     => "🍸",
        "color"    => "#9b59b6"
    ],
    "cuisine" => [
        "label"    => "Cuisine Centrale",
        "password" => "cuisine123",
        "bg"       => "https://images.unsplash.com/photo-1556909114-f6e7ad7d3136?auto=format&fit=crop&w=1600&q=80",
        "icon"     => "🧑🏼‍🍳",
        "color"    => "#d35400"
    ],
    "snackbar" => [
        "label"    => "Snack Bar",
        "password" => "snack123",
        "bg"       => "https://images.unsplash.com/photo-1568901346375-23c9450c58cd?auto=format&fit=crop&w=1600&q=80",
        "icon"     => "🍔",
        "color"    => "#e74c3c"
    ],
    "patisserie" => [
        "label"    => "Pâtisserie",
        "password" => "patis123",
        "bg"       => "https://images.unsplash.com/photo-1488477181946-6428a0291777?auto=format&fit=crop&w=1600&q=80",
        "icon"     => "🍰",
        "color"    => "#e84393"
    ],
    "menage" => [
        "label"    => "Service Ménage",
        "password" => "menage123",
        "bg"       => "https://images.unsplash.com/photo-1584622650111-993a426fbf0a?auto=format&fit=crop&w=1600&q=80",
        "icon"     => "🧹",
        "color"    => "#27ae60"
    ],
    "technique" => [
        "label"    => "Service Technique",
        "password" => "tech123",
        "bg"       => "https://images.unsplash.com/photo-1581092921461-eab62e97a780?auto=format&fit=crop&w=1600&q=80",
        "icon"     => "🔧",
        "color"    => "#34495e"
    ],
    "spa" => [
        "label"    => "Spa & Bien-être",
        "password" => "spa123",
        "bg"       => "https://images.unsplash.com/photo-1544161515-4ab6ce6db874?auto=format&fit=crop&w=1600&q=80",
        "icon"     => "💆",
        "color"    => "#16a085"
    ],
];

$error = "";
$default_bg = "https://images.unsplash.com/photo-1542314831-068cd1dbfeeb?auto=format&fit=crop&w=1600&q=80";
$default_color = "#b8860b";

// Process Login
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    $input_service = $_POST['service'] ?? '';
    $input_password = $_POST['password'] ?? '';

    if (isset($services_config[$input_service])) {
        $cfg = $services_config[$input_service];
        
        // Simple string comparison as per your logic, 
        // but password_verify() is recommended for production.
        if ($input_password === $cfg['password']) {
            $_SESSION['service'] = $cfg['label'];
            $_SESSION['service_key'] = $input_service;
            $_SESSION['service_color'] = $cfg['color'];
            
            header("Location: bons_jour.php");
            exit;
        } else {
            $error = "Mot de passe incorrect.";
        }
    } else {
        $error = "Veuillez sélectionner un service valide.";
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion Personnel — Kenzi Club Agdal</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --accent-color: <?= $default_color ?>;
            --bg-image: url('<?= $default_bg ?>');
        }

        * { box-sizing: border-box; margin: 0; padding: 0; }

        body {
            font-family: 'Inter', sans-serif;
            height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            background-color: #1a1a1a;
            overflow: hidden;
        }

        /* Background handling for smooth transitions */
        .bg-container {
            position: fixed;
            inset: 0;
            background-image: var(--bg-image);
            background-size: cover;
            background-position: center;
            transition: background-image 0.6s ease-in-out;
            z-index: -1;
        }

        .bg-container::after {
            content: '';
            position: absolute;
            inset: 0;
            background: radial-gradient(circle, rgba(0,0,0,0.2) 0%, rgba(0,0,0,0.7) 100%);
        }

        .login-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            width: 100%;
            max-width: 380px;
            padding: 40px;
            border-radius: 24px;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5);
            border-top: 6px solid var(--accent-color);
            transition: border-color 0.4s ease;
            text-align: center;
        }

        .hotel-brand {
            text-transform: uppercase;
            font-size: 12px;
            letter-spacing: 2px;
            font-weight: 700;
            color: #666;
            margin-bottom: 8px;
        }

        .service-icon {
            font-size: 54px;
            margin: 15px 0;
            display: block;
            filter: drop-shadow(0 4px 6px rgba(0,0,0,0.1));
        }

        .service-title {
            font-size: 24px;
            font-weight: 700;
            color: var(--accent-color);
            margin-bottom: 25px;
            transition: color 0.4s ease;
        }

        .form-group {
            margin-bottom: 15px;
            text-align: left;
        }

        select, input {
            width: 100%;
            padding: 14px 16px;
            border: 2px solid #eee;
            border-radius: 12px;
            font-size: 15px;
            font-family: inherit;
            outline: none;
            transition: all 0.3s ease;
            background: #fdfdfd;
        }

        select:focus, input:focus {
            border-color: var(--accent-color);
            background: #fff;
        }

        button {
            width: 100%;
            padding: 16px;
            background: var(--accent-color);
            color: white;
            border: none;
            border-radius: 12px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            margin-top: 10px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }

        button:hover {
            filter: brightness(1.1);
            transform: translateY(-1px);
        }

        button:active { transform: translateY(0); }

        .error-message {
            background: #fff5f5;
            color: #c53030;
            padding: 12px;
            border-radius: 8px;
            font-size: 14px;
            margin-top: 20px;
            font-weight: 500;
            border-left: 4px solid #c53030;
        }

        .footer {
            margin-top: 25px;
            font-size: 12px;
            color: #999;
        }
    </style>
</head>
<body>

<div class="bg-container" id="bgLayer"></div>

<div class="login-card">
    <div class="hotel-brand">Kenzi Club Agdal Marrakech</div>
    
    <span class="service-icon" id="js-icon">🏨</span>
    <h1 class="service-title" id="js-label">Accès Staff</h1>

    <form method="POST" action="">
        <div class="form-group">
            <select name="service" id="js-service-select" required>
                <option value="" disabled selected>Choisir votre service...</option>
                <?php foreach($services_config as $key => $s): ?>
                    <option value="<?= $key ?>"><?= $s['icon'] ?> <?= $s['label'] ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group">
            <input type="password" name="password" placeholder="Mot de passe" required>
        </div>

        <button type="submit" name="login">Se connecter</button>
    </form>

    <?php if($error): ?>
        <div class="error-message">⚠️ <?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <div class="footer">Espace réservé au personnel autorisé</div>
</div>

<script>
    // Inject PHP config into JS safely
    const services = <?= json_encode($services_config) ?>;
    const root = document.documentElement;
    const bgLayer = document.getElementById('bgLayer');
    const iconEl = document.getElementById('js-icon');
    const labelEl = document.getElementById('js-label');
    const selectEl = document.getElementById('js-service-select');

    selectEl.addEventListener('change', function() {
        const val = this.value;
        const data = services[val];

        if (data) {
            // Update UI Colors
            root.style.setProperty('--accent-color', data.color);
            root.style.setProperty('--bg-image', `url('${data.bg}')`);
            
            // Update Text & Icons
            iconEl.textContent = data.icon;
            labelEl.textContent = data.label;
            
            // Subtle animation effect
            labelEl.style.animation = 'none';
            labelEl.offsetHeight; // trigger reflow
            labelEl.style.animation = 'fadeIn 0.5s ease';
        }
    });

    // Add CSS Animation via JS
    const style = document.createElement('style');
    style.innerHTML = `@keyframes fadeIn { from { opacity: 0; transform: translateY(5px); } to { opacity: 1; transform: translateY(0); } }`;
    document.head.appendChild(style);
</script>

</body>
</html>