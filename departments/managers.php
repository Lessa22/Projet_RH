<?php
$page_title = "Historique des managers";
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

// Historique complet des managers
$sql = "SELECT 
    e.emp_no,
    CONCAT(e.first_name, ' ', e.last_name) as manager_name,
    e.gender,
    e.hire_date,
    dm.from_date,
    dm.to_date,
    DATEDIFF(
        CASE WHEN dm.to_date = '9999-01-01' THEN CURDATE() ELSE dm.to_date END,
        dm.from_date
    ) as days_managed,
    t.title,
    s.salary
FROM dept_manager dm
JOIN employees e ON dm.emp_no = e.emp_no
LEFT JOIN titles t ON e.emp_no = t.emp_no AND t.to_date = '9999-01-01'
LEFT JOIN salaries s ON e.emp_no = s.emp_no AND s.to_date = '9999-01-01'
WHERE dm.dept_no = :dept_no
ORDER BY dm.from_date DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute([':dept_no' => $dept_no]);
$managers = $stmt->fetchAll();
?>

<div class="row mb-4">
    <div class="col-md-6">
        <h1>📜 Historique des Managers</h1>
        <h4 class="text-muted"><?= htmlspecialchars($department['dept_name']) ?></h4>
    </div>
    <div class="col-md-6 text-end">
        <a href="details.php?id=<?= $dept_no ?>" class="btn btn-secondary">← Retour au département</a>
    </div>
</div>

<div class="alert alert-info animate-item">
    📊 <strong><?= count($managers) ?></strong> manager(s) ont dirigé ce département
</div>

<!-- Timeline des managers -->
<div class="row">
    <div class="col-md-12">
        <?php foreach ($managers as $index => $manager): 
            $is_current = ($manager['to_date'] == '9999-01-01');
            $years_managed = round($manager['days_managed'] / 365, 1);
        ?>
        <div class="card mb-4 animate-item <?= $is_current ? 'card-success' : '' ?>" 
             style="animation-delay: <?= $index * 0.1 ?>s;">
            <div class="card-body">
                <div class="row align-items-center">
                    <div class="col-md-1 text-center">
                        <div class="stat-icon <?= $is_current ? 'success' : 'primary' ?>" style="width: 60px; height: 60px;">
                            <span><?= $manager['gender'] == 'M' ? '👨' : '👩' ?></span>
                        </div>
                    </div>
                    <div class="col-md-5">
                        <h4 class="mb-1">
                            <a href="../employees/details.php?id=<?= $manager['emp_no'] ?>">
                                <?= htmlspecialchars($manager['manager_name']) ?>
                            </a>
                            <?php if ($is_current): ?>
                            <span class="badge badge-success ms-2">✓ Actuel</span>
                            <?php endif; ?>
                        </h4>
                        <p class="text-muted mb-1">N° <?= $manager['emp_no'] ?> • <?= htmlspecialchars($manager['title'] ?? 'Manager') ?></p>
                        <p class="text-muted mb-0">
                            <small>
                                Employé depuis le <?= date('d/m/Y', strtotime($manager['hire_date'])) ?>
                            </small>
                        </p>
                    </div>
                    <div class="col-md-3">
                        <div class="mb-2">
                            <strong>Période de gestion:</strong>
                        </div>
                        <p class="mb-1">
                            📅 Du <?= date('d/m/Y', strtotime($manager['from_date'])) ?>
                        </p>
                        <p class="mb-1">
                            📅 Au <?= $is_current ? "Aujourd'hui" : date('d/m/Y', strtotime($manager['to_date'])) ?>
                        </p>
                        <p class="text-primary mb-0">
                            <strong>⏱️ <?= $years_managed ?> année(s)</strong>
                        </p>
                    </div>
                    <div class="col-md-3 text-end">
                        <?php if ($manager['salary']): ?>
                        <div class="mb-2">
                            <small class="text-muted">Salaire actuel</small>
                        </div>
                        <h3 class="text-success mb-0">
                            <?= number_format($manager['salary'], 0, ',', ' ') ?> $
                        </h3>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</div>

<?php if (empty($managers)): ?>
<div class="alert alert-warning">
    Aucun manager enregistré pour ce département
</div>
<?php endif; ?>

<?php require_once '../includes/footer.php'; ?>