
<?php
session_start(); require_once __DIR__.'/conex.php'; header('Content-Type: application/json; charset=utf-8');

function resp($ok,$msg,$data=null){echo json_encode(['ok'=>$ok,'mensaje'=>$msg,'datos'=>$data],JSON_UNESCAPED_UNICODE);exit;}
function sesion(){if(empty($_SESSION['uid']))resp(false,'Sesión expirada. Inicia sesión nuevamente.');}
function rol($roles)
{
    sesion(); global $db;
    $map=[
    '1'=>'gestionar_usuarios',
    '1,4'=>'gestionar_inventario',
    '1,2,3,4'=>'consultar_solicitudes',
    '2'=>'crear_solicitudes',
    '1,3'=>'revisar_solicitudes'
    ];

    $key=implode(',', $roles); $permission=$map[$key]??null;
    if(!$permission)resp(false,'Permiso no configurado para esta operación.');
    $role=(int)$_SESSION['rol'];
    $st=$db->prepare(
        'SELECT COUNT(*) total 
        FROM rol_permisos rp 
        JOIN permisos p 
        ON p.id_permiso=rp.id_permiso_fk 
        WHERE rp.id_rol_fk=? 
        AND p.codigo=?'
        );
    $st->bind_param('is',$role,$permission);$st->execute();
    if((int)$st->get_result()->fetch_assoc()['total']<1)
        resp(false,'Tu rol no tiene permiso para esta operación.');
}

function notificar($db,$destino,$titulo,$mensaje,$solicitud=null){$st=$db->prepare(
    'INSERT INTO notificaciones(id_usuario_fk,titulo,mensaje,id_solicitud_fk) 
    VALUES(?,?,?,?)'
    );
    $st->bind_param('issi',$destino,$titulo,$mensaje,$solicitud);$st->execute();}
function generarAlertasInventario($db)
{
 $items=$db->query(
    'SELECT id_item,nombre,stock,stock_reservado,fecha_vencimiento,id_bodega_fk 
    FROM inventario 
    WHERE activo=1')->fetch_all(MYSQLI_ASSOC);
 foreach($items as $it){$id=(int)$it['id_item'];$available=(float)$it['stock']-(float)$it['stock_reservado'];$low=$available<=5; $exp=false;$days=null;

  if(!empty($it['fecha_vencimiento'])){$days=(int)floor((strtotime($it['fecha_vencimiento'])-strtotime(date('Y-m-d')))/86400);$exp=$days<=30;}
  foreach(['Stock bajo'=>$low,'Próximo a vencer'=>$exp] as $type=>$active)
    {
   $st=$db->prepare(
    'SELECT activa 
    FROM alertas_inventario 
    WHERE id_item_fk=? 
    AND tipo_alerta=?');$st->bind_param('is',$id,$type);$st->execute();$prev=$st->get_result()->fetch_assoc();
    
   if(!$prev){$ins=$db->prepare(
    'INSERT INTO alertas_inventario(id_item_fk,tipo_alerta,activa) 
    VALUES(?,?,?)');$ins->bind_param('isi',$id,$type,$active);$ins->execute();$was=false;}
   else{$was=(bool)$prev['activa'];$up=$db->prepare('UPDATE alertas_inventario SET activa=? WHERE id_item_fk=? AND tipo_alerta=?');$up->bind_param('iis',$active,$id,$type);$up->execute();}
   
   if($active&&!$was){$users=$db->prepare(
    'SELECT id_usuario 
    FROM usuarios 
    WHERE activo=1 
    AND id_rol_fk=4 
    AND id_bodega_fk=?'
    );
    $users->bind_param('i',$it['id_bodega_fk']);$users->execute();$dest=$users->get_result()->fetch_all(MYSQLI_ASSOC);foreach($dest as $u)
    {
        if($type==='Stock bajo'){$msg='El artículo '.$it['nombre'].' tiene '.$available.' unidades disponibles. El mínimo de alerta es 5.';}
        else{$msg='El artículo '.$it['nombre'].' vence '.($days<0?'hace '.abs($days).' días':'en '.$days.' días').'.';}notificar($db,(int)$u['id_usuario'],'Alerta de inventario: '.$type,$msg,null);}}
  }
 }
}

$op = $_POST['op'] ?? $_GET['op'] ?? '';

try {

    // CONSULTAR BODEGAS PARA EL REGISTRO PÚBLICO
    if ($op === 'bodegasPublicas') {

        $wh = $db->query(
            'SELECT id_bodega, nombre
            FROM bodegas
            WHERE activo = 1
            ORDER BY nombre'
        )->fetch_all(MYSQLI_ASSOC);

        resp(true, 'Bodegas disponibles', $wh);
    }

    // REGISTRO PÚBLICO DE INSTRUCTORES
    if ($op === 'registro') {

        $nombre = trim($_POST['nombre'] ?? '');
        $apellido = trim($_POST['apellido'] ?? '');
        $correo = trim($_POST['correo'] ?? '');
        $programa = trim($_POST['programa'] ?? '');
        $clave = $_POST['clave'] ?? '';
        $confirmar = $_POST['confirmar'] ?? '';
        $bodega = (int) ($_POST['bodega'] ?? 0);

        if (
            !$nombre ||
            !$apellido ||
            !filter_var($correo, FILTER_VALIDATE_EMAIL) ||
            !$programa ||
            strlen($clave) < 8 ||
            $clave !== $confirmar ||
            $bodega < 1
        ) {
            resp(false, 'Verifica los datos. La contraseña debe tener mínimo 8 caracteres y debes completar todos los campos.');
        }

        // Verificar que la bodega exista y esté activa
        $wh = $db->prepare(
            'SELECT id_bodega
            FROM bodegas
            WHERE id_bodega = ?
            AND activo = 1'
        );

        $wh->bind_param('i', $bodega);
        $wh->execute();

        if (!$wh->get_result()->fetch_assoc()) {
            resp(false, 'La bodega seleccionada no es válida.');
        }

        // Verificar correo existente
        $exists = $db->prepare(
            'SELECT id_usuario
            FROM usuarios
            WHERE correo = ?'
        );

        $exists->bind_param('s', $correo);
        $exists->execute();

        if ($exists->get_result()->fetch_assoc()) {
            resp(false, 'Este correo ya se encuentra registrado.');
        }

        // Crear contraseña segura
        $hash = password_hash($clave, PASSWORD_DEFAULT);

        // Registrar como Instructor (rol 2)
        $st = $db->prepare(
            'INSERT INTO usuarios
            (nombre, apellido, correo, clave, id_rol_fk, id_bodega_fk, programa_formacion)
            VALUES (?, ?, ?, ?, 2, ?, ?)'
        );

        $st->bind_param(
            'ssssis',
            $nombre,
            $apellido,
            $correo,
            $hash,
            $bodega,
            $programa
        );

        $st->execute();

        resp(true, 'Registro realizado correctamente. Ya puedes iniciar sesión.');
    }

    // INICIAR SESIÓN
    if ($op === 'login') {

        $mail = trim($_POST['correo'] ?? '');
        $pass = $_POST['clave'] ?? '';

        $st = $db->prepare(
            'SELECT u.*, r.nombre_rol
            FROM usuarios u
            JOIN roles r ON r.id_rol = u.id_rol_fk
            WHERE u.correo = ?
            AND u.activo = 1
            LIMIT 1'
        );

        $st->bind_param('s', $mail);
        $st->execute();

        $u = $st->get_result()->fetch_assoc();

        if (!$u || !password_verify($pass, $u['clave'])) {
            resp(false, 'Correo o contraseña incorrectos.');
        }

        session_regenerate_id(true);

        $_SESSION['uid'] = (int) $u['id_usuario'];
        $_SESSION['nombre'] = $u['nombre'] . ' ' . $u['apellido'];
        $_SESSION['rol'] = (int) $u['id_rol_fk'];
        $_SESSION['rol_nombre'] = $u['nombre_rol'];
        $_SESSION['programa'] = $u['programa_formacion'] ?? '';

        resp(true, 'Bienvenido', [
            'rol' => $u['nombre_rol'],
            'id_rol' => (int) $u['id_rol_fk']
        ]);
    }

    // CERRAR SESIÓN
    if ($op === 'logout') {

        session_unset();
        session_destroy();

        resp(true, 'Sesión cerrada.');
    }


    // Las demás operaciones necesitan una sesión iniciada.
    sesion();

    $uid = (int) $_SESSION['uid'];
    $role = (int) $_SESSION['rol'];

    // CONSULTAR PERFIL
    if ($op === 'perfil') {

        resp(true, 'Perfil', [
            'nombre' => $_SESSION['nombre'],
            'rol' => $_SESSION['rol_nombre'],
            'programa' => $_SESSION['programa'] ?? '',
            'id_rol' => $role
        ]);
    }


    // LISTAR USUARIOS
    if ($op === 'listarUsuarios') {

        rol([1]);

        $sql = '
            SELECT
                u.id_usuario,
                u.nombre,
                u.apellido,
                u.correo,
                u.activo,
                r.nombre_rol,
                b.nombre AS bodega
            FROM usuarios u
            JOIN roles r ON r.id_rol = u.id_rol_fk
            LEFT JOIN bodegas b ON b.id_bodega = u.id_bodega_fk
            WHERE u.id_rol_fk <> 1
            ORDER BY u.nombre, u.apellido
        ';

        $rows = $db->query($sql)->fetch_all(MYSQLI_ASSOC);

        resp(true, 'Usuarios', $rows);
    }

    // CREAR USUARIO
    if ($op === 'crearUsuario') {

        rol([1]);

        $nombre = trim($_POST['nombre'] ?? '');
        $apellido = trim($_POST['apellido'] ?? '');
        $correo = trim($_POST['correo'] ?? '');
        $clave = $_POST['clave'] ?? '';
        $bodega = (int) ($_POST['bodega'] ?? 0);
        $nuevoRol = (int) ($_POST['rol'] ?? 0);

        if (
            !$nombre ||
            !$apellido ||
            !filter_var($correo, FILTER_VALIDATE_EMAIL) ||
            strlen($clave) < 8 ||
            $bodega < 1 ||
            !in_array($nuevoRol, [2, 3, 4], true)
        ) {
            resp(false, 'Completa los datos. La contraseña debe tener mínimo 8 caracteres, y debes asignar bodega y rol.');
        }

        $wh = $db->prepare(
            'SELECT id_bodega
            FROM bodegas
            WHERE id_bodega = ?
            AND activo = 1'
        );

        $wh->bind_param('i', $bodega);
        $wh->execute();

        if (!$wh->get_result()->fetch_assoc()) {
            resp(false, 'Bodega seleccionada no válida.');
        }

        $exists = $db->prepare(
            'SELECT id_usuario
            FROM usuarios
            WHERE correo = ?'
        );

        $exists->bind_param('s', $correo);
        $exists->execute();

        if ($exists->get_result()->fetch_assoc()) {
            resp(false, 'Ese correo ya está registrado.');
        }

        $hash = password_hash($clave, PASSWORD_DEFAULT);

        $st = $db->prepare(
            'INSERT INTO usuarios
            (nombre, apellido, correo, clave, id_rol_fk, id_bodega_fk)
            VALUES (?, ?, ?, ?, ?, ?)'
        );

        $st->bind_param(
            'ssssii',
            $nombre,
            $apellido,
            $correo,
            $hash,
            $nuevoRol,
            $bodega
        );

        $st->execute();

        resp(true, 'Usuario registrado correctamente.');
    }

    // CARGAR BODEGAS Y ARTÍCULOS
    if ($op === 'catalogos') {

        rol([1, 2, 3, 4]);

        $wh = $db->query(
            'SELECT id_bodega, nombre
            FROM bodegas
            WHERE activo = 1
            ORDER BY nombre'
        )->fetch_all(MYSQLI_ASSOC);

        $items = $db->query(
            'SELECT
                id_item,
                codigo,
                nombre,
                tipo,
                categoria,
                unidad,
                stock,
                stock_reservado,
                (stock - stock_reservado) AS stock_disponible,
                stock_minimo,
                id_bodega_fk
            FROM inventario
            WHERE activo = 1
            ORDER BY nombre'
        )->fetch_all(MYSQLI_ASSOC);

        resp(true, 'Catalogos', [
            'bodegas' => $wh,
            'items' => $items
        ]);
    }

    // CONSULTAR NOTIFICACIONES
    if ($op === 'notificaciones') {

        if ($role === 4) {
            generarAlertasInventario($db);
        }

        $st = $db->prepare(
            'SELECT
                id_notificacion,
                titulo,
                mensaje,
                id_solicitud_fk,
                leida,
                fecha_creacion
            FROM notificaciones
            WHERE id_usuario_fk = ?
            ORDER BY id_notificacion DESC
            LIMIT 30'
        );

        $st->bind_param('i', $uid);
        $st->execute();

        $rows = $st->get_result()->fetch_all(MYSQLI_ASSOC);

        $st = $db->prepare(
            'SELECT COUNT(*) AS n
            FROM notificaciones
            WHERE id_usuario_fk = ?
            AND leida = 0'
        );

        $st->bind_param('i', $uid);
        $st->execute();

        $count = (int) $st->get_result()->fetch_assoc()['n'];

        resp(true, 'Notificaciones', [
            'items' => $rows,
            'no_leidas' => $count
        ]);
    }

    // MARCAR NOTIFICACIÓN COMO LEÍDA
    if ($op === 'marcarNotificacion') {

        $id = (int) ($_POST['id'] ?? 0);

        $st = $db->prepare(
            'UPDATE notificaciones
            SET leida = 1
            WHERE id_notificacion = ?
            AND id_usuario_fk = ?'
        );

        $st->bind_param('ii', $id, $uid);
        $st->execute();

        resp(true, 'Notificación marcada.');
    }

    // DATOS DEL PANEL PRINCIPAL
    if ($op === 'dashboard') {

        $cnt = function ($sql) use ($db) {
            return (int) $db->query($sql)->fetch_assoc()['n'];
        };

        if ($role === 1) {

            $stats = [
                'inventario' => $cnt(
                    'SELECT COUNT(*) AS n FROM inventario WHERE activo = 1'
                ),
                'stockBajo' => $cnt(
                    'SELECT COUNT(*) AS n FROM inventario WHERE activo = 1 AND stock <= stock_minimo'
                ),
                'pendientes' => $cnt(
                    "SELECT COUNT(*) AS n FROM solicitudes WHERE estado IN ('Pendiente', 'En revisión')"
                ),
                'entregas' => $cnt(
                    "SELECT COUNT(*) AS n FROM solicitudes WHERE estado = 'Entregada'"
                )
            ];

        } elseif ($role === 2) {

            $st = $db->prepare(
                'SELECT COUNT(*) AS n
                FROM solicitudes
                WHERE id_usuario_fk = ?'
            );

            $st->bind_param('i', $uid);
            $st->execute();

            $total = (int) $st->get_result()->fetch_assoc()['n'];

            $st = $db->prepare(
                "SELECT COUNT(*) AS n
                FROM solicitudes
                WHERE id_usuario_fk = ?
                AND estado = 'Pendiente'"
            );

            $st->bind_param('i', $uid);
            $st->execute();

            $pend = (int) $st->get_result()->fetch_assoc()['n'];

            $stats = [
                'misSolicitudes' => $total,
                'pendientes' => $pend
            ];

        } elseif ($role === 3) {

            $stats = [
                'pendientes' => $cnt(
                    "SELECT COUNT(*) AS n FROM solicitudes WHERE estado = 'Pendiente'"
                ),
                'aprobadas' => $cnt(
                    "SELECT COUNT(*) AS n FROM solicitudes WHERE estado = 'Aprobada'"
                )
            ];

        } else {

            $stats = [
                'inventario' => $cnt(
                    'SELECT COUNT(*) AS n FROM inventario WHERE activo = 1'
                ),
                'porEntregar' => $cnt(
                    "SELECT COUNT(*) AS n FROM solicitudes WHERE estado = 'Aprobada'"
                ),
                'stockBajo' => $cnt(
                    'SELECT COUNT(*) AS n FROM inventario WHERE activo = 1 AND stock <= stock_minimo'
                )
            ];
        }

        resp(true, 'Resumen', $stats);
    }

    // LISTAR INVENTARIO
    if ($op === 'listInventario') {

        rol([1, 4]);

        $q = '%' . trim($_GET['q'] ?? '') . '%';

        $st = $db->prepare(
            'SELECT
                i.*,
                (i.stock - i.stock_reservado) AS stock_disponible,
                b.nombre AS bodega
            FROM inventario i
            JOIN bodegas b ON b.id_bodega = i.id_bodega_fk
            WHERE i.activo = 1
            AND (
                i.nombre LIKE ?
                OR i.codigo LIKE ?
                OR i.categoria LIKE ?
            )
            ORDER BY i.nombre'
        );

        $st->bind_param('sss', $q, $q, $q);
        $st->execute();

        resp(true, 'Inventario', $st->get_result()->fetch_all(MYSQLI_ASSOC));
    }

    // LISTAR SOLICITUDES
    if ($op === 'listSolicitudes') {

        rol([1, 2, 3, 4]);

        $sql = '
            SELECT
                s.*,
                u.nombre AS solicitante,
                u.apellido,
                u.programa_formacion,
                b.nombre AS bodega,
                r.nombre_rol AS rol_solicitante
            FROM solicitudes s
            JOIN usuarios u ON u.id_usuario = s.id_usuario_fk
            JOIN bodegas b ON b.id_bodega = s.id_bodega_fk
            JOIN roles r ON r.id_rol = u.id_rol_fk
        ';

        if ($role === 2) {
            $sql .= ' WHERE s.id_usuario_fk = ' . $uid;
        } elseif ($role === 4) {
            $stBodega = $db->prepare(
                'SELECT id_bodega_fk FROM usuarios WHERE id_usuario = ? AND activo = 1'
            );
            $stBodega->bind_param('i', $uid);
            $stBodega->execute();
            $asignacion = $stBodega->get_result()->fetch_assoc();
            if (!$asignacion || empty($asignacion['id_bodega_fk'])) {
                resp(false, 'Tu usuario no tiene una bodega asignada. Contacta al administrador.');
            }
            $sql .= ' WHERE s.id_bodega_fk = ' . (int) $asignacion['id_bodega_fk'];
        }

        $sql .= ' ORDER BY s.id_solicitud DESC';

        $rows = $db->query($sql)->fetch_all(MYSQLI_ASSOC);

        foreach ($rows as &$row) {

            $st = $db->prepare(
                'SELECT
                    d.cantidad,
                    d.cantidad_autorizada,
                    d.observacion,
                    i.nombre AS item,
                    i.unidad,
                    i.tipo,
                    i.stock,
                    i.stock_reservado,
                    (i.stock - i.stock_reservado) AS stock_disponible
                FROM solicitud_detalles d
                JOIN inventario i ON i.id_item = d.id_item_fk
                WHERE d.id_solicitud_fk = ?'
            );

            $st->bind_param('i', $row['id_solicitud']);
            $st->execute();

            $row['detalle'] = $st->get_result()->fetch_all(MYSQLI_ASSOC);
        }

        unset($row);

        resp(true, 'Solicitudes', $rows);
    }

    // CREAR SOLICITUD
    if ($op === 'solicitudNueva') {

        rol([2]);

        $wh = (int) ($_POST['bodega'] ?? 0);
        $just = trim($_POST['justificacion'] ?? '');
        $date = $_POST['fecha'] ?? '';
        $items = $_POST['items'] ?? [];

        if (!$wh || strlen($just) < 5 || !is_array($items) || !count($items)) {
            resp(false, 'Completa bodega, motivo y agrega al menos un artículo.');
        }

        $check = $db->prepare(
            'SELECT id_bodega
            FROM bodegas
            WHERE id_bodega = ?
            AND activo = 1'
        );

        $check->bind_param('i', $wh);
        $check->execute();

        if (!$check->get_result()->fetch_assoc()) {
            resp(false, 'La bodega seleccionada no es válida.');
        }

        $db->begin_transaction();

        $st = $db->prepare(
            "INSERT INTO solicitudes
            (codigo, id_usuario_fk, id_bodega_fk, justificacion, fecha_requerida)
            VALUES (NULL, ?, ?, ?, NULLIF(?, ''))"
        );

        $st->bind_param('iiss', $uid, $wh, $just, $date);
        $st->execute();

        $sid = $st->insert_id;
        $code = 'SOL-' . str_pad((string) $sid, 5, '0', STR_PAD_LEFT);

        $up = $db->prepare(
            'UPDATE solicitudes
            SET codigo = ?
            WHERE id_solicitud = ?'
        );

        $up->bind_param('si', $code, $sid);
        $up->execute();

        $det = $db->prepare(
            'INSERT INTO solicitud_detalles
            (id_solicitud_fk, id_item_fk, cantidad)
            VALUES (?, ?, ?)'
        );

        $count = 0;

        foreach ($items as $it) {

            $id = (int) ($it['id'] ?? 0);
            $qty = (float) ($it['cantidad'] ?? 0);

            if ($id <= 0 || $qty <= 0) {
                continue;
            }

            $chk = $db->prepare(
                'SELECT id_item
                FROM inventario
                WHERE id_item = ?
                AND activo = 1
                AND id_bodega_fk = ?'
            );

            $chk->bind_param('ii', $id, $wh);
            $chk->execute();

            if (!$chk->get_result()->fetch_assoc()) {
                continue;
            }

            $det->bind_param('iid', $sid, $id, $qty);
            $det->execute();

            $count++;
        }

        if (!$count) {
            $db->rollback();
            resp(false, 'No se agregaron artículos válidos para esa bodega.');
        }

        $db->commit();

        // Avisar a los encargados de la bodega seleccionada.
        $destinos = $db->prepare(
            'SELECT id_usuario FROM usuarios
             WHERE activo = 1 AND id_rol_fk = 4 AND id_bodega_fk = ?'
        );
        $destinos->bind_param('i', $wh);
        $destinos->execute();
        $encargados = $destinos->get_result()->fetch_all(MYSQLI_ASSOC);

        foreach ($encargados as $encargado) {
            notificar(
                $db,
                (int) $encargado['id_usuario'],
                'Nuevo pedido pendiente',
                'El instructor ' . $_SESSION['nombre'] . ' envió el pedido ' . $code . '. Debes aceptarlo o rechazarlo.',
                $sid
            );
        }

        // El administrador recibe copia para supervisar.
        $admins = $db->query(
            'SELECT id_usuario FROM usuarios WHERE activo = 1 AND id_rol_fk = 1'
        )->fetch_all(MYSQLI_ASSOC);
        foreach ($admins as $admin) {
            notificar(
                $db,
                (int) $admin['id_usuario'],
                'Nuevo pedido registrado',
                'Se creó el pedido ' . $code . ' para la bodega seleccionada.',
                $sid
            );
        }

        resp(true, 'Solicitud enviada: ' . $code, [
            'codigo' => $code
        ]);
    }

    // REGISTRAR ARTÍCULO EN INVENTARIO
    if ($op === 'crearItem') {

        rol([1, 4]);

        $name = trim($_POST['nombre'] ?? '');
        $type = $_POST['tipo'] ?? 'Insumo';
        $cat = trim($_POST['categoria'] ?? '');
        $unit = trim($_POST['unidad'] ?? 'unidad');
        $stock = (float) ($_POST['stock'] ?? 0);
        $min = (float) ($_POST['minimo'] ?? 0);
        $wh = (int) ($_POST['bodega'] ?? 0);
        $code = trim($_POST['codigo'] ?? '');
        $loc = trim($_POST['ubicacion'] ?? '');
        $expiry = trim($_POST['vencimiento'] ?? '');

        if (
            !$name ||
            !$wh ||
            $stock < 0 ||
            $min < 0 ||
            !in_array($type, ['Insumo', 'Herramienta', 'Concentrado', 'Material', 'Otro'], true)
        ) {
            resp(false, 'Revisa nombre, tipo, bodega y cantidades.');
        }

        $st = $db->prepare(
            "INSERT INTO inventario
            (codigo, nombre, tipo, categoria, unidad, stock, stock_minimo,
            fecha_vencimiento, ubicacion, id_bodega_fk)
            VALUES (NULLIF(?, ''), ?, ?, ?, ?, ?, ?, NULLIF(?, ''), NULLIF(?, ''), ?)"
        );

        $st->bind_param(
            'sssssddssi',
            $code,
            $name,
            $type,
            $cat,
            $unit,
            $stock,
            $min,
            $expiry,
            $loc,
            $wh
        );

        $st->execute();

        if ($stock > 0) {

            $mov = $db->prepare(
                "INSERT INTO movimientos
                (id_item_fk, id_usuario_fk, tipo, cantidad, detalle)
                VALUES (?, ?, 'Entrada', ?, 'Registro inicial')"
            );

            $itemid = $st->insert_id;

            $mov->bind_param('iid', $itemid, $uid, $stock);
            $mov->execute();
        }

        resp(true, 'Artículo registrado.');
    }

    // APROBAR O RECHAZAR SOLICITUD
    if ($op === 'decisionSolicitud') {

        rol([1, 4]);

        $sid = (int) ($_POST['id'] ?? 0);
        $decision = $_POST['decision'] ?? '';
        $obs = trim($_POST['observacion'] ?? '');

        if (!$sid || !in_array($decision, ['Aprobada', 'Rechazada'], true)) {
            resp(false, 'Datos inválidos.');
        }

        $db->begin_transaction();

        $s = $db->prepare(
            'SELECT id_usuario_fk, id_bodega_fk, estado
            FROM solicitudes
            WHERE id_solicitud = ?
            FOR UPDATE'
        );

        $s->bind_param('i', $sid);
        $s->execute();

        $req = $s->get_result()->fetch_assoc();

        if (!$req || !in_array($req['estado'], ['Pendiente', 'En revisión'], true)) {
            $db->rollback();
            resp(false, 'Solicitud inexistente o ya revisada.');
        }

        if ($role === 4) {
            $asig = $db->prepare(
                'SELECT id_bodega_fk FROM usuarios WHERE id_usuario = ? AND activo = 1'
            );
            $asig->bind_param('i', $uid);
            $asig->execute();
            $miBodega = $asig->get_result()->fetch_assoc();
            if (!$miBodega || (int)$miBodega['id_bodega_fk'] !== (int)$req['id_bodega_fk']) {
                $db->rollback();
                resp(false, 'No puedes revisar pedidos de otra bodega.');
            }
        }


        resp(true, 'Solicitud ' . $decision . ' y notificación enviada.');
    }

    // REGISTRAR ENTREGA DE SOLICITUD
    if ($op === 'entregarSolicitud') {

        rol([1, 4]);

        $sid = (int) ($_POST['id'] ?? 0);

        $db->begin_transaction();

        $s = $db->prepare(
            'SELECT estado, id_bodega_fk
            FROM solicitudes
            WHERE id_solicitud = ?
            FOR UPDATE'
        );

        $s->bind_param('i', $sid);
        $s->execute();

        $row = $s->get_result()->fetch_assoc();

        if (!$row || $row['estado'] !== 'Aprobada') {
            $db->rollback();
            resp(false, 'Solo se pueden entregar solicitudes aprobadas.');
        }

        if ($role === 4) {
            $asig = $db->prepare(
                'SELECT id_bodega_fk FROM usuarios WHERE id_usuario = ? AND activo = 1'
            );
            $asig->bind_param('i', $uid);
            $asig->execute();
            $miBodega = $asig->get_result()->fetch_assoc();
            if (!$miBodega || (int)$miBodega['id_bodega_fk'] !== (int)$row['id_bodega_fk']) {
                $db->rollback();
                resp(false, 'No puedes entregar pedidos de otra bodega.');
            }
        }

        $d = $db->prepare(
            'SELECT
                sd.id_item_fk,
                sd.cantidad_autorizada,
                sd.cantidad,
                i.stock,
                i.stock_reservado,
                i.nombre
            FROM solicitud_detalles sd
            JOIN inventario i ON i.id_item = sd.id_item_fk
            WHERE sd.id_solicitud_fk = ?
            FOR UPDATE'
        );

        $d->bind_param('i', $sid);
        $d->execute();

        $lines = $d->get_result()->fetch_all(MYSQLI_ASSOC);

        foreach ($lines as $ln) {

            $qty = (float) ($ln['cantidad_autorizada'] ?? 0);

            if ($qty <= 0) {
                $qty = (float) $ln['cantidad'];
            }

            if ($qty > (float) $ln['stock'] || $qty > (float) $ln['stock_reservado']) {
                $db->rollback();
                resp(false, 'Stock reservado insuficiente para entregar: ' . $ln['nombre']);
            }

            $upd = $db->prepare(
                'UPDATE inventario
                SET stock = stock - ?,
                    stock_reservado = stock_reservado - ?
                WHERE id_item = ?'
            );

            $upd->bind_param('ddi', $qty, $qty, $ln['id_item_fk']);
            $upd->execute();

            $mov = $db->prepare(
                "INSERT INTO movimientos
                (id_item_fk, id_usuario_fk, tipo, cantidad, detalle)
                VALUES (?, ?, 'Salida', ?, ?)"
            );

            $detail = 'Entrega de solicitud SOL-' . str_pad((string) $sid, 5, '0', STR_PAD_LEFT);

            $mov->bind_param('iids', $ln['id_item_fk'], $uid, $qty, $detail);
            $mov->execute();
        }

        $u = $db->prepare(
            "UPDATE solicitudes
            SET estado = 'Entregada',
                id_usuario_entrega_fk = ?,
                fecha_entrega = NOW(),
                fecha_actualizacion = NOW()
            WHERE id_solicitud = ?"
        );

        $u->bind_param('ii', $uid, $sid);
        $u->execute();

        $db->commit();

        $owner = $db->prepare(
            'SELECT id_usuario_fk
            FROM solicitudes
            WHERE id_solicitud = ?'
        );

        $owner->bind_param('i', $sid);
        $owner->execute();

        $usr = $owner->get_result()->fetch_assoc();

        notificar(
            $db,
            (int) $usr['id_usuario_fk'],
            'Solicitud entregada',
            'Tu solicitud SOL-' . str_pad((string) $sid, 5, '0', STR_PAD_LEFT) .
            ' fue entregada y el inventario actualizado.',
            $sid
        );

        resp(true, 'Entrega registrada, stock actualizado y notificación enviada.');
    }

    // REGISTRAR ENTRADA DE STOCK
    if ($op === 'entradaStock') {

        rol([1, 4]);

        $id = (int) ($_POST['id'] ?? 0);
        $qty = (float) ($_POST['cantidad'] ?? 0);
        $desc = trim($_POST['detalle'] ?? 'Entrada de stock');

        if (!$id || $qty <= 0) {
            resp(false, 'Cantidad inválida.');
        }

        $db->begin_transaction();

        $up = $db->prepare(
            'UPDATE inventario
            SET stock = stock + ?
            WHERE id_item = ?
            AND activo = 1'
        );

        $up->bind_param('di', $qty, $id);
        $up->execute();

        if (!$up->affected_rows) {
            $db->rollback();
            resp(false, 'Artículo no encontrado.');
        }

        $m = $db->prepare(
            "INSERT INTO movimientos
            (id_item_fk, id_usuario_fk, tipo, cantidad, detalle)
            VALUES (?, ?, 'Entrada', ?, ?)"
        );

        $m->bind_param('iids', $id, $uid, $qty, $desc);
        $m->execute();

        $db->commit();

        resp(true, 'Entrada de stock registrada.');
    }


    // CONSULTAR MOVIMIENTOS
    if ($op === 'movimientos') {

        rol([1, 4]);

        $rows = $db->query(
            'SELECT
                m.*,
                i.nombre AS item,
                i.codigo,
                u.nombre AS usuario,
                u.apellido
            FROM movimientos m
            JOIN inventario i ON i.id_item = m.id_item_fk
            JOIN usuarios u ON u.id_usuario = m.id_usuario_fk
            ORDER BY m.id_movimiento DESC
            LIMIT 100'
        )->fetch_all(MYSQLI_ASSOC);

        resp(true, 'Movimientos', $rows);
    }


    // ==================== MÓDULO DE PRODUCCIÓN ====================

    // CONSULTAR ARTÍCULOS DISPONIBLES PARA RECETAS
    if ($op === 'catalogosProduccion') {

        rol([1, 4]);

        $rows = $db->query(
            'SELECT id_item, codigo, nombre, tipo, unidad, stock,
                    stock_reservado, (stock - stock_reservado) AS stock_disponible,
                    id_bodega_fk
             FROM inventario
             WHERE activo = 1
             ORDER BY nombre'
        )->fetch_all(MYSQLI_ASSOC);

        resp(true, 'Artículos para producción', $rows);
    }

    // LISTAR RECETAS Y SUS INGREDIENTES
    if ($op === 'listarRecetas') {

        rol([1, 4]);

        $recetas = $db->query(
            'SELECT r.id_receta, r.id_producto_fk, r.nombre, r.descripcion,
                    r.activo, i.nombre AS producto, i.unidad,
                    i.id_bodega_fk, b.nombre AS bodega
             FROM recetas r
             JOIN inventario i ON i.id_item = r.id_producto_fk
             LEFT JOIN bodegas b ON b.id_bodega = i.id_bodega_fk
             WHERE r.activo = 1
             ORDER BY r.nombre'
        )->fetch_all(MYSQLI_ASSOC);

        foreach ($recetas as &$receta) {
            $st = $db->prepare(
                'SELECT rd.id_detalle, rd.id_insumo_fk, rd.cantidad,
                        i.nombre AS insumo, i.unidad,
                        i.stock, i.stock_reservado,
                        (i.stock - i.stock_reservado) AS stock_disponible
                 FROM receta_detalles rd
                 JOIN inventario i ON i.id_item = rd.id_insumo_fk
                 WHERE rd.id_receta_fk = ?
                 ORDER BY i.nombre'
            );
            $st->bind_param('i', $receta['id_receta']);
            $st->execute();
            $receta['ingredientes'] = $st->get_result()->fetch_all(MYSQLI_ASSOC);
        }
        unset($receta);

        resp(true, 'Recetas', $recetas);
    }

    // CREAR O ACTUALIZAR RECETA
    if ($op === 'guardarReceta') {

        rol([1, 4]);

        $idReceta = (int) ($_POST['id_receta'] ?? 0);
        $producto = (int) ($_POST['producto'] ?? 0);
        $nombre = trim($_POST['nombre'] ?? '');
        $descripcion = trim($_POST['descripcion'] ?? '');
        $ingredientes = $_POST['ingredientes'] ?? [];

        if ($producto <= 0 || $nombre === '' || !is_array($ingredientes) || !count($ingredientes)) {
            resp(false, 'Completa el producto, nombre y agrega al menos un ingrediente.');
        }

        $db->begin_transaction();

        $checkProducto = $db->prepare(
            'SELECT id_item FROM inventario
             WHERE id_item = ? AND activo = 1'
        );
        $checkProducto->bind_param('i', $producto);
        $checkProducto->execute();

        if (!$checkProducto->get_result()->fetch_assoc()) {
            $db->rollback();
            resp(false, 'El producto seleccionado no existe o está inactivo.');
        }

        if ($idReceta > 0) {
            $checkReceta = $db->prepare(
                'SELECT id_receta FROM recetas WHERE id_receta = ? AND activo = 1'
            );
            $checkReceta->bind_param('i', $idReceta);
            $checkReceta->execute();

            if (!$checkReceta->get_result()->fetch_assoc()) {
                $db->rollback();
                resp(false, 'La receta que intentas modificar no existe.');
            }

            $up = $db->prepare(
                'UPDATE recetas SET id_producto_fk = ?, nombre = ?, descripcion = ?
                 WHERE id_receta = ?'
            );
            $up->bind_param('issi', $producto, $nombre, $descripcion, $idReceta);
            $up->execute();

            $del = $db->prepare('DELETE FROM receta_detalles WHERE id_receta_fk = ?');
            $del->bind_param('i', $idReceta);
            $del->execute();
        } else {
            $ins = $db->prepare(
                'INSERT INTO recetas(id_producto_fk, nombre, descripcion)
                 VALUES(?, ?, NULLIF(?, \'\'))'
            );
            $ins->bind_param('iss', $producto, $nombre, $descripcion);
            $ins->execute();
            $idReceta = $ins->insert_id;
        }

        $detalle = $db->prepare(
            'INSERT INTO receta_detalles(id_receta_fk, id_insumo_fk, cantidad)
             VALUES(?, ?, ?)'
        );

        $vistos = [];
        $cantidadValida = 0;

        foreach ($ingredientes as $it) {
            $idInsumo = (int) ($it['id'] ?? 0);
            $cantidad = (float) ($it['cantidad'] ?? 0);

            if ($idInsumo <= 0 || $cantidad <= 0 || $idInsumo === $producto || isset($vistos[$idInsumo])) {
                continue;
            }

            $checkInsumo = $db->prepare(
                'SELECT id_item FROM inventario
                 WHERE id_item = ? AND activo = 1'
            );
            $checkInsumo->bind_param('i', $idInsumo);
            $checkInsumo->execute();

            if (!$checkInsumo->get_result()->fetch_assoc()) {
                continue;
            }

            $detalle->bind_param('iid', $idReceta, $idInsumo, $cantidad);
            $detalle->execute();
            $vistos[$idInsumo] = true;
            $cantidadValida++;
        }

        if (!$cantidadValida) {
            $db->rollback();
            resp(false, 'Agrega ingredientes válidos con cantidades mayores que cero.');
        }

        $db->commit();
        resp(true, $idReceta > 0 ? 'Receta guardada correctamente.' : 'Receta creada correctamente.', [
            'id_receta' => $idReceta
        ]);
    }

    // DESACTIVAR RECETA
    if ($op === 'eliminarReceta') {

        rol([1, 4]);

        $idReceta = (int) ($_POST['id_receta'] ?? 0);
        if ($idReceta <= 0) {
            resp(false, 'Receta no válida.');
        }

        $st = $db->prepare('UPDATE recetas SET activo = 0 WHERE id_receta = ?');
        $st->bind_param('i', $idReceta);
        $st->execute();

        if (!$st->affected_rows) {
            resp(false, 'No se encontró la receta o ya estaba desactivada.');
        }

        resp(true, 'Receta desactivada correctamente.');
    }

    // REGISTRAR PRODUCCIÓN Y ACTUALIZAR INVENTARIO
    if ($op === 'registrarProduccion') {

        rol([1, 4]);

        $idReceta = (int) ($_POST['id_receta'] ?? 0);
        $cantidadProducida = (float) ($_POST['cantidad'] ?? 0);
        $observacion = trim($_POST['observacion'] ?? '');

        if ($idReceta <= 0 || $cantidadProducida <= 0) {
            resp(false, 'Selecciona una receta e indica una cantidad producida mayor que cero.');
        }

        $db->begin_transaction();

        $st = $db->prepare(
            'SELECT r.id_receta, r.nombre AS receta, r.id_producto_fk,
                    i.nombre AS producto, i.stock, i.id_bodega_fk
             FROM recetas r
             JOIN inventario i ON i.id_item = r.id_producto_fk
             WHERE r.id_receta = ? AND r.activo = 1 AND i.activo = 1
             FOR UPDATE'
        );
        $st->bind_param('i', $idReceta);
        $st->execute();
        $receta = $st->get_result()->fetch_assoc();

        if (!$receta) {
            $db->rollback();
            resp(false, 'La receta no existe o está inactiva.');
        }

        $det = $db->prepare(
            'SELECT rd.id_insumo_fk, rd.cantidad, i.nombre,
                    i.stock, i.stock_reservado, i.activo
             FROM receta_detalles rd
             JOIN inventario i ON i.id_item = rd.id_insumo_fk
             WHERE rd.id_receta_fk = ?
             FOR UPDATE'
        );
        $det->bind_param('i', $idReceta);
        $det->execute();
        $ingredientes = $det->get_result()->fetch_all(MYSQLI_ASSOC);

        if (!$ingredientes) {
            $db->rollback();
            resp(false, 'La receta no tiene ingredientes registrados.');
        }

        // La cantidad de cada ingrediente en la receta corresponde a una unidad del producto.
        foreach ($ingredientes as $it) {
            $necesario = (float) $it['cantidad'] * $cantidadProducida;
            $disponible = (float) $it['stock'] - (float) $it['stock_reservado'];

            if (!(bool) $it['activo'] || $necesario > $disponible) {
                $db->rollback();
                resp(false, 'Stock insuficiente de ' . $it['nombre'] .
                    '. Necesitas ' . $necesario . ' y tienes ' . $disponible . ' disponibles.');
            }
        }

        $insertProd = $db->prepare(
            'INSERT INTO producciones
             (id_receta_fk, id_usuario_fk, cantidad_producida, observacion)
             VALUES (?, ?, ?, NULLIF(?, \'\'))'
        );
        $insertProd->bind_param('iids', $idReceta, $uid, $cantidadProducida, $observacion);
        $insertProd->execute();
        $idProduccion = $insertProd->insert_id;

        foreach ($ingredientes as $it) {
            $idInsumo = (int) $it['id_insumo_fk'];
            $necesario = (float) $it['cantidad'] * $cantidadProducida;

            $upInsumo = $db->prepare(
                'UPDATE inventario SET stock = stock - ? WHERE id_item = ?'
            );
            $upInsumo->bind_param('di', $necesario, $idInsumo);
            $upInsumo->execute();

            $movSalida = $db->prepare(
                "INSERT INTO movimientos(id_item_fk, id_usuario_fk, tipo, cantidad, detalle)
                 VALUES(?, ?, 'Salida', ?, ?)"
            );
            $detalleSalida = 'Consumo para producción #' . $idProduccion .
                ' - ' . $receta['producto'];
            $movSalida->bind_param('iids', $idInsumo, $uid, $necesario, $detalleSalida);
            $movSalida->execute();
        }

        $idProducto = (int) $receta['id_producto_fk'];
        $upProducto = $db->prepare(
            'UPDATE inventario SET stock = stock + ? WHERE id_item = ? AND activo = 1'
        );
        $upProducto->bind_param('di', $cantidadProducida, $idProducto);
        $upProducto->execute();

        $movEntrada = $db->prepare(
            "INSERT INTO movimientos(id_item_fk, id_usuario_fk, tipo, cantidad, detalle)
             VALUES(?, ?, 'Entrada', ?, ?)"
        );
        $detalleEntrada = 'Producto terminado de producción #' . $idProduccion;
        $movEntrada->bind_param('iids', $idProducto, $uid, $cantidadProducida, $detalleEntrada);
        $movEntrada->execute();

        $db->commit();

        resp(true, 'Producción registrada. Se descontaron los ingredientes y se agregó el producto al inventario.', [
            'id_produccion' => $idProduccion,
            'producto' => $receta['producto'],
            'cantidad_producida' => $cantidadProducida
        ]);
    }

    // HISTORIAL DE PRODUCCIONES
    if ($op === 'listarProducciones') {

        rol([1, 4]);

        $rows = $db->query(
            'SELECT p.id_produccion, p.cantidad_producida, p.observacion,
                    p.fecha_produccion, r.nombre AS receta,
                    i.nombre AS producto, i.unidad,
                    u.nombre AS usuario, u.apellido
             FROM producciones p
             JOIN recetas r ON r.id_receta = p.id_receta_fk
             JOIN inventario i ON i.id_item = r.id_producto_fk
             JOIN usuarios u ON u.id_usuario = p.id_usuario_fk
             ORDER BY p.id_produccion DESC
             LIMIT 200'
        )->fetch_all(MYSQLI_ASSOC);

        resp(true, 'Historial de producciones', $rows);
    }

    // OPERACIÓN NO RECONOCIDA
    resp(false, 'Operación no reconocida.');

} catch (Throwable $e) {

    if (isset($db)) {
        try {
            $db->rollback();
        } catch (Throwable $x) {
            // No hay una transacción activa.
        }
    }

    resp(false, 'Error al procesar la operación. Revisa los datos e intenta de nuevo.');
}
