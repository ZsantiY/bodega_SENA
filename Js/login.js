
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

    // RESTABLECER EL BOTÓN
    .always(() => {
      $btn
        .prop('disabled', false)
        .text('Ingresar al sistema →');
    });
  });


  // CARGAR BODEGAS EN EL FORMULARIO DE REGISTRO
  $('#registroModal').on('show.bs.modal', function () {

    const $select = $('#registroBodega');

    $select.html('<option value="">Cargando bodegas...</option>');

    $.get(
      'php/Api.php',
      { op: 'bodegasPublicas' },

      function (r) {

        if (r.ok) {

          $select.html('<option value="">Selecciona una bodega</option>');

          $.each(r.datos, function (i, bodega) {

            $select.append(
              $('<option>', {
                value: bodega.id_bodega,
                text: bodega.nombre
              })
            );

          });

        } else {

          $select.html('<option value="">No se pudieron cargar las bodegas</option>');

        }

      },
      'json'
    )

    .fail(function () {

      $select.html('<option value="">Error al cargar las bodegas</option>');

    });

  });


  // FORMULARIO DE REGISTRO
  $('#registroForm').on('submit', function (e) {

    e.preventDefault();

    const $form = $(this);

    const $btn = $form
      .find('button[type="submit"]')
      .prop('disabled', true)
      .text('Registrando…');

    // ENVÍO DE DATOS AL SERVIDOR
    $.post(
      'php/Api.php',
      $form.serialize() + '&op=registro',

      function (r) {

        if (r.ok) {

          $('#registroMsg').html(
            '<div class="alert alert-success">' + r.mensaje + '</div>'
          );

          // Limpiar formulario
          $form[0].reset();

          // Cerrar registro y mostrar mensaje en login
          setTimeout(function () {

            bootstrap.Modal.getOrCreateInstance(
              document.getElementById('registroModal')
            ).hide();

            $('#loginMsg').html(
              '<div class="alert alert-success">Registro completado. Ya puedes iniciar sesión.</div>'
            );

          }, 1200);

        } else {

          $('#registroMsg').html(
            '<div class="alert alert-danger">' + r.mensaje + '</div>'
          );

        }

      },
      'json'
    )

    // MANEJO DE ERRORES DE CONEXIÓN
    .fail(function () {

      $('#registroMsg').html(
        '<div class="alert alert-danger">No se pudo conectar con el servidor.</div>'
      );

    })

    // RESTABLECER BOTÓN
    .always(function () {

      $btn
        .prop('disabled', false)
        .text('Registrarme');

    });

  });

});
