<?php  
require 'db.php';

$id = (int)$_GET['id'];  // always cast to int

$stmt = $pdo->prepare(
    "DELETE FROM health_warnings WHERE id = ?"
);
$stmt->execute([$id]);

header('Location: index.php');
exit();
?>