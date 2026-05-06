<?php
include "config.php";
$msg = "";
$msg_type = "success";

/* ============================================
   LOGIQUE : TRAITEMENT DE LA SORTIE DE STOCK
   ============================================ */
if(isset($_GET['traiter'])){
    $bon_id = (int)$_GET['traiter'];
    $lignes = $conn->query("SELECT * FROM bon_lignes WHERE bon_id=$bon_id");
    $erreurs = [];
    $ok = true;

    // Vérification de la disponibilité avant action
    while($l = $lignes->fetch_assoc()){
        $produit = $conn->real_escape_string($l['produit']);
        $qte = (float)$l['quantite'];
        $stock = $conn->query("SELECT * FROM stock WHERE produit='$produit' LIMIT 1")->fetch_assoc();
        
        if(!$stock){
            $erreurs[] = "Article non trouvé : <b>{$l['produit']}</b>";
            $ok = false;
        } elseif($stock['quantite_stock'] < $qte){
            $erreurs[] = "Stock insuffisant pour <b>{$l['produit']}</b> (Disponible: {$stock['quantite_stock']})";
            $ok = false;
        }
    }

    if($ok){
        // Déduction effective du stock
        $lignes->data_seek(0); // Reset le pointeur de résultat
        while($l = $lignes->fetch_assoc()){
            $produit = $conn->real_escape_string($l['produit']);
            $qte = (float)$l['quantite'];
            $stock = $conn->query("SELECT * FROM stock WHERE produit='$produit' LIMIT 1")->fetch_assoc();
            
            $conn->query("UPDATE stock SET quantite_stock = quantite_stock - $qte WHERE id={$stock['id']}");
            // Enregistrement du mouvement
            $conn->query("INSERT INTO mouvements_stock (stock_id, bon_id, type_mouvement, quantite, motif) 
                          VALUES ({$stock['id']}, $bon_id, 'sortie', $qte, 'Sortie Économat')");
        }
        $conn->query("UPDATE bons SET statut='traité' WHERE id=$bon_id");
        $msg = "Bon #$bon_id traité. Le stock a été mis à jour.";
        header("refresh:1;url=economat.php");
    } else {
        $msg = implode("<br>", $erreurs);
        $msg_type = "error";
    }
}

$tab = $_GET['tab'] ?? 'bons';

// Compteurs pour le dashboard
$nb_valides = $conn->query("SELECT COUNT(*) as n FROM bons WHERE statut='validé'")->fetch_assoc()['n'];
$nb_traites = $conn->query("SELECT COUNT(*) as n FROM bons WHERE statut='traité'")->fetch_assoc()['n'];
$nb_alertes = $conn->query("SELECT COUNT(*) as n FROM stock WHERE quantite_stock <= seuil_alerte")->fetch_assoc()['n'];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Économat Dashboard — Kenzi Club Agdal</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        :root {
            --primary: #4a5e23;      /* Vert Kenzi Dark */
            --accent: #8aad3b;       /* Vert Kenzi Light */
            --dark-bg: #0a0a0a;
            --card-bg: #161616;
            --sidebar-bg: #000000;
            --text-main: #e0e0e0;
            --text-dim: #888888;
            --danger: #ff4d4d;
            --sidebar-w: 260px;
        }

        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { 
            font-family: 'Inter', sans-serif; 
            background: var(--dark-bg); 
            color: var(--text-main); 
            display: flex; 
            min-height: 100vh; 
        }

        /* SIDEBAR (Identique à Contrôle pour l'unité) */
        .sidebar {
            width: var(--sidebar-w);
            background: var(--sidebar-bg);
            border-right: 1px solid #222;
            position: fixed;
            height: 100vh;
            display: flex;
            flex-direction: column;
            padding: 25px;
            z-index: 100;
        }
        .sidebar-brand {
            background: white;
            padding: 15px;
            border-radius: 12px;
            margin-bottom: 40px;
            text-align: center;
        }
        .sidebar-brand img { width: 100%; max-width: 130px; }

        .nav-menu { flex: 1; list-style: none; }
        .nav-link {
            display: flex;
            align-items: center;
            padding: 14px 18px;
            color: var(--text-dim);
            text-decoration: none;
            border-radius: 12px;
            font-weight: 500;
            transition: 0.3s;
            margin-bottom: 5px;
        }
        .nav-link i { margin-right: 12px; font-size: 18px; }
        .nav-link:hover, .nav-link.active {
            background: rgba(138, 173, 59, 0.1);
            color: var(--accent);
        }
        .nav-link.active { border-left: 4px solid var(--primary); color: #fff; }

        /* MAIN CONTENT */
        .main-content { margin-left: var(--sidebar-w); flex: 1; padding: 40px; }
        
        .header-top {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 40px;
        }
        .header-top h1 { font-size: 24px; font-weight: 700; color: #fff; }

        /* STATS GRID */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
            margin-bottom: 30px;
        }
        .stat-card {
            background: var(--card-bg);
            padding: 25px;
            border-radius: 20px;
            display: flex;
            align-items: center;
            border: 1px solid #222;
        }
        .stat-icon {
            width: 50px; height: 50px;
            background: rgba(138, 173, 59, 0.1);
            color: var(--accent);
            display: flex; align-items: center; justify-content: center;
            border-radius: 12px; font-size: 20px; margin-right: 20px;
        }
        .stat-val { display: block; font-size: 26px; font-weight: 700; color: #fff; }
        .stat-label { font-size: 13px; color: var(--text-dim); }

        /* CARDS & TABLES */
        .card {
            background: var(--card-bg);
            border-radius: 20px;
            padding: 25px;
            border: 1px solid #222;
            margin-bottom: 30px;
        }
        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 1px solid #222;
        }

        table { width: 100%; border-collapse: collapse; }
        th { text-align: left; padding: 15px; color: var(--text-dim); font-size: 11px; text-transform: uppercase; letter-spacing: 1px; }
        td { padding: 18px 15px; border-bottom: 1px solid #1e1e1e; font-size: 14px; }

        /* BUTTONS */
        .btn {
            padding: 12px 24px;
            border-radius: 10px;
            border: none;
            font-weight: 600;
            cursor: pointer;
            font-size: 13px;
            transition: 0.3s;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        .btn-traiter { background: var(--primary); color: white; }
        .btn-traiter:hover { background: var(--accent); transform: translateY(-2px); }

        /* ALERT MESSAGES */
        .alert-msg {
            padding: 16px 20px;
            border-radius: 12px;
            margin-bottom: 30px;
            font-weight: 500;
            display: flex; align-items: center; gap: 12px;
        }
        .alert-success { background: rgba(138, 173, 59, 0.1); color: var(--accent); border-left: 5px solid var(--primary); }
        .alert-error { background: rgba(255, 77, 77, 0.1); color: var(--danger); border-left: 5px solid var(--danger); }

        .stock-tag { font-weight: 700; font-size: 12px; }
        .stock-ok { color: var(--accent); }
        .stock-warn { color: var(--danger); }
        
        .empty-state { text-align: center; padding: 60px; color: var(--text-dim); }
    </style>
</head>
<body>

<aside class="sidebar">
    <div class="sidebar-brand">
        <img src="logo.png" alt="Kenzi Club Logo">
    </div>
    <ul class="nav-menu">
        <li class="nav-item">
            <a href="?tab=bons" class="nav-link <?= $tab=='bons'?'active':'' ?>">
                <i class="fa-solid fa-truck-loading"></i>
                <span>Sorties à Traiter</span>
                <?php if($nb_valides > 0): ?><span style="margin-left:auto; background:var(--primary); padding:2px 8px; border-radius:10px; font-size:11px;"><?= $nb_valides ?></span><?php endif; ?>
            </a>
        </li>
        <li class="nav-item">
            <a href="?tab=historique" class="nav-link <?= $tab=='historique'?'active':'' ?>">
                <i class="fa-solid fa-box-archive"></i>
                <span>Historique Traité</span>
            </a>
        </li>
        <li class="nav-item" style="margin-top: auto;">
            <a href="controle.php" class="nav-link">
                <i class="fa-solid fa-arrow-left"></i>
                <span>Retour au Contrôle</span>
            </a>
        </li>
    </ul>
</aside>

<main class="main-content">
    <div class="header-top">
        <h1>Dashboard Économat</h1>
        <div style="text-align: right;">
            <p style="font-weight: 600; font-size: 14px;"><?= date('l, d F Y') ?></p>
            <span style="color: var(--text-dim); font-size: 11px;">Gestion des Sorties Stock</span>
        </div>
    </div>

    <!-- Stats Grid -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon"><i class="fa-solid fa-hourglass-half"></i></div>
            <div>
                <span class="stat-val"><?= $nb_valides ?></span>
                <span class="stat-label">Bons à déstocker</span>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon"><i class="fa-solid fa-check-double"></i></div>
            <div>
                <span class="stat-val"><?= $nb_traites ?></span>
                <span class="stat-label">Bons terminés</span>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon" style="color:var(--danger);"><i class="fa-solid fa-exclamation-circle"></i></div>
            <div>
                <span class="stat-val"><?= $nb_alertes ?></span>
                <span class="stat-label">Articles critiques</span>
            </div>
        </div>
    </div>

    <?php if($msg): ?>
        <div class="alert-msg alert-<?= $msg_type ?>">
            <i class="fa-solid <?= $msg_type == 'success' ? 'fa-check-circle' : 'fa-times-circle' ?>"></i>
            <div><?= $msg ?></div>
        </div>
    <?php endif; ?>

    <?php if($tab == 'bons'): ?>
        <?php 
        $bons = $conn->query("SELECT * FROM bons WHERE statut='validé' ORDER BY id DESC");
        if($bons->num_rows == 0): ?>
            <div class="card">
                <div class="empty-state">
                    <i class="fa-solid fa-check-circle" style="font-size: 40px; opacity: 0.1; margin-bottom: 20px; display: block;"></i>
                    <p>Aucun bon validé en attente de sortie.</p>
                </div>
            </div>
        <?php endif; ?>

        <?php while($bon = $bons->fetch_assoc()): 
            $bid = $bon['id'];
            $lignes = $conn->query("SELECT bl.*, s.quantite_stock FROM bon_lignes bl LEFT JOIN stock s ON s.produit = bl.produit WHERE bl.bon_id=$bid");
        ?>
        <div class="card">
            <div class="card-header">
                <div>
                    <span style="color: var(--accent); font-weight: 700;">🧾 <?= $bon['numero'] ?></span>
                    <span style="margin-left: 15px; font-size: 12px; color: var(--text-dim);">Service : <b><?= $bon['service'] ?></b></span>
                </div>
                <span style="font-size: 11px; color: var(--text-dim);">Validé le <?= $bon['date_commande'] ?></span>
            </div>
            <table>
                <thead>
                    <tr><th>Désignation</th><th style="text-align:center;">Demandé</th><th style="text-align:center;">En Stock</th><th>Statut</th></tr>
                </thead>
                <tbody>
                    <?php while($l = $lignes->fetch_assoc()): 
                        $is_ok = ($l['quantite_stock'] >= $l['quantite']);
                    ?>
                    <tr>
                        <td style="font-weight: 600;"><?= htmlspecialchars($l['produit']) ?></td>
                        <td style="text-align: center;"><?= $l['quantite'] ?></td>
                        <td style="text-align: center; font-weight: 700; color: <?= $is_ok ? 'var(--accent)' : 'var(--danger)' ?>;">
                            <?= $l['quantite_stock'] ?? '0' ?>
                        </td>
                        <td>
                            <span class="stock-tag <?= $is_ok ? 'stock-ok' : 'stock-warn' ?>">
                                <?= $is_ok ? '✓ Prêt' : '⚠ Manquant' ?>
                            </span>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
            <div style="margin-top: 20px; text-align: right; padding-top: 20px; border-top: 1px solid #222;">
                <a href="?traiter=<?= $bid ?>" class="btn btn-traiter" onclick="return confirm('Confirmer la sortie de stock ?')">
                    <i class="fa-solid fa-truck-loading"></i> Valider la Sortie
                </a>
            </div>
        </div>
        <?php endwhile; ?>

    <?php elseif($tab == 'historique'): ?>
        <div class="card">
            <div class="card-header"><h2>Historique des Sorties</h2></div>
            <table>
                <thead>
                    <tr><th>Référence</th><th>Service</th><th>Date Sortie</th><th>Statut</th></tr>
                </thead>
                <tbody>
                    <?php 
                    $hist = $conn->query("SELECT * FROM bons WHERE statut='traité' ORDER BY id DESC LIMIT 50");
                    while($h = $hist->fetch_assoc()): ?>
                    <tr>
                        <td style="font-weight: 700; color: #fff;"><?= $h['numero'] ?></td>
                        <td><?= $h['service'] ?></td>
                        <td><?= $h['date_commande'] ?></td>
                        <td><span style="color:var(--accent); font-size:11px; font-weight:800;">DÉSTOCKÉ</span></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</main>

</body>
</html>