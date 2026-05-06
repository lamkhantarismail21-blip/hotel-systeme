<?php
session_start();
require_once "config.php";

// 1. Security Check
if (!isset($_SESSION['service'])) {
    header("Location: login.php");
    exit;
}

// 2. Theming Configuration
$service = $_SESSION['service'];
$service_key = $_SESSION['service_key'] ?? 'technique';
$accent_color = $_SESSION['service_color'] ?? '#b8860b';
$service_icon = $_SESSION['service_icon'] ?? '🏨';

// Fallback backgrounds if not set in session
$bg_images = [
    "bar" => "https://images.unsplash.com/photo-1514362545857-3bc16c4c7d1b?auto=format&fit=crop&w=1600&q=80",
    "cuisine" => "https://images.unsplash.com/photo-1556909114-f6e7ad7d3136?auto=format&fit=crop&w=1600&q=80",
    "snackbar" => "https://images.unsplash.com/photo-1568901346375-23c9450c58cd?auto=format&fit=crop&w=1600&q=80",
    "patisserie" => "https://images.unsplash.com/photo-1488477181946-6428a0291777?auto=format&fit=crop&w=1600&q=80",
    "menage" => "https://images.unsplash.com/photo-1584622650111-993a426fbf0a?auto=format&fit=crop&w=1600&q=80",
    "technique" => "https://images.unsplash.com/photo-1581092921461-eab62e97a780?auto=format&fit=crop&w=1600&q=80",
    "spa" => "https://images.unsplash.com/photo-1544161515-4ab6ce6db874?auto=format&fit=crop&w=1600&q=80",
];
$current_bg = $bg_images[$service_key] ?? $bg_images['technique'];

// 3. Logic: Session & Bon Initialization
$session_key = 'bon_id_' . $service_key;

if (!isset($_SESSION[$session_key])) {
    $svc_safe = $conn->real_escape_string($service);
    $numero = "BON-" . date("Ymd") . "-" . strtoupper(substr($service_key, 0, 3)) . "-" . rand(100, 999);
    $conn->query("INSERT INTO bons (service, numero, date_commande, statut) VALUES ('$svc_safe', '$numero', CURDATE(), 'en_cours')");
    $_SESSION[$session_key] = $conn->insert_id;
}
$bon_id = $_SESSION[$session_key];

// 4. Logic: Actions (Add, Delete, Send)
if (isset($_POST['ajouter'])) {
    $produit = $conn->real_escape_string(trim($_POST['produit']));
    $quantite = (float)$_POST['quantite'];
    $unite = $conn->real_escape_string($_POST['unite']);
    if (!empty($produit) && $quantite > 0) {
        $conn->query("INSERT INTO bon_lignes (bon_id, produit, quantite, unite) VALUES ($bon_id, '$produit', $quantite, '$unite')");
    }
    header("Location: bons_jour.php"); exit;
}

if (isset($_GET['supprimer'])) {
    $lid = (int)$_GET['supprimer'];
    $conn->query("DELETE FROM bon_lignes WHERE id=$lid AND bon_id=$bon_id");
    header("Location: bons_jour.php"); exit;
}

if (isset($_GET['envoyer'])) {
    $conn->query("UPDATE bons SET statut='envoye', date_commande=NOW() WHERE id=$bon_id");
    unset($_SESSION[$session_key]);
    header("Location: bons_jour.php"); exit;
}

if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: login.php"); exit;
}

// 5. Fetch Data
$lignes = $conn->query("SELECT * FROM bon_lignes WHERE bon_id=$bon_id ORDER BY id DESC");
$info = $conn->query("SELECT * FROM bons WHERE id=$bon_id")->fetch_assoc();
$historique = $conn->query("SELECT * FROM bons WHERE service='".$conn->real_escape_string($service)."' AND statut != 'en_cours' ORDER BY id DESC LIMIT 5");
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $service ?> — Kenzi Club Agdal</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --accent: <?= $accent_color ?>;
            --glass: rgba(255, 255, 255, 0.95);
        }

        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'Inter', sans-serif;
            background: #1a1a1a;
            color: #2d3436;
            line-height: 1.6;
            min-height: 100vh;
        }

        /* Responsive Background */
        .bg-fixed {
            position: fixed;
            inset: 0;
            background: url('<?= $current_bg ?>') center/cover no-repeat;
            z-index: -1;
        }
        .bg-fixed::after {
            content: '';
            position: absolute;
            inset: 0;
            background: rgba(0,0,0,0.5);
            backdrop-filter: blur(3px);
        }

        .main-container {
            max-width: 1000px;
            margin: 0 auto;
            padding: 20px;
        }

        /* Header Section */
        header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: var(--glass);
            padding: 15px 25px;
            border-radius: 20px;
            margin-bottom: 25px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
        }
        .user-profile { display: flex; align-items: center; gap: 15px; }
        .profile-icon {
            width: 50px; height: 50px;
            background: var(--accent);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 15px;
            font-size: 24px;
        }
        .user-info h1 { font-size: 18px; font-weight: 700; color: #1a1a1a; }
        .user-info p { font-size: 12px; color: #666; text-transform: uppercase; letter-spacing: 1px; }

        .btn-logout {
            padding: 10px 18px;
            border-radius: 12px;
            background: #f8f9fa;
            color: #e74c3c;
            text-decoration: none;
            font-size: 13px;
            font-weight: 600;
            transition: 0.3s;
            border: 1px solid #eee;
        }
        .btn-logout:hover { background: #fff5f5; }

        /* Content Grid */
        .grid-layout {
            display: grid;
            grid-template-columns: 1fr 350px;
            gap: 25px;
        }

        .card {
            background: var(--glass);
            border-radius: 24px;
            padding: 25px;
            box-shadow: 0 15px 35px rgba(0,0,0,0.1);
            margin-bottom: 25px;
        }

        .card-title {
            font-size: 16px;
            font-weight: 700;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        /* Form Styling */
        .form-grid {
            display: grid;
            grid-template-columns: 2fr 1fr 1fr;
            gap: 15px;
        }
        .input-group label {
            display: block;
            font-size: 11px;
            font-weight: 700;
            margin-bottom: 6px;
            color: #888;
            text-transform: uppercase;
        }
        input, select {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #eee;
            border-radius: 12px;
            font-family: inherit;
            font-size: 14px;
            transition: 0.3s;
        }
        input:focus { border-color: var(--accent); outline: none; }

        .btn-primary {
            width: 100%;
            padding: 14px;
            background: var(--accent);
            color: white;
            border: none;
            border-radius: 12px;
            font-weight: 700;
            cursor: pointer;
            transition: 0.3s;
            margin-top: 10px;
        }
        .btn-primary:hover { filter: brightness(1.1); transform: translateY(-2px); }

        /* Table Styling */
        .table-container { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; }
        th { text-align: left; padding: 12px; font-size: 12px; color: #999; border-bottom: 1px solid #eee; }
        td { padding: 15px 12px; font-size: 14px; border-bottom: 1px solid #f9f9f9; }
        .row-item { font-weight: 600; }
        .row-qty { color: var(--accent); font-weight: 700; }

        .btn-delete {
            color: #ff7675;
            text-decoration: none;
            font-size: 18px;
            transition: 0.3s;
        }
        .btn-delete:hover { color: #d63031; }

        /* History & Status */
        .history-item {
            padding: 15px;
            background: #f8f9fa;
            border-radius: 15px;
            margin-bottom: 10px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .status-badge {
            padding: 4px 10px;
            border-radius: 8px;
            font-size: 10px;
            font-weight: 800;
            text-transform: uppercase;
        }
        .status-envoye { background: #e3f2fd; color: #1976d2; }
        .status-en_cours { background: #fff3e0; color: #f57c00; }

        .empty-state {
            text-align: center;
            padding: 40px;
            color: #ccc;
        }
        .empty-state span { font-size: 50px; display: block; margin-bottom: 10px; }

        /* Submit Button */
        .action-footer {
            margin-top: 20px;
            text-align: right;
        }
        .btn-send {
            display: inline-block;
            background: #27ae60;
            color: white;
            padding: 15px 35px;
            border-radius: 15px;
            text-decoration: none;
            font-weight: 700;
            box-shadow: 0 10px 20px rgba(39, 174, 96, 0.2);
            transition: 0.3s;
        }
        .btn-send:hover { transform: scale(1.05); background: #219150; }
        .btn-send.disabled { background: #ccc; cursor: not-allowed; box-shadow: none; }

        @media (max-width: 850px) {
            .grid-layout { grid-template-columns: 1fr; }
            .form-grid { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>

<div class="bg-fixed"></div>

<div class="main-container">
    <header>
        <div class="user-profile">
            <div class="profile-icon"><?= $service_icon ?></div>
            <div class="user-info">
                <p>Kenzi Club Agdal</p>
                <h1><?= htmlspecialchars($service) ?></h1>
            </div>
        </div>
        <a href="?logout=1" class="btn-logout" onclick="return confirm('Déconnexion ?')">Déconnexion</a>
    </header>

    <div class="grid-layout">
        <!-- Main Panel -->
        <main>
            <div class="card">
                <div class="card-title">🧾 Bon en cours : <span style="color: var(--accent)"><?= $info['numero'] ?></span></div>
                
                <form method="POST" class="form-grid">
                    <div class="input-group">
                        <label>Désignation du Produit</label>
                        <input type="text" name="produit" placeholder="Nom de l'article..." required autocomplete="off">
                    </div>
                    <div class="input-group">
                        <label>Quantité</label>
                        <input type="number" name="quantite" step="0.01" placeholder="0.00" required>
                    </div>
                    <div class="input-group">
                        <label>Unité</label>
                        <select name="unite">
                            <option value="kg">Kilogrammes (kg)</option>
                            <option value="litre">Litres (L)</option>
                            <option value="pièces">Pièces (U)</option>
                            <option value="boîte">Boîtes</option>
                            <option value="sac">Sacs</option>
                        </select>
                    </div>
                    <div style="grid-column: 1 / -1">
                        <button type="submit" name="ajouter" class="btn-primary">Ajouter au Panier</button>
                    </div>
                </form>
            </div>

            <div class="card" style="min-height: 300px;">
                <div class="card-title">📦 Articles demandés</div>
                <div class="table-container">
                    <?php if($lignes->num_rows > 0): ?>
                        <table>
                            <thead>
                                <tr>
                                    <th>Article</th>
                                    <th style="text-align: center;">Quantité</th>
                                    <th style="text-align: right;">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while($r = $lignes->fetch_assoc()): ?>
                                    <tr>
                                        <td class="row-item"><?= htmlspecialchars($r['produit']) ?></td>
                                        <td class="row-qty" style="text-align: center;"><?= $r['quantite'] ?> <small><?= $r['unite'] ?></small></td>
                                        <td style="text-align: right;">
                                            <a href="?supprimer=<?= $r['id'] ?>" class="btn-delete" title="Supprimer">×</a>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                        
                        <div class="action-footer">
                            <a href="?envoyer=1" class="btn-send" onclick="return confirm('Confirmer l\'envoi au contrôle ?')">Envoyer la Commande</a>
                        </div>

                    <?php else: ?>
                        <div class="empty-state">
                            <span>🛒</span>
                            <p>Votre panier est vide.<br>Commencez par ajouter des produits ci-dessus.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </main>

        <!-- Sidebar -->
        <aside>
            <div class="card">
                <div class="card-title">🕓 Historique Récent</div>
                <?php if($historique->num_rows > 0): ?>
                    <?php while($h = $historique->fetch_assoc()): ?>
                        <div class="history-item">
                            <div>
                                <div style="font-weight: 700; font-size: 13px;"><?= $h['numero'] ?></div>
                                <div style="font-size: 11px; color: #999;"><?= date('d M Y', strtotime($h['date_commande'])) ?></div>
                            </div>
                            <span class="status-badge status-<?= $h['statut'] ?>"><?= $h['statut'] ?></span>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <p style="font-size: 12px; color: #aaa; text-align: center;">Aucun historique disponible.</p>
                <?php endif; ?>
            </div>

            <div class="card" style="background: var(--accent); color: white;">
                <p style="font-size: 11px; text-transform: uppercase; opacity: 0.8;">Support Technique</p>
                <p style="font-weight: 700;">Besoin d'aide ?</p>
                <p style="font-size: 12px; margin-top: 10px;">Contactez l'administrateur système pour toute assistance technique.</p>
            </div>
        </aside>
    </div>
</div>

</body>
</html>
