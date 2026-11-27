NEXAGRO - SENA - VERSION 3.0
================================
Se asigna nuevo nombre del proyecto bodegas se presenta: NEXAGRO
El proyecto anterior bodega-agro2 queda separado y no se elimina.


ROLES Y PERMISOS
Administrador:
- Dashboard global, inventario, solicitudes, autorizaciones, entregas y movimientos.
- Crear artículos y consultar todo.
Instructor:
- Crear solicitudes por bodega, agregar artículos/cantidades, justificar, fecha opcional,
  consultar únicamente sus solicitudes.
Coordinador:
- Consultar solicitudes, autorizar o rechazar; puede agregar observación.
Encargado de bodega:
- Consultar inventario, registrar artículos y entradas, consultar movimientos,
  registrar entregas de solicitudes autorizadas y descontar existencias.

FLUJO DE SOLICITUD
Instructor crea solicitud -> Coordinador autoriza/rechaza -> Encargado de bodega entrega
-> el stock se descuenta y el movimiento de salida queda registrado.
El administrador puede supervisar el proceso y también autorizar/entregar.

FUNCIONES PRESENTES EN ESTA VERSIÓN
- Login con contraseña hash.
- Panel según rol.
- Crear solicitudes de instructor.
- Revisión/aprobación/rechazo por Coordinador y Administrador.
- Inventario: búsqueda, alta de artículos, entradas de stock.
- Entregas de solicitudes aprobadas, control básico de stock, registro de movimientos.
- Bodegas de muestra: Vivero, Flores, Ganadería y Construcción.

NOTAS
- Los préstamos con devolución, manejo de lotes/vencimientos, reportes avanzados,
  administración visual de usuarios, traslados, y autorización de cantidades por línea
  quedan.
- Los recursos Bootstrap y jQuery usan CDN, por lo que necesitan conexión a Internet.

ACTUALIZACION DE FLUJO (REVISION 3.0)
- La solicitud crea notificaciones para Administrador y Coordinador.
- Coordinador/Admin reciben avisos en el icono de campana (consulta cada 12 segundos).
- Al aprobar se reserva el stock para evitar que otra solicitud use esas unidades.
- Al entregar, se descuentan las unidades del stock fisico y se liberan reservas.
- Instructor recibe avisos al aprobar/rechazar y al registrar entrega.
- Encargado de bodega recibe aviso cuando hay una solicitud autorizada para preparar.
- En nueva solicitud, el Instructor debe seleccionar bodega y el catalogo muestra articulos de esa bodega con stock disponible.
- Stock fisico, stock reservado y stock disponible se muestran por separado.

VERSIÓN 3.0 - ALERTAS DE INVENTARIO
- Alertas automáticas de stock disponible igual o inferior a 5.
- Alertas de artículos que vencen en 30 días o menos, incluyendo vencidos.
- Alertas dirigidas al encargado asignado a la bodega del artículo.
- Campo opcional de fecha de vencimiento al registrar artículos.
- Las alertas se registran una sola vez mientras el problema siga activo; se reactivan si vuelve a ocurrir.
- Los usuarios demo no administradores no tienen bodega asignada inicialmente. El administrador asigna la bodega desde Gestión de usuarios.


VERSION 3.0 - GESTION DE USUARIOS
El administrador cuenta con el menú Usuarios para registrar personas. El formulario solicita nombre, apellido, correo, contraseña, bodega y rol. Los roles seleccionables son Instructor, Coordinador y Encargado de bodega; Administrador no se puede crear desde este formulario. No se asignan bodegas por defecto a usuarios demo.

GESTION DE USUARIOS (3.0)
- Menú Usuarios visible únicamente para Administrador.
- Formulario: nombre, apellido, correo, contraseña, bodega y rol.
- Se pueden registrar Instructor, Coordinador y Encargado de bodega.
- No se permite crear Administradores desde el formulario.
- Bodega obligatoria para todo usuario creado. No se asigna bodega automáticamente.
- Alertas de inventario y notificaciones de solicitudes aprobadas se envían al encargado asignado a la bodega correspondiente.


NEXAGRO 3.0 - IDENTIDAD Y PERMISOS
- Nombre del proyecto: NEXAGRO. Identidad visual esmeralda inspirada en la propuesta AGROVANT.
- Base de datos: nexagro_db. Archivo: SQL/nexagro_db.sql.
- Se incorporan las tablas permisos y rol_permisos para definir acciones por rol.
- Los controles de acceso de las operaciones principales consultan la relación rol_permisos/permisos en la base de datos.
- Roles: Administrador, Instructor, Coordinador y Encargado de bodega. El formulario no permite crear Administradores.
- Los usuarios no administradores deben registrarse con una bodega asignada; no se asigna ninguna bodega automáticamente.