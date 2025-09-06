<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true || ($_SESSION["rol"] !== 'auditor' && $_SESSION["rol"] !== 'cliente')) {
    header("location: ../public/login.php");
    exit;
}

$user_rol = $_SESSION['rol'];
$auditoria_id = $_GET['id'] ?? null;
$auditoria = null;
$error_message = '';
$success_message = '';

if (!$auditoria_id || !is_numeric($auditoria_id)) {
    header("location: ver_auditorias.php");
    exit;
}

$auditoria_id = (int)$auditoria_id;

// Fetch audit details
$sql_auditoria = "SELECT nombre_proyecto FROM auditorias WHERE id = ?";
if ($stmt = $conn->prepare($sql_auditoria)) {
    $stmt->bind_param("i", $auditoria_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows == 1) {
        $auditoria = $result->fetch_assoc();
    } else {
        $error_message = "Auditoría no encontrada.";
    }
    $stmt->close();
} else {
    $error_message = "Error al preparar la consulta de auditoría.";
}

// Fetch sample elements (pages) for this audit
$muestra_elementos = [];
if ($auditoria) {
    $sql_muestra = "SELECT am.id, am.tipo_elemento, am.descripcion_elemento, apd.num_botones, apd.num_enlaces, apd.num_imagenes, apd.num_formularios, apd.num_campos_entrada, apd.num_elementos_interactivos_js FROM auditoria_muestra am LEFT JOIN auditoria_paginas_descripcion apd ON am.id = apd.muestra_id AND am.auditoria_id = apd.auditoria_id WHERE am.auditoria_id = ?";
    if ($stmt_muestra = $conn->prepare($sql_muestra)) {
        $stmt_muestra->bind_param("i", $auditoria_id);
        $stmt_muestra->execute();
        $result_muestra = $stmt_muestra->get_result();
        while ($row = $result_muestra->fetch_assoc()) {
            $muestra_elementos[] = $row;
        }
        $stmt_muestra->close();
    } else {
        $error_message = "Error al preparar la consulta de elementos de muestra.";
    }
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Descripción de Páginas - <?php echo htmlspecialchars($auditoria['nombre_proyecto'] ?? 'Auditoría'); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../css/custom.css">
</head>
<body>
    <?php include('../includes/header_private.php'); ?>

    <main class="container my-5">
        <?php if ($error_message): ?>
            <div class="alert alert-danger"><?php echo htmlspecialchars($error_message); ?></div>
            <a href="gestionar_auditoria.php?id=<?php echo $auditoria_id; ?>" class="btn btn-secondary">Volver a la Auditoría</a>
        <?php elseif ($auditoria): ?>
            <h2 class="mb-4">Descripción de Páginas para: <?php echo htmlspecialchars($auditoria['nombre_proyecto']); ?></h2>

            <?php if (isset($_GET['status']) && $_GET['status'] == 'success'): ?>
                <div class="alert alert-success">Descripción de páginas guardada con éxito.</div>
            <?php elseif (isset($_GET['status']) && $_GET['status'] == 'error'): ?>
                <div class="alert alert-danger">Error al guardar la descripción de páginas.</div>
            <?php endif; ?>

            <form id="form-descripcion-paginas" method="POST" action="procesar_descripcion_paginas.php">
                <input type="hidden" name="auditoria_id" value="<?php echo $auditoria_id; ?>">

                <?php if (!empty($muestra_elementos)): ?>
                    <?php foreach ($muestra_elementos as $elemento): ?>
                        <div class="card mb-4">
                            <div class="card-header">
                                <h5 class="mb-0"><?php echo htmlspecialchars($elemento['tipo_elemento'] . ': ' . $elemento['descripcion_elemento']); ?></h5>
                            </div>
                            <div class="card-body">
                                <input type="hidden" name="elementos[<?php echo $elemento['id']; ?>][muestra_id]" value="<?php echo $elemento['id']; ?>">
                                <div class="row g-3">
                                    <div class="col-md-4">
                                        <label for="num_botones_<?php echo $elemento['id']; ?>" class="form-label">Nº Botones</label>
                                        <input type="number" class="form-control" id="num_botones_<?php echo $elemento['id']; ?>" name="elementos[<?php echo $elemento['id']; ?>][num_botones]" value="<?php echo htmlspecialchars($elemento['num_botones'] ?? 0); ?>" min="0">
                                    </div>
                                    <div class="col-md-4">
                                        <label for="num_enlaces_<?php echo $elemento['id']; ?>" class="form-label">Nº Enlaces</label>
                                        <input type="number" class="form-control" id="num_enlaces_<?php echo $elemento['id']; ?>" name="elementos[<?php echo $elemento['id']; ?>][num_enlaces]" value="<?php echo htmlspecialchars($elemento['num_enlaces'] ?? 0); ?>" min="0">
                                    </div>
                                    <div class="col-md-4">
                                        <label for="num_imagenes_<?php echo $elemento['id']; ?>" class="form-label">Nº Imágenes</label>
                                        <input type="number" class="form-control" id="num_imagenes_<?php echo $elemento['id']; ?>" name="elementos[<?php echo $elemento['id']; ?>][num_imagenes]" value="<?php echo htmlspecialchars($elemento['num_imagenes'] ?? 0); ?>" min="0">
                                    </div>
                                    <div class="col-md-4">
                                        <label for="num_formularios_<?php echo $elemento['id']; ?>" class="form-label">Nº Formularios</label>
                                        <input type="number" class="form-control" id="num_formularios_<?php echo $elemento['id']; ?>" name="elementos[<?php echo $elemento['id']; ?>][num_formularios]" value="<?php echo htmlspecialchars($elemento['num_formularios'] ?? 0); ?>" min="0">
                                    </div>
                                    <div class="col-md-4">
                                        <label for="num_campos_entrada_<?php echo $elemento['id']; ?>" class="form-label">Nº Campos de Entrada</label>
                                        <input type="number" class="form-control" id="num_campos_entrada_<?php echo $elemento['id']; ?>" name="elementos[<?php echo $elemento['id']; ?>][num_campos_entrada]" value="<?php echo htmlspecialchars($elemento['num_campos_entrada'] ?? 0); ?>" min="0">
                                    </div>
                                    <div class="col-md-4">
                                        <label for="num_elementos_interactivos_js_<?php echo $elemento['id']; ?>" class="form-label">Nº Elementos Interactivos JS</label>
                                        <input type="number" class="form-control" id="num_elementos_interactivos_js_<?php echo $elemento['id']; ?>" name="elementos[<?php echo $elemento['id']; ?>][num_elementos_interactivos_js]" value="<?php echo htmlspecialchars($elemento['num_elementos_interactivos_js'] ?? 0); ?>" min="0">
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Guardar Descripción</button>
                <?php else: ?>
                    <div class="alert alert-info">No hay elementos de muestra configurados para esta auditoría. Por favor, configure el plan de pruebas primero.</div>
                <?php endif; ?>
                <a href="gestionar_auditoria.php?id=<?php echo $auditoria_id; ?>" class="btn btn-secondary">Volver a la Auditoría</a>
            </form>
        <?php endif; ?>
    </main>

    <?php include('../includes/footer.php'); ?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>