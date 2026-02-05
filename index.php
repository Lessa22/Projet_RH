<?php
$page_title = "Accueil";
require_once 'config/database.php';
require_once 'includes/header.php';

// Récupérer quelques statistiques rapides
try {
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM employees");
    $total_employees = $stmt->fetch()['total'];
} catch (PDOException $e) {
    $total_employees = 0;
}
?>

<div class="row">
    <div class="col-md-12">
        <h1 class="mb-4">🏢 Bienvenue dans l'Application RH</h1>
        <p class="lead">Système de gestion des ressources humaines</p>
        
        <div class="alert alert-info">
            <strong>📈 Employés dans la base :</strong> <?= number_format($total_employees) ?>
        </div>
        
        <div class="row mt-4">
            <div class="col-md-4 mb-3">
                <div class="card text-center shadow-sm">
                    <div class="card-body">
                        <h2>👥</h2>
                        <h5 class="card-title">Employés</h5>
                        <p class="card-text">Gérer les employés de l'entreprise</p>
                        <a href="employees/index.php" class="btn btn-primary">Accéder</a>
                    </div>
                </div>
            </div>
            
            <div class="col-md-4 mb-3">
                <div class="card text-center shadow-sm">
                    <div class="card-body">
                        <h2>🏬</h2>
                        <h5 class="card-title">Départements</h5>
                        <p class="card-text">Consulter les départements</p>
                        <a href="departments/index.php" class="btn btn-primary">Accéder</a>
                    </div>
                </div>
            </div>
            
            <div class="col-md-4 mb-3">
                <div class="card text-center shadow-sm">
                    <div class="card-body">
                        <h2>📊</h2>
                        <h5 class="card-title">Statistiques</h5>
                        <p class="card-text">Voir les statistiques RH</p>
                        <a href="statistics/index.php" class="btn btn-primary">Accéder</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>