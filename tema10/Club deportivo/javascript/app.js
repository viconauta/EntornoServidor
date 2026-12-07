document.addEventListener('DOMContentLoaded', function () {
    const formulariosBorrado = document.querySelectorAll('.js-confirmar-borrado');
    formulariosBorrado.forEach(function (formulario) {
        formulario.addEventListener('submit', function (evento) {
            if (!window.confirm('¿Seguro que deseas cancelar y eliminar esta cita futura?')) {
                evento.preventDefault();
            }
        });
    });

    const selectCriterio = document.getElementById('criterio-cita');
    const inputValor = document.getElementById('valor-cita');
    if (selectCriterio && inputValor) {
        selectCriterio.addEventListener('change', function () {
            inputValor.type = (selectCriterio.value === 'fecha') ? 'date' : 'text';
            inputValor.value = '';
        });
    }
});
