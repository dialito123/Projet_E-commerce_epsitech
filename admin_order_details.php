<?php
require 'config.php';

// --- SÉCURITÉ ADMIN ---
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'admin') {
    header("Location: login.php");
    exit();
}

// 1. Vérifier si un ID de commande est passé
if (!isset($_GET['id'])) {
    header("Location: admin_dashboard.php");
    exit();
}
$commande_id = intval($_GET['id']);

try {
    // 2. Récupérer les infos principales de la commande ET du client
    $stmt_commande = $pdo->prepare(
        "SELECT c.*, u.nom AS client_nom, u.email AS client_email 
         FROM commandes c 
         JOIN utilisateurs u ON c.utilisateur_id = u.id 
         WHERE c.id = ?"
    );
    $stmt_commande->execute([$commande_id]);
    $commande = $stmt_commande->fetch();

    if (!$commande) {
        die("Commande non trouvée.");
    }

    // 3. Récupérer les produits (détails) de cette commande
    $stmt_details = $pdo->prepare(
        "SELECT d.*, p.nom AS produit_nom, p.image_url 
         FROM details_commande d 
         JOIN produits p ON d.produit_id = p.id 
         WHERE d.commande_id = ?"
    );
    $stmt_details->execute([$commande_id]);
    $details_commande = $stmt_details->fetchAll();

} catch (PDOException $e) {
    die("Erreur : " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Détails Commande #<?php echo $commande_id; ?> - EpsiTech</title>

     <style>
        /* ... (tous tes styles CSS sont ici) ... */
        .dashboard-container { max-width: 900px; margin: 2rem auto; padding: 2rem; background: #fff; border-radius: 8px; box-shadow: 0 4px 10px rgba(0,0,0,0.1); }
        .dashboard-header { display: flex; justify-content: space-between; align-items: center; border-bottom: 2px solid #f4f4f4; padding-bottom: 1rem; margin-bottom: 2rem; }
        .dashboard-header h2 { margin: 0; }
        .dashboard-header a { color: #dc3545; text-decoration: none; font-weight: bold; }
        .form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem; }
        .form-group { margin-bottom: 1rem; }
        .form-group label { display: block; margin-bottom: 0.5rem; font-weight: bold; }
        .form-group input, .form-group select, .form-group textarea { width: 100%; padding: 0.75rem; border: 1px solid #ddd; border-radius: 5px; box-sizing: border-box; }
        .form-group textarea { min-height: 120px; resize: vertical; }
        .btn-submit { padding: 0.75rem 1.5rem; background: #007bff; color: white; border: none; border-radius: 5px; font-size: 1rem; font-weight: bold; cursor: pointer; grid-column: span 2; }
        .message-succes { background: #d4edda; color: #155724; padding: 1rem; border: 1px solid #c3e6cb; border-radius: 5px; margin-bottom: 1rem; text-align: center; }
        .message-erreur { background: #f8d7da; color: #721c24; padding: 1rem; border: 1px solid #f5c6cb; border-radius: 5px; margin-bottom: 1rem; text-align: center; }
        hr { border: 0; border-top: 2px solid #f4f4f4; margin: 2rem 0; }
        .admin-table { width: 100%; border-collapse: collapse; margin-top: 1rem; } /* Renommé pour être générique */
        .admin-table th, .admin-table td { border: 1px solid #ddd; padding: 0.75rem; text-align: left; vertical-align: middle; }
        .admin-table th { background-color: #f9f9f9; }
        .admin-table img { width: 50px; height: 50px; object-fit: cover; border-radius: 5px; }
        .admin-table .actions a { text-decoration: none; padding: 5px 10px; border-radius: 5px; margin-right: 5px; display: inline-block; /* Pour l'espacement */ }
        .actions .modifier { background-color: #ffc107; color: #333; }
        .actions .supprimer { background-color: #dc3545; color: white; }
        .add-button-container { text-align: right; margin-bottom: 1rem; } /* Pour le bouton Ajouter */
        .add-button { background-color: #007bff; color: white; padding: 10px 15px; border-radius: 5px; text-decoration: none; font-weight: bold; }
    </style>
</head>
<body>
    
    <main>
        <div class="dashboard-container">
            <div class="dashboard-header">
                <h2>Détails de la Commande #<?php echo $commande['id']; ?></h2>
                <a href="admin_dashboard.php">Retour au tableau de bord</a>
            </div>

            <div class="commande-info">
                <div>
                    <h3>Informations Client</h3>
                    <p><strong>Nom :</strong> <?php echo htmlspecialchars($commande['client_nom']); ?></p>
                    <p><strong>Email :</strong> <?php echo htmlspecialchars($commande['client_email']); ?></p>
                </div>
                <div>
                    <h3>Informations Commande</h3>
                    <p><strong>Date :</strong> <?php echo date('d/m/Y H:i', strtotime($commande['date_commande'])); ?></p>
                    <p><strong>Statut :</strong> <?php echo htmlspecialchars($commande['statut']); ?></p>
                    <p><strong>Total :</strong> <strong style="color: #0056b3;"><?php echo number_format($commande['total'], 2, ',', ' '); ?> €</strong></p>
                </div>
            </div>

            <h3>Produits commandés</h3>
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Image</th>
                        <th>Produit</th>
                        <th>Prix Unitaire</th>
                        <th>Quantité</th>
                        <th>Sous-total</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($details_commande as $detail): ?>
                        <tr>
                            <td>
                                <img src="<?php echo htmlspecialchars($detail['image_url'] ?? 'images/default.png'); ?>" alt="">
                            </td>
                            <td><?php echo htmlspecialchars($detail['produit_nom']); ?></td>
                            <td><?php echo number_format($detail['prix_unitaire'], 2, ',', ' '); ?> €</td>
                            <td><?php echo $detail['quantite']; ?></td>
                            <td><?php echo number_format($detail['prix_unitaire'] * $detail['quantite'], 2, ',', ' '); ?> €</td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

        </div>
    </main>

</body>
</html>