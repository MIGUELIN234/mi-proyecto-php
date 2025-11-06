<?php
// Configuración de la base de datos
$host = 'if0_40352831';
$dbname = 'gestion_internet';
$username = 'sql208.infinityfree.com'; // ¡CAMBIAR EN PRODUCCIÓN!
$password = 'PRbyKIurWNAcvBV'; // ¡CAMBIAR EN PRODUCCIÓN!

// Conexión a la base de datos
try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Error de conexión: " . $e->getMessage());
}

// Procesar acciones (CRUD y Pagos)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add' || $action === 'edit') {
        $id = $_POST['id'] ?? null;
        $nombre = $_POST['nombre'];
        $telefono = $_POST['telefono'];
        $lugar = $_POST['lugar'];
        $pago_mes = $_POST['pago_mes'];
        $dia_pago_mes = $_POST['dia_pago_mes']; // ¡CAMBIO AQUÍ!
        $activo = isset($_POST['activo']) ? 1 : 0;

        // Validación básica para dia_pago_mes
        if (!is_numeric($dia_pago_mes) || $dia_pago_mes < 1 || $dia_pago_mes > 31) {
            die("Error: El día de pago debe ser un número entre 1 y 31.");
        }

        if ($action === 'edit' && $id) {
            $stmt = $pdo->prepare("UPDATE clientes SET nombre=?, telefono=?, lugar_instalacion=?, pago_mes=?, dia_pago_mes=?, activo=? WHERE id=?");
            $stmt->execute([$nombre, $telefono, $lugar, $pago_mes, $dia_pago_mes, $activo, $id]); // ¡CAMBIO AQUÍ!
        } else {
            $stmt = $pdo->prepare("INSERT INTO clientes (nombre, telefono, lugar_instalacion, pago_mes, dia_pago_mes, activo) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([$nombre, $telefono, $lugar, $pago_mes, $dia_pago_mes, $activo]); // ¡CAMBIO AQUÍ!
        }
    } elseif ($action === 'delete') {
        $id = $_POST['id'];
        $stmt = $pdo->prepare("DELETE FROM clientes WHERE id=?");
        $stmt->execute([$id]);
    } elseif ($action === 'toggle') {
        $id = $_POST['id'];
        $stmt = $pdo->prepare("UPDATE clientes SET activo = NOT activo WHERE id=?");
        $stmt->execute([$id]);
    } elseif ($action === 'register_payment') {
        $cliente_id = $_POST['cliente_id'];
        $monto = $_POST['monto'];
        $fecha_pago = $_POST['fecha_pago'];

        $stmt = $pdo->prepare("INSERT INTO pagos (cliente_id, monto, fecha_pago) VALUES (?, ?, ?)");
        $stmt->execute([$cliente_id, $monto, $fecha_pago]);
    }

    header("Location: " . $_SERVER['PHP_SELF']);
    exit();
}

// Obtener clientes
$search = $_GET['search'] ?? '';
if ($search) {
    $stmt = $pdo->prepare("SELECT * FROM clientes WHERE nombre LIKE ? OR lugar_instalacion LIKE ? ORDER BY fecha_registro DESC");
    $stmt->execute(["%$search%", "%$search%"]);
} else {
    $stmt = $pdo->query("SELECT * FROM clientes ORDER BY fecha_registro DESC");
}
$clientes = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Estadísticas del dashboard
$stats = $pdo->query("SELECT * FROM vista_estadisticas")->fetch(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Futurista - Gestión Internet</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        /* Variables CSS para colores */
        :root {
            --primary-color: #5D3FD3; /* Un púrpura vibrante */
            --secondary-color: #8A2BE2; /* Violeta */
            --accent-color: #00BCD4; /* Cian brillante */
            --bg-dark: #1A1A2E; /* Fondo oscuro principal */
            --bg-light: #2C2C4E; /* Fondo de tarjetas más claro */
            --text-light: #E0E0E0;
            --text-dark: #A0A0A0;
            --success: #28a745;
            --danger: #dc3545;
            --info: #17a2b8;
        }

        /* Estilos generales */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background: linear-gradient(135deg, var(--bg-dark) 0%, #0F0F1A 100%);
            min-height: 100vh;
            padding: 20px;
            color: var(--text-light);
            display: flex;
            justify-content: center;
            align-items: flex-start;
            overflow-x: hidden;
        }

        .container {
            max-width: 1400px;
            width: 100%;
            margin: 0 auto;
            display: flex;
            flex-direction: column;
            gap: 25px;
            animation: fadeInBody 1s ease-out;
        }

        @keyframes fadeInBody {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        /* Tarjetas base */
        .card {
            background: var(--bg-light);
            border-radius: 18px;
            padding: 30px;
            box-shadow: 0 8px 30px rgba(0, 0, 0, 0.4);
            border: 1px solid rgba(var(--accent-color), 0.2);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .card::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle at center, rgba(var(--accent-color), 0.1) 0%, transparent 70%);
            opacity: 0;
            transition: opacity 0.5s ease;
            pointer-events: none;
        }

        .card:hover::before {
            opacity: 1;
        }

        /* Header */
        .header {
            text-align: center;
        }

        .header h1 {
            color: var(--accent-color);
            font-size: 38px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 15px;
            font-weight: 700;
            text-shadow: 0 0 15px rgba(var(--accent-color), 0.6);
        }

        .header h1 i {
            font-size: 45px;
            color: var(--primary-color);
        }

        /* Estadísticas */
        .stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 20px;
            margin-top: 25px;
        }

        .stat-card {
            background: linear-gradient(45deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            color: white;
            padding: 30px;
            border-radius: 15px;
            text-align: center;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 6px 20px rgba(0, 0, 0, 0.3);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            position: relative;
            overflow: hidden;
            border: 1px solid rgba(255, 255, 255, 0.1);
        }

        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(255, 255, 255, 0.1);
            clip-path: circle(0% at 50% 50%);
            transition: clip-path 0.4s ease-out;
            pointer-events: none;
        }

        .stat-card:hover::before {
            clip-path: circle(75% at 50% 50%);
        }

        .stat-card:hover {
            transform: translateY(-8px) scale(1.02);
            box-shadow: 0 12px 40px rgba(0, 0, 0, 0.5);
        }

        .stat-card h3 {
            font-size: 18px;
            margin-bottom: 12px;
            opacity: 0.95;
            display: flex;
            align-items: center;
            gap: 10px;
            font-weight: 600;
        }

        .stat-card i {
            font-size: 22px;
            color: var(--accent-color);
        }

        .stat-card .number {
            font-size: 42px;
            font-weight: 700;
            text-shadow: 0 0 10px rgba(255, 255, 255, 0.4);
        }

        /* Controles */
        .controls {
            display: flex;
            flex-wrap: wrap;
            gap: 20px;
            align-items: center;
            justify-content: space-between;
        }

        .search-bar {
            flex: 1 1 350px;
            display: flex;
            gap: 12px;
        }

        .search-bar input {
            flex: 1;
            padding: 14px 20px;
            border: 1px solid var(--primary-color);
            border-radius: 10px;
            font-size: 16px;
            background: var(--bg-dark);
            color: var(--text-light);
            transition: border-color 0.3s, box-shadow 0.3s;
        }

        .search-bar input::placeholder {
            color: var(--text-dark);
        }

        .search-bar input:focus {
            outline: none;
            border-color: var(--accent-color);
            box-shadow: 0 0 0 4px rgba(var(--accent-color), 0.3);
        }

        .btn {
            padding: 14px 28px;
            border: none;
            border-radius: 10px;
            font-size: 16px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            justify-content: center;
            text-decoration: none;
            color: white;
        }

        .btn-primary {
            background: linear-gradient(45deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            box-shadow: 0 4px 15px rgba(var(--primary-color), 0.4);
        }

        .btn-primary:hover {
            transform: translateY(-4px) scale(1.02);
            box-shadow: 0 8px 25px rgba(var(--primary-color), 0.6);
            filter: brightness(1.1);
        }

        .btn-success {
            background: var(--success);
            box-shadow: 0 4px 15px rgba(40, 167, 69, 0.3);
        }

        .btn-success:hover {
            background: #218838;
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(40, 167, 69, 0.4);
        }

        .btn-danger {
            background: var(--danger);
            box-shadow: 0 4px 15px rgba(220, 53, 69, 0.3);
        }

        .btn-danger:hover {
            background: #c82333;
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(220, 53, 69, 0.4);
        }

        .btn-info {
            background: var(--info);
            box-shadow: 0 4px 15px rgba(23, 162, 184, 0.3);
        }

        .btn-info:hover {
            background: #138496;
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(23, 162, 184, 0.4);
        }

        .btn-small {
            padding: 10px 18px;
            font-size: 14px;
            gap: 8px;
        }

        /* Modals */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.7);
            z-index: 1000;
            overflow-y: auto;
            align-items: center;
            justify-content: center;
            padding: 20px;
            backdrop-filter: blur(5px);
            opacity: 0;
            transition: opacity 0.3s ease;
        }

        .modal.active {
            display: flex;
            opacity: 1;
        }

        .modal-content {
            background: var(--bg-light);
            border-radius: 20px;
            padding: 40px;
            width: 95%;
            max-width: 600px;
            box-shadow: 0 15px 50px rgba(0, 0, 0, 0.6);
            animation: modalSlideIn 0.4s cubic-bezier(0.68, -0.55, 0.27, 1.55);
            border: 1px solid var(--accent-color);
            position: relative;
        }

        @keyframes modalSlideIn {
            from { opacity: 0; transform: translateY(-100px) scale(0.8); }
            to { opacity: 1; transform: translateY(0) scale(1); }
        }

        .modal-content h2 {
            color: var(--accent-color);
            margin-bottom: 30px;
            font-size: 28px;
            border-bottom: 2px solid var(--primary-color);
            padding-bottom: 15px;
            text-align: center;
            font-weight: 600;
        }

        .form-group {
            margin-bottom: 22px;
        }

        .form-group label {
            display: block;
            margin-bottom: 10px;
            color: var(--text-light);
            font-weight: 500;
            font-size: 1.05em;
        }

        .form-group input[type="text"],
        .form-group input[type="tel"],
        .form-group input[type="number"],
        .form-group input[type="date"] {
            width: 100%;
            padding: 14px;
            border: 1px solid var(--secondary-color);
            border-radius: 10px;
            font-size: 16px;
            background: var(--bg-dark);
            color: var(--text-light);
            transition: border-color 0.3s, box-shadow 0.3s;
        }

        .form-group input:focus {
            outline: none;
            border-color: var(--accent-color);
            box-shadow: 0 0 0 4px rgba(var(--accent-color), 0.3);
        }

        .checkbox-group {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-top: 25px;
        }

        .checkbox-group input[type="checkbox"] {
            width: 22px;
            height: 22px;
            accent-color: var(--accent-color);
            cursor: pointer;
        }

        .form-actions {
            display: flex;
            gap: 15px;
            margin-top: 30px;
            justify-content: flex-end;
        }

        /* Clientes Grid */
        .clients-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
            gap: 25px;
        }

        .client-card {
            background: var(--bg-light);
            border-radius: 18px;
            padding: 30px;
            box-shadow: 0 6px 20px rgba(0, 0, 0, 0.3);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            border: 1px solid rgba(var(--primary-color), 0.2);
        }

        .client-card:hover {
            transform: translateY(-8px) scale(1.02);
            box-shadow: 0 12px 40px rgba(0, 0, 0, 0.5);
        }

        .client-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            border-bottom: 1px dashed rgba(var(--text-dark), 0.3);
            padding-bottom: 15px;
        }

        .client-name {
            font-size: 24px;
            font-weight: 600;
            color: var(--accent-color);
            display: flex;
            align-items: center;
            gap: 12px;
            text-shadow: 0 0 8px rgba(var(--accent-color), 0.3);
        }

        .status-badge {
            padding: 8px 18px;
            border-radius: 25px;
            font-size: 13px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            color: white;
            box-shadow: 0 2px 8px rgba(0,0,0,0.2);
        }

        .status-active {
            background: linear-gradient(45deg, #28a745 0%, #218838 100%);
        }

        .status-inactive {
            background: linear-gradient(45deg, #dc3545 0%, #c82333 100%);
        }

        .client-info {
            display: grid;
            gap: 12px;
            margin-bottom: 25px;
        }

        .info-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 8px 0;
            font-size: 16px;
            border-bottom: 1px dotted rgba(var(--text-dark), 0.15);
        }
        .info-row:last-child {
            border-bottom: none;
        }

        .info-label {
            color: var(--text-dark);
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .info-label i {
            color: var(--primary-color);
            font-size: 18px;
        }

        .info-value {
            color: var(--text-light);
            font-weight: 600;
            text-align: right;
        }

        .client-actions {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            margin-top: auto;
            border-top: 1px solid rgba(var(--text-dark), 0.2);
            padding-top: 20px;
            justify-content: flex-end;
        }

        /* Mensaje de no clientes */
        .no-clients-message {
            grid-column: 1 / -1;
            text-align: center;
            padding: 60px;
            color: var(--text-dark);
            font-size: 1.2em;
        }
        .no-clients-message i {
            font-size: 2em;
            margin-bottom: 15px;
            color: var(--accent-color);
        }


        /* Responsive Design */
        @media (max-width: 1024px) {
            .container {
                padding: 15px;
            }
            .header h1 {
                font-size: 32px;
                gap: 10px;
            }
            .header h1 i {
                font-size: 38px;
            }
            .stats {
                grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            }
            .stat-card .number {
                font-size: 36px;
            }
            .client-name {
                font-size: 22px;
            }
        }

        @media (max-width: 768px) {
            body {
                padding: 15px;
            }
            .header h1 {
                font-size: 28px;
                flex-direction: column;
                gap: 5px;
            }
            .header h1 i {
                font-size: 32px;
            }
            .stats {
                grid-template-columns: 1fr;
            }
            .controls {
                flex-direction: column;
                align-items: stretch;
            }
            .search-bar {
                flex-direction: column;
                flex: none;
            }
            .search-bar input, .btn {
                width: 100%;
            }
            .modal-content {
                padding: 30px;
            }
            .modal-content h2 {
                font-size: 24px;
            }
            .client-card {
                padding: 25px;
            }
            .client-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 10px;
            }
            .client-actions {
                flex-direction: column;
                align-items: stretch;
            }
        }

        @media (max-width: 480px) {
            body {
                padding: 10px;
            }
            .card {
                padding: 20px;
            }
            .header h1 {
                font-size: 24px;
            }
            .header h1 i {
                font-size: 28px;
            }
            .stat-card {
                padding: 20px;
            }
            .stat-card .number {
                font-size: 32px;
            }
            .btn {
                padding: 12px 20px;
                font-size: 14px;
            }
            .modal-content {
                padding: 25px;
            }
            .form-group input {
                padding: 12px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Header con Estadísticas -->
        <div class="card header">
            <h1><i class="fas fa-satellite-dish"></i> Dashboard de Clientes - NetConnect</h1>
            <div class="stats">
                <div class="stat-card">
                    <h3><i class="fas fa-users"></i> Total Clientes</h3>
                    <div class="number"><?= $stats['total_clientes'] ?? 0 ?></div>
                </div>
                <div class="stat-card">
                    <h3><i class="fas fa-user-check"></i> Clientes Activos</h3>
                    <div class="number"><?= $stats['clientes_activos'] ?? 0 ?></div>
                </div>
                <div class="stat-card">
                    <h3><i class="fas fa-user-times"></i> Clientes Inactivos</h3>
                    <div class="number"><?= $stats['clientes_inactivos'] ?? 0 ?></div>
                </div>
                <div class="stat-card">
                    <h3><i class="fas fa-money-bill-wave"></i> Ing. Mensuales (Esperado)</h3>
                    <div class="number">Bs. <?= number_format($stats['ingresos_mensuales_esperados'] ?? 0, 2) ?></div>
                </div>
                <div class="stat-card">
                    <h3><i class="fas fa-dollar-sign"></i> Ing. Reales (Este Mes)</h3>
                    <div class="number">Bs. <?= number_format($stats['ingresos_reales_mes_actual'] ?? 0, 2) ?></div>
                </div>
            </div>
        </div>

        <!-- Controles de búsqueda y acción -->
        <div class="card controls">
            <form method="GET" class="search-bar">
                <input type="text" name="search" placeholder="🔍 Buscar por nombre o lugar..." value="<?= htmlspecialchars($search) ?>">
                <button type="submit" class="btn btn-primary"><i class="fas fa-search"></i> Buscar</button>
                <?php if($search): ?>
                    <a href="<?= $_SERVER['PHP_SELF'] ?>" class="btn btn-info"><i class="fas fa-sync-alt"></i> Limpiar</a>
                <?php endif; ?>
            </form>
            <button onclick="openClientModal()" class="btn btn-primary"><i class="fas fa-user-plus"></i> Agregar Cliente</button>
        </div>

        <!-- Lista de Clientes -->
        <div class="clients-grid">
            <?php if(empty($clientes)): ?>
                <div class="card no-clients-message">
                    <p><i class="fas fa-box-open"></i></p>
                    <p>No se encontraron clientes registrados o que coincidan con la búsqueda.</p>
                    <p>¡Usa el botón "Agregar Cliente" para empezar!</p>
                </div>
            <?php else: ?>
                <?php foreach($clientes as $cliente): ?>
                    <div class="client-card">
                        <div class="client-header">
                            <div class="client-name"><i class="fas fa-user-astronaut"></i> <?= htmlspecialchars($cliente['nombre']) ?></div>
                            <span class="status-badge <?= $cliente['activo'] ? 'status-active' : 'status-inactive' ?>">
                                <?= $cliente['activo'] ? 'Activo' : 'Inactivo' ?>
                            </span>
                        </div>

                        <div class="client-info">
                            <div class="info-row">
                                <span class="info-label"><i class="fas fa-map-marker-alt"></i> Lugar:</span>
                                <span class="info-value"><?= htmlspecialchars($cliente['lugar_instalacion']) ?></span>
                            </div>
                            <div class="info-row">
                                <span class="info-label"><i class="fas fa-phone-alt"></i> Teléfono:</span>
                                <span class="info-value"><?= htmlspecialchars($cliente['telefono']) ?></span>
                            </div>
                            <div class="info-row">
                                <span class="info-label"><i class="fas fa-money-check-alt"></i> Pago Mensual:</span>
                                <span class="info-value">Bs. <?= number_format($cliente['pago_mes'], 2) ?></span>
                            </div>
                            <div class="info-row">
                                <span class="info-label"><i class="fas fa-calendar-day"></i> Día de Pago:</span>
                                <span class="info-value">Cada día <?= htmlspecialchars($cliente['dia_pago_mes']) ?></span>
                            </div>
                            <div class="info-row">
                                <span class="info-label"><i class="fas fa-calendar-check"></i> Último Pago:</span>
                                <span class="info-value"><?= $cliente['fecha_ultimo_pago'] ? date('d/m/Y', strtotime($cliente['fecha_ultimo_pago'])) : 'N/A' ?></span>
                            </div>
                        </div>

                        <div class="client-actions">
                            <button onclick='editClient(<?= json_encode($cliente) ?>)' class="btn btn-primary btn-small"><i class="fas fa-edit"></i> Editar</button>
                            <form method="POST" style="display: inline;" onsubmit="return confirm('¿Está seguro de cambiar el estado de <?= htmlspecialchars($cliente['nombre']) ?>?')">
                                <input type="hidden" name="action" value="toggle">
                                <input type="hidden" name="id" value="<?= $cliente['id'] ?>">
                                <button type="submit" class="btn btn-success btn-small">
                                    <i class="fas <?= $cliente['activo'] ? 'fa-pause-circle' : 'fa-play-circle' ?>"></i> <?= $cliente['activo'] ? 'Desactivar' : 'Activar' ?>
                                </button>
                            </form>
                            <button onclick="openPaymentModal(<?= $cliente['id'] ?>, '<?= htmlspecialchars($cliente['nombre']) ?>', <?= $cliente['pago_mes'] ?>)" class="btn btn-info btn-small"><i class="fas fa-cash-register"></i> Registrar Pago</button>
                            <form method="POST" style="display: inline;" onsubmit="return confirm('¡ADVERTENCIA! ¿Está seguro de eliminar a <?= htmlspecialchars($cliente['nombre']) ?>? Esta acción no se puede deshacer y borrará también sus pagos.')">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= $cliente['id'] ?>">
                                <button type="submit" class="btn btn-danger btn-small"><i class="fas fa-trash-alt"></i> Eliminar</button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- Modal para Agregar/Editar Cliente -->
    <div id="clientModal" class="modal">
        <div class="modal-content">
            <h2 id="clientModalTitle">Agregar Cliente</h2>
            <form method="POST">
                <input type="hidden" name="action" id="clientFormAction" value="add">
                <input type="hidden" name="id" id="clientId">

                <div class="form-group">
                    <label for="nombre">Nombre Completo *</label>
                    <input type="text" name="nombre" id="nombre" placeholder="Ej: Juan Pérez" required>
                </div>

                <div class="form-group">
                    <label for="telefono">Teléfono *</label>
                    <input type="tel" name="telefono" id="telefono" placeholder="Ej: 70123456" required>
                </div>

                <div class="form-group">
                    <label for="lugar">Lugar de Instalación *</label>
                    <input type="text" name="lugar" id="lugar" placeholder="Ej: Av. Principal #123, Zona X" required>
                </div>

                <div class="form-group">
                    <label for="pago_mes">Pago Mensual (Bs.) *</label>
                    <input type="number" step="0.01" name="pago_mes" id="pago_mes" min="0" value="0.00" required>
                </div>

                <div class="form-group">
                    <label for="dia_pago_mes">Día de Pago (1-31) *</label>
                    <input type="number" name="dia_pago_mes" id="dia_pago_mes" min="1" max="31" value="1" required>
                </div>

                <div class="form-group checkbox-group">
                    <input type="checkbox" name="activo" id="activo" checked>
                    <label for="activo">Cliente Activo</label>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Guardar</button>
                    <button type="button" onclick="closeClientModal()" class="btn btn-danger"><i class="fas fa-times-circle"></i> Cancelar</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal para Registrar Pago -->
    <div id="paymentModal" class="modal">
        <div class="modal-content">
            <h2>Registrar Pago para <span id="paymentClientName" style="color: var(--accent-color);"></span></h2>
            <form method="POST">
                <input type="hidden" name="action" value="register_payment">
                <input type="hidden" name="cliente_id" id="paymentClientId">

                <div class="form-group">
                    <label for="monto">Monto del Pago (Bs.) *</label>
                    <input type="number" step="0.01" name="monto" id="monto" min="0" required>
                </div>

                <div class="form-group">
                    <label for="fecha_pago">Fecha del Pago *</label>
                    <input type="date" name="fecha_pago" id="fecha_pago" value="<?= date('Y-m-d') ?>" required>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary"><i class="fas fa-cash-register"></i> Registrar Pago</button>
                    <button type="button" onclick="closePaymentModal()" class="btn btn-danger"><i class="fas fa-times-circle"></i> Cancelar</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        // Establecer la fecha actual por defecto en el campo de fecha de pago al abrir el modal de pago
        document.addEventListener('DOMContentLoaded', (event) => {
            const today = new Date().toISOString().split('T')[0];
            document.getElementById('fecha_pago').value = today;
            // No establecemos dia_pago_mes aquí, ya que el cliente lo definirá
            // document.getElementById('dia_pago_mes').value = new Date().getDate(); // Esto sería si quisieramos el día actual por defecto
        });

        // Funciones para el Modal de Cliente (Agregar/Editar)
        function openClientModal() {
            document.getElementById('clientModal').classList.add('active');
            document.getElementById('clientModalTitle').textContent = 'Agregar Cliente';
            document.getElementById('clientFormAction').value = 'add';
            document.getElementById('clientId').value = '';
            document.querySelector('#clientModal form').reset();
            document.getElementById('activo').checked = true;
            document.getElementById('pago_mes').value = '0.00';
            document.getElementById('dia_pago_mes').value = '1'; // Día 1 por defecto
        }

        function closeClientModal() {
            document.getElementById('clientModal').classList.remove('active');
        }

        function editClient(client) {
            document.getElementById('clientModal').classList.add('active');
            document.getElementById('clientModalTitle').textContent = 'Editar Cliente';
            document.getElementById('clientFormAction').value = 'edit';
            document.getElementById('clientId').value = client.id;
            document.getElementById('nombre').value = client.nombre;
            document.getElementById('telefono').value = client.telefono;
            document.getElementById('lugar').value = client.lugar_instalacion;
            document.getElementById('pago_mes').value = client.pago_mes;
            document.getElementById('dia_pago_mes').value = client.dia_pago_mes; // ¡CAMBIO AQUÍ!
            document.getElementById('activo').checked = client.activo == 1;
        }

        // Cerrar modal de cliente al hacer clic fuera
        document.getElementById('clientModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeClientModal();
            }
        });

        // Funciones para el Modal de Pago
        function openPaymentModal(clienteId, clienteNombre, pagoMensual) {
            document.getElementById('paymentModal').classList.add('active');
            document.getElementById('paymentClientName').textContent = clienteNombre;
            document.getElementById('paymentClientId').value = clienteId;
            document.getElementById('monto').value = parseFloat(pagoMensual).toFixed(2);
            document.getElementById('fecha_pago').valueAsDate = new Date();
        }

        function closePaymentModal() {
            document.getElementById('paymentModal').classList.remove('active');
        }

        // Cerrar modal de pago al hacer clic fuera
        document.getElementById('paymentModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closePaymentModal();
            }
        });
    </script>
</body>
</html>