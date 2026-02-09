<?php
$page_title = "Statistiques RH";
require_once '../config/database.php';
require_once '../includes/header.php';

// 1. Nombre total d'employés
$sql = "SELECT COUNT(*) as total FROM employees";
$total_employees = $pdo->query($sql)->fetch()['total'];

// 2. Nombre d'employés par département
$sql = "SELECT 
    d.dept_name,
    COUNT(de.emp_no) as total_employees
FROM departments d
LEFT JOIN dept_emp de ON d.dept_no = de.dept_no AND de.to_date = '9999-01-01'
GROUP BY d.dept_no, d.dept_name
ORDER BY total_employees DESC";
$employees_by_dept = $pdo->query($sql)->fetchAll();

// 3. Salaire moyen par département
$sql = "SELECT 
    d.dept_name,
    AVG(s.salary) as avg_salary,
    COUNT(de.emp_no) as emp_count
FROM departments d
LEFT JOIN dept_emp de ON d.dept_no = de.dept_no AND de.to_date = '9999-01-01'
LEFT JOIN salaries s ON de.emp_no = s.emp_no AND s.to_date = '9999-01-01'
GROUP BY d.dept_no, d.dept_name
HAVING emp_count > 0
ORDER BY avg_salary DESC";
$salary_by_dept = $pdo->query($sql)->fetchAll();

// 4. Employé le mieux payé
$sql = "SELECT 
    e.emp_no,
    CONCAT(e.first_name, ' ', e.last_name) as name,
    s.salary,
    d.dept_name,
    t.title
FROM employees e
JOIN salaries s ON e.emp_no = s.emp_no AND s.to_date = '9999-01-01'
LEFT JOIN dept_emp de ON e.emp_no = de.emp_no AND de.to_date = '9999-01-01'
LEFT JOIN departments d ON de.dept_no = d.dept_no
LEFT JOIN titles t ON e.emp_no = t.emp_no AND t.to_date = '9999-01-01'
ORDER BY s.salary DESC
LIMIT 10";
$top_earners = $pdo->query($sql)->fetchAll();

// 5. Répartition hommes/femmes
$sql = "SELECT 
    gender,
    COUNT(*) as count
FROM employees
GROUP BY gender";
$gender_stats = $pdo->query($sql)->fetchAll();

$male_count = 0;
$female_count = 0;
foreach ($gender_stats as $stat) {
    if ($stat['gender'] == 'M') $male_count = $stat['count'];
    if ($stat['gender'] == 'F') $female_count = $stat['count'];
}
$male_percent = ($male_count / $total_employees) * 100;
$female_percent = ($female_count / $total_employees) * 100;

// Statistiques supplémentaires
$sql = "SELECT 
    AVG(s.salary) as global_avg_salary,
    MAX(s.salary) as max_salary,
    MIN(s.salary) as min_salary
FROM salaries s
WHERE s.to_date = '9999-01-01'";
$salary_stats = $pdo->query($sql)->fetch();

// Départements
$total_depts = $pdo->query("SELECT COUNT(*) as total FROM departments")->fetch()['total'];

// Top titres
$sql = "SELECT 
    title,
    COUNT(*) as count
FROM titles
WHERE to_date = '9999-01-01'
GROUP BY title
ORDER BY count DESC
LIMIT 5";
$top_titles = $pdo->query($sql)->fetchAll();
?>

<div class="row mb-4">
    <div class="col-md-12">
        <h1 class="mb-3">📊 Tableau de Bord Statistiques RH</h1>
        <p class="text-muted">Vue d'ensemble de l'entreprise</p>
    </div>
</div>

<!-- Statistiques principales -->
<div class="row mb-4">
    <div class="col-md-3">
        <div class="stat-card animate-item">
            <div class="stat-icon primary">
                <span>👥</span>
            </div>
            <div class="stat-number"><?= number_format($total_employees) ?></div>
            <div class="stat-label">Total Employés</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stat-card animate-item">
            <div class="stat-icon success">
                <span>🏢</span>
            </div>
            <div class="stat-number"><?= $total_depts ?></div>
            <div class="stat-label">Départements</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stat-card animate-item">
            <div class="stat-icon warning">
                <span>💰</span>
            </div>
            <div class="stat-number"><?= number_format($salary_stats['global_avg_salary'], 0) ?>$</div>
            <div class="stat-label">Salaire Moyen</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stat-card animate-item">
            <div class="stat-icon danger">
                <span>🏆</span>
            </div>
            <div class="stat-number"><?= number_format($salary_stats['max_salary'], 0) ?>$</div>
            <div class="stat-label">Salaire Maximum</div>
        </div>
    </div>
</div>

<!-- Répartition Hommes/Femmes -->
<div class="row mb-4">
    <div class="col-md-6">
        <div class="card card-primary animate-item">
            <div class="card-header">
                <h5 class="mb-0">👥 Répartition par Genre</h5>
            </div>
            <div class="card-body">
                <div class="row text-center mb-4">
                    <div class="col-6">
                        <div class="stat-icon info mb-3">
                            <span style="font-size: 3rem;">👨</span>
                        </div>
                        <h2 class="text-primary"><?= number_format($male_count) ?></h2>
                        <p class="text-muted mb-0">Hommes (<?= number_format($male_percent, 1) ?>%)</p>
                    </div>
                    <div class="col-6">
                        <div class="stat-icon warning mb-3">
                            <span style="font-size: 3rem;">👩</span>
                        </div>
                        <h2 class="text-primary"><?= number_format($female_count) ?></h2>
                        <p class="text-muted mb-0">Femmes (<?= number_format($female_percent, 1) ?>%)</p>
                    </div>
                </div>
                
                <div class="mb-3">
                    <div class="d-flex justify-content-between mb-2">
                        <span>👨 Hommes</span>
                        <strong><?= number_format($male_percent, 1) ?>%</strong>
                    </div>
                    <div class="progress" style="height: 25px;">
                        <div class="progress-bar bg-info" role="progressbar" 
                             style="width: <?= $male_percent ?>%">
                        </div>
                    </div>
                </div>
                
                <div>
                    <div class="d-flex justify-content-between mb-2">
                        <span>👩 Femmes</span>
                        <strong><?= number_format($female_percent, 1) ?>%</strong>
                    </div>
                    <div class="progress" style="height: 25px;">
                        <div class="progress-bar bg-warning" role="progressbar" 
                             style="width: <?= $female_percent ?>%">
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-6">
        <div class="card card-success animate-item">
            <div class="card-header">
                <h5 class="mb-0">💼 Top 5 Postes</h5>
            </div>
            <div class="card-body">
                <?php foreach ($top_titles as $index => $title): ?>
                <div class="mb-3">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span>
                            <strong>#<?= $index + 1 ?></strong> 
                            <?= htmlspecialchars($title['title']) ?>
                        </span>
                        <span class="badge badge-primary"><?= number_format($title['count']) ?></span>
                    </div>
                    <div class="progress">
                        <div class="progress-bar" role="progressbar" 
                             style="width: <?= ($title['count'] / $total_employees) * 100 ?>%">
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>

<!-- Employés par département -->
<div class="row mb-4">
    <div class="col-md-12">
        <div class="card card-info animate-item">
            <div class="card-header">
                <h5 class="mb-0">🏬 Nombre d'Employés par Département</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Rang</th>
                                <th>Département</th>
                                <th>Nombre d'Employés</th>
                                <th>Pourcentage</th>
                                <th>Répartition</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($employees_by_dept as $index => $dept): ?>
                            <tr>
                                <td><strong>#<?= $index + 1 ?></strong></td>
                                <td>
                                    <strong><?= htmlspecialchars($dept['dept_name']) ?></strong>
                                </td>
                                <td>
                                    <span class="badge badge-primary" style="font-size: 1rem;">
                                        <?= number_format($dept['total_employees']) ?>
                                    </span>
                                </td>
                                <td>
                                    <strong><?= number_format(($dept['total_employees'] / $total_employees) * 100, 1) ?>%</strong>
                                </td>
                                <td style="width: 40%;">
                                    <div class="progress">
                                        <div class="progress-bar" role="progressbar" 
                                             style="width: <?= ($dept['total_employees'] / $total_employees) * 100 ?>%">
                                        </div>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Salaire moyen par département -->
<div class="row mb-4">
    <div class="col-md-12">
        <div class="card card-warning animate-item">
            <div class="card-header">
                <h5 class="mb-0">💰 Salaire Moyen par Département</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Rang</th>
                                <th>Département</th>
                                <th>Employés</th>
                                <th>Salaire Moyen</th>
                                <th>Comparaison</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($salary_by_dept as $index => $dept): ?>
                            <tr>
                                <td><strong>#<?= $index + 1 ?></strong></td>
                                <td>
                                    <strong><?= htmlspecialchars($dept['dept_name']) ?></strong>
                                </td>
                                <td><?= number_format($dept['emp_count']) ?></td>
                                <td>
                                    <strong class="h5 text-success">
                                        <?= number_format($dept['avg_salary'], 0, ',', ' ') ?> $
                                    </strong>
                                </td>
                                <td style="width: 30%;">
                                    <?php 
                                    $diff = $dept['avg_salary'] - $salary_stats['global_avg_salary'];
                                    $diff_percent = ($diff / $salary_stats['global_avg_salary']) * 100;
                                    ?>
                                    <?php if ($diff > 0): ?>
                                    <span class="badge badge-success">
                                        ↗️ +<?= number_format($diff, 0, ',', ' ') ?>$ 
                                        (+<?= number_format($diff_percent, 1) ?>%)
                                    </span>
                                    <?php else: ?>
                                    <span class="badge badge-danger">
                                        ↘️ <?= number_format($diff, 0, ',', ' ') ?>$ 
                                        (<?= number_format($diff_percent, 1) ?>%)
                                    </span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Top 10 Employés les mieux payés -->
<div class="row mb-4">
    <div class="col-md-12">
        <div class="card card-danger animate-item">
            <div class="card-header">
                <h5 class="mb-0">🏆 Top 10 des Employés les Mieux Payés</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Rang</th>
                                <th>N° Employé</th>
                                <th>Nom</th>
                                <th>Département</th>
                                <th>Poste</th>
                                <th>Salaire</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($top_earners as $index => $emp): ?>
                            <tr>
                                <td>
                                    <?php if ($index == 0): ?>
                                    <span style="font-size: 1.5rem;">🥇</span>
                                    <?php elseif ($index == 1): ?>
                                    <span style="font-size: 1.5rem;">🥈</span>
                                    <?php elseif ($index == 2): ?>
                                    <span style="font-size: 1.5rem;">🥉</span>
                                    <?php else: ?>
                                    <strong>#<?= $index + 1 ?></strong>
                                    <?php endif; ?>
                                </td>
                                <td><?= $emp['emp_no'] ?></td>
                                <td>
                                    <a href="../employees/details.php?id=<?= $emp['emp_no'] ?>">
                                        <strong><?= htmlspecialchars($emp['name']) ?></strong>
                                    </a>
                                </td>
                                <td><?= htmlspecialchars($emp['dept_name'] ?? 'N/A') ?></td>
                                <td><?= htmlspecialchars($emp['title'] ?? 'N/A') ?></td>
                                <td>
                                    <strong class="h5 text-success">
                                        <?= number_format($emp['salary'], 0, ',', ' ') ?> $
                                    </strong>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>