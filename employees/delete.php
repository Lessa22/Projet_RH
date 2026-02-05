<?php
require_once '../config/database.php';

$emp_no = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$emp_no) {
    header('Location: index.php');
    exit;
}

// Vérifier si l'employé existe
$sql = "SELECT CONCAT(first_name, ' ', last_name) as name FROM employees WHERE emp_no = :emp_no";
$stmt = $pdo->prepare($sql);
$stmt->execute([':emp_no' => $emp_no]);
$employee = $stmt->fetch();

if (!$employee) {
    header('Location: index.php?error=notfound');
    exit;
}

try {
    $pdo->beginTransaction();
    
    // Supprimer dans l'ordre inverse des contraintes
    $pdo->prepare("DELETE FROM dept_manager WHERE emp_no = :emp_no")->execute([':emp_no' => $emp_no]);
    $pdo->prepare("DELETE FROM dept_emp WHERE emp_no = :emp_no")->execute([':emp_no' => $emp_no]);
    $pdo->prepare("DELETE FROM titles WHERE emp_no = :emp_no")->execute([':emp_no' => $emp_no]);
    $pdo->prepare("DELETE FROM salaries WHERE emp_no = :emp_no")->execute([':emp_no' => $emp_no]);
    $pdo->prepare("DELETE FROM employees WHERE emp_no = :emp_no")->execute([':emp_no' => $emp_no]);
    
    $pdo->commit();
    
    header('Location: index.php?success=deleted&name=' . urlencode($employee['name']));
    
} catch (PDOException $e) {
    $pdo->rollBack();
    header('Location: index.php?error=delete&msg=' . urlencode($e->getMessage()));
}
exit;
?>