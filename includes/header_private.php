

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Audinosv</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome CSS -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="../css/custom.css">
</head>
<body>
<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
if (!isset($_SESSION['user_id'])) {
    header('Location: ../public/login.php');
    exit();
}
$user_rol = $_SESSION['rol'];
?>

<a href="#main-content" class="skip-link">Saltar al contenido principal</a>
<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
    <div class="container">
        <a class="navbar-brand" href="dashboard.php">Audinosv - Panel</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNavPrivate" aria-controls="navbarNavPrivate" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNavPrivate">
            <ul class="navbar-nav ms-auto">
                <li class="nav-item">
                    <a class="nav-link" href="dashboard.php">Dashboard</a>
                </li>
                <?php if ($user_rol === 'auditor'): ?>
                    <li class="nav-item">
                        <a class="nav-link" href="ver_auditorias.php">Mis Auditorías</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="crear_auditoria.php">Nueva Auditoría</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="mis_clientes.php">Mis Clientes</a>
                    </li>
                <?php elseif ($user_rol === 'cliente'): ?>
                    <li class="nav-item">
                        <a class="nav-link" href="cliente_ver_auditorias.php">Mis Auditorías</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="contratar_auditoria.php">Contratar Auditoría</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="mis_auditores.php">Mis Auditores</a>
                    </li>
                <?php endif; ?>
                <?php if (isset($_SESSION['es_programador']) && $_SESSION['es_programador']): ?>
                    <li class="nav-item">
                        <a class="nav-link" href="programador_auditorias.php">Mis Tareas (Programador)</a>
                    </li>
                <?php endif; ?>
                <li class="nav-item dropdown">
                    <a class="nav-link" href="#" id="notificationsDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false" title="Notificaciones" aria-label="Notificaciones">
                        <div style="position: relative; display: inline-block;">
                            <i class="fas fa-bell"></i>
                            <span class="badge rounded-pill bg-danger notification-badge" id="notification-count" style="display: none;">0</span>
                        </div>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="notificationsDropdown" id="notifications-list">
                        <li><a class="dropdown-item" href="#">No hay notificaciones nuevas.</a></li>
                    </ul>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="mi_perfil.php" title="Mi Perfil" aria-label="Mi Perfil">
                        <i class="fas fa-user"></i>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="../public/logout.php" title="Cerrar Sesión" aria-label="Cerrar Sesión">
                        <i class="fas fa-right-from-bracket"></i>
                    </a>
                </li>
            </ul>
        </div>
    </div>
</nav>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const notificationCountBadge = document.getElementById('notification-count');
        const notificationsList = document.getElementById('notifications-list');
        const notificationsDropdown = document.getElementById('notificationsDropdown');
        let lastNotificationCount = 0;

        async function fetchNotifications() {
            try {
                const response = await fetch('ajax_notifications.php?action=get_unread_count');
                const data = await response.json();

                if (data.success) {
                    const unreadCount = data.unread_count;
                    if (unreadCount > 0) {
                        notificationCountBadge.textContent = unreadCount;
                        notificationCountBadge.style.display = 'block';
                        if (unreadCount > lastNotificationCount) {
                            notificationsDropdown.classList.add('bell-shake');
                            setTimeout(() => {
                                notificationsDropdown.classList.remove('bell-shake');
                            }, 1000); // Remove shake class after 1 second
                        }
                    } else {
                        notificationCountBadge.style.display = 'none';
                    }
                    lastNotificationCount = unreadCount;

                    // Fetch and display actual notifications in the dropdown
                    const listResponse = await fetch('ajax_notifications.php?action=get_notifications');
                    const listData = await listResponse.json();

                    if (listData.success) {
                        notificationsList.innerHTML = '';
                        if (listData.notifications.length > 0) {
                            listData.notifications.forEach(notif => {
                                const listItem = document.createElement('li');
                                listItem.innerHTML = `<a class="dropdown-item ${notif.leida == 0 ? 'fw-bold' : ''}" href="#" data-id="${notif.id}">${notif.mensaje} <br><small class="text-muted">${new Date(notif.fecha_creacion).toLocaleString()}</small></a>`;
                                notificationsList.appendChild(listItem);
                            });
                        } else {
                            notificationsList.innerHTML = '<li><a class="dropdown-item" href="#">No hay notificaciones nuevas.</a></li>';
                        }
                    }
                }
            } catch (error) {
                console.error('Error fetching notifications:', error);
            }
        }

        // Mark notification as read when clicked
        notificationsList.addEventListener('click', async function(event) {
            const target = event.target.closest('.dropdown-item');
            if (target && target.dataset.id) {
                const notificationId = target.dataset.id;
                try {
                    const formData = new FormData();
                    formData.append('notification_id', notificationId);
                    const response = await fetch('ajax_notifications.php?action=mark_as_read', {
                        method: 'POST',
                        body: formData
                    });
                    const data = await response.json();
                    if (data.success) {
                        target.classList.remove('fw-bold');
                        fetchNotifications(); // Refresh counts and list
                    }
                } catch (error) {
                    console.error('Error marking notification as read:', error);
                }
            }
        });

        // Initial fetch and set interval
        fetchNotifications();
        setInterval(fetchNotifications, 30000); // Fetch every 30 seconds
    });
</script>"""