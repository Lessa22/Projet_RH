<?php
$page_title = "Détails du département";
require_once '../config/database.php';
require_once '../includes/header.php';

$dept_no = isset($_GET['id']) ? $_GET['id'] : '';

if (!$dept_no) {
    header('Location: index.php');
    exit;
}

// Info département
$sql = "SELECT * FROM departments WHERE dept_no = :dept_no";
$stmt = $pdo->prepare($sql);
$stmt->execute([':dept_no' => $dept_no]);
$department = $stmt->fetch();

if (!$department) {
    echo '<div class="alert alert-danger">Département introuvable</div>';
    require_once '../includes/footer.php';
    exit;
}

// Manager actuel
$sql = "SELECT 
    e.emp_no,
    CONCAT(e.first_name, ' ', e.last_name) as manager_name,
    e.gender,
    dm.from_date,
    t.title,
    s.salary
FROM dept_manager dm
JOIN employees e ON dm.emp_no = e.emp_no
LEFT JOIN titles t ON e.emp_no = t.emp_no AND t.to_date = '9999-01-01'
LEFT JOIN salaries s ON e.emp_no = s.emp_no AND s.to_date = '9999-01-01'
WHERE dm.dept_no = :dept_no AND dm.to_date = '9999-01-01'";
$stmt = $pdo->prepare($sql);
$stmt->execute([':dept_no' => $dept_no]);
$current_manager = $stmt->fetch();

// Historique des managers
$sql = "SELECT 
    e.emp_no,
    CONCAT(e.first_name, ' ', e.last_name) as manager_name,
    dm.from_date,
    dm.to_date
FROM dept_manager dm
JOIN employees e ON dm.emp_no = e.emp_no
WHERE dm.dept_no = :dept_no
ORDER BY dm.from_date DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute([':dept_no' => $dept_no]);
$manager_history = $stmt->fetchAll();

// Employés du département (pagination)
$limit = 15;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $limit;

// Compter total
$sql = "SELECT COUNT(*) as total 
        FROM dept_emp 
        WHERE dept_no = :dept_no AND to_date = '9999-01-01'";
$stmt = $pdo->prepare($sql);
$stmt->execute([':dept_no' => $dept_no]);
$total = $stmt->fetch()['total'];
$total_pages = ceil($total / $limit);

// Récupérer les employés
$sql = "SELECT 
    e.emp_no,
    e.first_name,
    e.last_name,
    e.gender,
    e.hire_date,
    t.title,
    s.salary,
    de.from_date
FROM dept_emp de
JOIN employees e ON de.emp_no = e.emp_no
LEFT JOIN titles t ON e.emp_no = t.emp_no AND t.to_date = '9999-01-01'
LEFT JOIN salaries s ON e.emp_no = s.emp_no AND s.to_date = '9999-01-01'
WHERE de.dept_no = :dept_no AND de.to_date = '9999-01-01'
ORDER BY e.emp_no DESC
LIMIT :limit OFFSET :offset";
$stmt = $pdo->prepare($sql);
$stmt->bindValue(':dept_no', $dept_no);
$stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$employees = $stmt->fetchAll();

// Statistiques du département
$sql = "SELECT 
    COUNT(*) as total_emp,
    AVG(s.salary) as avg_salary,
    MAX(s.salary) as max_salary,
    MIN(s.salary) as min_salary,
    SUM(CASE WHEN e.gender = 'M' THEN 1 ELSE 0 END) as male_count,
    SUM(CASE WHEN e.gender = 'F' THEN 1 ELSE 0 END) as female_count
FROM dept_emp de
JOIN employees e ON de.emp_no = e.emp_no
LEFT JOIN salaries s ON e.emp_no = s.emp_no AND s.to_date = '9999-01-01'
WHERE de.dept_no = :dept_no AND de.to_date = '9999-01-01'";
$stmt = $pdo->prepare($sql);
$stmt->execute([':dept_no' => $dept_no]);
$stats = $stmt->fetch();
?>

<div class="row mb-4">
    <div class="col-md-6">
        <h1>🏬 <?= htmlspecialchars($department['dept_name']) ?></h1>
        <p class="text-muted">Code: <?= $dept_no ?></p>
    </div>
    <div class="col-md-6 text-end">
        <a href="index.php" class="btn btn-secondary">← Retour aux départements</a>
        <a href="managers.php?id=<?= $dept_no ?>" class="btn btn-info">📜 Historique Managers</a>
    </div>
</div>

<!-- Manager actuel -->
<div class="card card-success mb-4 animate-item">
    <div class="card-header">
        <h5 class="mb-0">👔 Manager Actuel</h5>
    </div>
    <div class="card-body">
        <?php if ($current_manager): ?>
        <div class="row align-items-center">
            <div class="col-md-6">
                <h4><?= htmlspecialchars($current_manager['manager_name']) ?></h4>
                <p class="mb-1">
                    <strong>N° Employé:</strong> 
                    <a href="../employees/details.php?id=<?= $current_manager['emp_no'] ?>">
                        <?= $current_manager['emp_no'] ?>
                    </a>
                </p>
                <p class="mb-1"><strong>Genre:</strong> <?= $current_manager['gender'] == 'M' ? '👨 Homme' : '👩 Femme' ?></p>
                <p class="mb-1"><strong>Poste:</strong> <?= htmlspecialchars($current_manager['title'] ?? 'N/A') ?></p>
            </div>
            <div class="col-md-6 text-end">
                <div class="stat-icon success mb-2">
                    <span>💰</span>
                </div>
                <?php if ($current_manager['salary']): ?>
                <h3 class="text-success"><?= number_format($current_manager['salary'], 0, ',', ' ') ?> $</h3>
                <?php endif; ?>
                <p class="text-muted">En poste depuis le <?= date('d/m/Y', strtotime($current_manager['from_date'])) ?></p>
            </div>
        </div>
        <?php else: ?>
        <p class="text-muted mb-0">Aucun manager assigné actuellement</p>
        <?php endif; ?>
    </div>
</div>

<!-- Statistiques -->
<div class="row mb-4">
    <div class="col-md-3">
        <div class="stat-card animate-item">
            <div class="stat-icon primary">
                <span>👥</span>
            </div>
            <div class="stat-number"><?= number_format($stats['total_emp']) ?></div>
            <div class="stat-label">Total Employés</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stat-card animate-item">
            <div class="stat-icon success">
                <span>💰</span>
            </div>
            <div class="stat-number"><?= number_format($stats['avg_salary'], 0) ?>$</div>
            <div class="stat-label">Salaire Moyen</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stat-card animate-item">
            <div class="stat-icon info">
                <span>👨</span>
            </div>
            <div class="stat-number"><?= $stats['male_count'] ?></div>
            <div class="stat-label">Hommes</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stat-card animate-item">
            <div class="stat-icon warning">
                <span>👩</span>
            </div>
            <div class="stat-number"><?= $stats['female_count'] ?></div>
            <div class="stat-label">Femmes</div>
        </div>
    </div>
</div>

<!-- Liste des employés -->
<div class="card animate-item">
    <div class="card-header">
        <h5 class="mb-0">👥 Employés du département (<?= number_format($total) ?>)</h5>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>N° Employé</th>
                        <th>Nom Complet</th>
                        <th>Genre</th>
                        <th>Poste</th>
                        <th>Salaire</th>
                        <th>Depuis</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($employees as $emp): ?>
                    <tr>
                        <td><strong><?= $emp['emp_no'] ?></strong></td>
                        <td><?= htmlspecialchars($emp['first_name'] . ' ' . $emp['last_name']) ?></td>
                        <td><?= $emp['gender'] == 'M' ? '👨' : '👩' ?></td>
                        <td><?= htmlspecialchars($emp['title'] ?? 'N/A') ?></td>
                        <td>
                            <?php if ($emp['salary']): ?>
                            <strong class="text-success"><?= number_format($emp['salary'], 0, ',', ' ') ?> $</strong>
                            <?php else: ?>
                            <em>N/A</em>
                            <?php endif; ?>
                        </td>
                        <td><?= date('d/m/Y', strtotime($emp['from_date'])) ?></td>
                        <td>
                            <a href="../employees/details.php?id=<?= $emp['emp_no'] ?>" 
                               class="btn btn-sm btn-info">👁️</a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <?php if ($total_pages > 1): ?>
        <nav class="mt-4">
            <ul class="pagination justify-content-center">
                <?php if ($page > 1): ?>
                <li class="page-item">
                    <a class="page-link" href="?id=<?= $dept_no ?>&page=<?= $page - 1 ?>">Précédent</a>
                </li>
                <?php endif; ?>
                
                <?php for ($i = max(1, $page - 2); $i <= min($total_pages, $page + 2); $i++): ?>
                <li class="page-item <?= $i == $page ? 'active' : '' ?>">
                    <a class="page-link" href="?id=<?= $dept_no ?>&page=<?= $i ?>"><?= $i ?></a>
                </li>
                <?php endfor; ?>
                
                <?php if ($page < $total_pages): ?>
                <li class="page-item">
                    <a class="page-link" href="?id=<?= $dept_no ?>&page=<?= $page + 1 ?>">Suivant</a>
                </li>
                <?php endif; ?>
            </ul>
        </nav>
        <?php endif; ?>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>