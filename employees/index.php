<?php
$page_title = "Liste des employés";
require_once '../config/database.php';
require_once '../includes/header.php';

// Pagination
$limit = 20;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $limit;

// Recherche - CORRECTION ICI
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$where = '';
$params = [];

if (!empty($search)) {
    $where = "WHERE e.first_name LIKE :search 
              OR e.last_name LIKE :search 
              OR CONCAT(e.first_name, ' ', e.last_name) LIKE :search
              OR e.emp_no LIKE :search";
    $params[':search'] = "%$search%";
}

// Compter le total
$count_sql = "SELECT COUNT(*) as total FROM employees e $where";
$stmt = $pdo->prepare($count_sql);
$stmt->execute($params);
$total = $stmt->fetch()['total'];
$total_pages = ceil($total / $limit);

// Récupérer les employés
$sql = "SELECT 
    e.emp_no,
    e.first_name,
    e.last_name,
    e.gender,
    e.hire_date,
    e.birth_date,
    d.dept_name,
    t.title,
    s.salary
FROM employees e
LEFT JOIN (
    SELECT emp_no, dept_name
    FROM dept_emp de
    JOIN departments d ON de.dept_no = d.dept_no
    WHERE de.to_date = '9999-01-01'
) d ON e.emp_no = d.emp_no
LEFT JOIN (
    SELECT emp_no, title
    FROM titles
    WHERE to_date = '9999-01-01'
) t ON e.emp_no = t.emp_no
LEFT JOIN (
    SELECT emp_no, salary
    FROM salaries
    WHERE to_date = '9999-01-01'
) s ON e.emp_no = s.emp_no
$where
ORDER BY e.emp_no DESC
LIMIT :limit OFFSET :offset";

$stmt = $pdo->prepare($sql);
foreach ($params as $key => $value) {
    $stmt->bindValue($key, $value, PDO::PARAM_STR);
}
$stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$employees = $stmt->fetchAll();
?>

<!-- Messages de succès/erreur -->
<?php if (isset($_GET['success']) && $_GET['success'] == 'deleted'): ?>
<div class="alert alert-success alert-dismissible fade show animate-item">
    ✅ L'employé <strong><?= htmlspecialchars($_GET['name'] ?? '') ?></strong> a été supprimé avec succès.
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<?php if (isset($_GET['error'])): ?>
<div class="alert alert-danger alert-dismissible fade show animate-item">
    ❌ Erreur : <?= htmlspecialchars($_GET['msg'] ?? 'Une erreur est survenue') ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<div class="row mb-4">
    <div class="col-md-6">
        <h1>👥 Liste des Employés</h1>
    </div>
    <div class="col-md-6 text-end">
        <a href="add.php" class="btn btn-success">➕ Ajouter un employé</a>
    </div>
</div>

<!-- Recherche -->
<div class="card mb-4 animate-item">
    <div class="card-body">
        <form method="GET" action="index.php" class="row g-3">
            <div class="col-md-10">
                <input type="text" name="search" class="form-control" 
                       placeholder="🔍 Rechercher par nom, prénom ou numéro d'employé..." 
                       value="<?= htmlspecialchars($search) ?>">
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-primary w-100">Rechercher</button>
            </div>
            <?php if (!empty($search)): ?>
            <div class="col-md-12">
                <a href="index.php" class="btn btn-secondary btn-sm">✖ Effacer la recherche</a>
            </div>
            <?php endif; ?>
        </form>
    </div>
</div>



<!-- Résultats -->
<div class="alert alert-info">
    📊 <strong><?= number_format($total) ?></strong> employé(s) trouvé(s)
</div>

<!-- Tableau -->
<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-striped table-hover">
                <thead class="table-dark">
                    <tr>
                        <th>N° Employé</th>
                        <th>Nom Complet</th>
                        <th>Genre</th>
                        <th>Date d'embauche</th>
                        <th>Département</th>
                        <th>Poste</th>
                        <th>Salaire</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($employees as $emp): ?>
                    <tr>
                        <td><?= $emp['emp_no'] ?></td>
                        <td>
                            <strong><?= htmlspecialchars($emp['first_name'] . ' ' . $emp['last_name']) ?></strong>
                        </td>
                        <td><?= $emp['gender'] == 'M' ? '👨 Homme' : '👩 Femme' ?></td>
                        <td><?= date('d/m/Y', strtotime($emp['hire_date'])) ?></td>
                        <td><?= $emp['dept_name'] ?? '<em>Non assigné</em>' ?></td>
                        <td><?= $emp['title'] ?? '<em>Non défini</em>' ?></td>
                        <td>
                            <?php if ($emp['salary']): ?>
                                <strong><?= number_format($emp['salary'], 0, ',', ' ') ?> $</strong>
                            <?php else: ?>
                                <em>N/A</em>
                            <?php endif; ?>
                        </td>
                        <td>
                            <a href="details.php?id=<?= $emp['emp_no'] ?>" 
                               class="btn btn-sm btn-info" title="Détails">👁️</a>
                            <a href="edit.php?id=<?= $emp['emp_no'] ?>" 
                               class="btn btn-sm btn-warning" title="Modifier">✏️</a>
                            <a href="delete.php?id=<?= $emp['emp_no'] ?>" 
                               class="btn btn-sm btn-danger" 
                               onclick="return confirm('Êtes-vous sûr de vouloir supprimer cet employé ?')"
                               title="Supprimer">🗑️</a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Pagination -->
<?php if ($total_pages > 1): ?>
<nav class="mt-4">
    <ul class="pagination justify-content-center">
        <?php if ($page > 1): ?>
        <li class="page-item">
            <a class="page-link" href="?page=<?= $page - 1 ?>&search=<?= urlencode($search) ?>">Précédent</a>
        </li>
        <?php endif; ?>
        
        <?php for ($i = max(1, $page - 2); $i <= min($total_pages, $page + 2); $i++): ?>
        <li class="page-item <?= $i == $page ? 'active' : '' ?>">
            <a class="page-link" href="?page=<?= $i ?>&search=<?= urlencode($search) ?>"><?= $i ?></a>
        </li>
        <?php endfor; ?>
        
        <?php if ($page < $total_pages): ?>
        <li class="page-item">
            <a class="page-link" href="?page=<?= $page + 1 ?>&search=<?= urlencode($search) ?>">Suivant</a>
        </li>
        <?php endif; ?>
    </ul>
</nav>
<?php endif; ?>

<?php require_once '../includes/footer.php'; ?>