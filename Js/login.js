$(function () {

  // FORMULARIO DE INICIO DE SESIÓN
  $('#loginForm').on('submit', function (e) {

    e.preventDefault();

    // Deshabilitar botón mientras se valida
    const $btn = $(this)
      .find('button')
      .prop('disabled', true)
      .text('Validando…');

    // ENVÍO DE DATOS AL SERVIDOR

    $.post(
      'php/Api.php',
      $(this).serialize() + '&op=login',

      function (r) {

        // Inicio de sesión correcto
        if (r.ok) {

          $('#loginMsg').html(
            '<div class="alert alert-success">Acceso correcto, ingresando…</div>'
          );

          // Redireccionar al panel principal
          setTimeout(() => location.href = 'php/Inicio.php', 250);

        } else {
          // Mostrar mensaje de error
          $('#loginMsg').html(
            '<div class="alert alert-danger">' + r.mensaje + '</div>'
          );
        }
      },
      'json'
    )

    // MANEJO DE ERRORES DE CONEXIÓN

    .fail(() => {

      $('#loginMsg').html(
        '<div class="alert alert-danger">No se pudo conectar con el servidor.</div>'
      );

    })

    //RESTABLECER EL BOTÓN
    .always(() => {
      $btn
        .prop('disabled', false)
        .text('Ingresar al sistema →');
    });
  });
});