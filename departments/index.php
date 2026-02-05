<?php
$page_title = "Départements";
require_once '../config/database.php';
require_once '../includes/header.php';

// Récupérer tous les départements avec statistiques
$sql = "SELECT 
    d.dept_no,
    d.dept_name,
    COUNT(DISTINCT de.emp_no) as total_employees,
    AVG(s.salary) as avg_salary,
    MAX(s.salary) as max_salary,
    MIN(s.salary) as min_salary
FROM departments d
LEFT JOIN dept_emp de ON d.dept_no = de.dept_no AND de.to_date = '9999-01-01'
LEFT JOIN salaries s ON de.emp_no = s.emp_no AND s.to_date = '9999-01-01'
GROUP BY d.dept_no, d.dept_name
ORDER BY d.dept_name";

$stmt = $pdo->query($sql);
$departments = $stmt->fetchAll();

// Statistiques globales
$total_depts = count($departments);
$total_employees = array_sum(array_column($departments, 'total_employees'));
?>

<div class="row mb-4">
    <div class="col-md-12">
        <h1 class="mb-4">🏬 Gestion des Départements</h1>
    </div>
</div>

<!-- Statistiques globales -->
<div class="row mb-4">
    <div class="col-md-6">
        <div class="stat-card animate-item">
            <div class="stat-icon primary">
                <span>🏢</span>
            </div>
            <div class="stat-number"><?= $total_depts ?></div>
            <div class="stat-label">Départements Actifs</div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="stat-card animate-item">
            <div class="stat-icon success">
                <span>👥</span>
            </div>
            <div class="stat-number"><?= number_format($total_employees) ?></div>
            <div class="stat-label">Employés Assignés</div>
        </div>
    </div>
</div>

<!-- Liste des départements -->
<div class="row">
    <?php foreach ($departments as $index => $dept): ?>
    <div class="col-md-6 col-lg-4 mb-4 animate-item" style="animation-delay: <?= ($index * 0.1) ?>s;">
        <div class="card card-primary h-100">
            <div class="card-header">
                <h5 class="mb-0">
                    <i class="bi bi-building"></i> 
                    <?= htmlspecialchars($dept['dept_name']) ?>
                </h5>
            </div>
            <div class="card-body">
                <div class="mb-3">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="text-muted">👥 Employés</span>
                        <strong class="h4 mb-0 text-primary"><?= $dept['total_employees'] ?></strong>
                    </div>
                    <div class="progress">
                        <div class="progress-bar" role="progressbar" 
                             style="width: <?= ($dept['total_employees'] / max($total_employees, 1)) * 100 ?>%">
                        </div>
                    </div>
                </div>

                <?php if ($dept['avg_salary']): ?>
                <div class="mb-3">
                    <div class="text-muted mb-1">💰 Salaire moyen</div>
                    <h5 class="text-success mb-0">
                        <?= number_format($dept['avg_salary'], 0, ',', ' ') ?> $
                    </h5>
                </div>

                <div class="row">
                    <div class="col-6">
                        <small class="text-muted">Min</small>
                        <div class="fw-bold"><?= number_format($dept['min_salary'], 0, ',', ' ') ?>$</div>
                    </div>
                    <div class="col-6">
                        <small class="text-muted">Max</small>
                        <div class="fw-bold"><?= number_format($dept['max_salary'], 0, ',', ' ') ?>$</div>
                    </div>
                </div>
                <?php endif; ?>

                <div class="mt-4">
                    <a href="details.php?id=<?= $dept['dept_no'] ?>" class="btn btn-primary w-100">
                        👁️ Voir les détails
                    </a>
                </div>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<?php require_once '../includes/footer.php'; ?>