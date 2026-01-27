// Formato IIFE para proteger (hacer privados) archivos de js
// Usado porque las variables se pueden mezclar entre archivos
(function(){

    obtenerTareas();
    let tareas = [];
    let filtradas = [];

    // Boton para mostrar el Modal de Agregar Tarea
    const nuevaTareaBtn = document.querySelector('#agregar-tarea');
    nuevaTareaBtn.addEventListener('click', function() {
        mostrarFormulario(false);
    });

    // Filtros de busqueda
    const filtros = document.querySelectorAll('#filtros input[type="radio"]')
    filtros.forEach( radio => {
        radio.addEventListener('input', filtrarTareas)
    } )

    function filtrarTareas(e){
        const filtro = e.target.value;

        if(filtro !== ''){
            filtradas = tareas.filter(tarea => tarea.estado === filtro)
        } else {
            filtradas = [];
        }

        mostrarTareas();
    }

    async function obtenerTareas(){
        try {
            const id = obtenerProyecto();
            const url = `${location.origin}/api/tareas?id=${id}`;
            const respuesta = await fetch(url);
            const resultado = await respuesta.json();
            
            tareas = resultado.tareas;
            mostrarTareas();

        } catch (error) {
            console.log(error);
        }
    }

    function mostrarTareas(){
        limpiarTareas();
        totalPendientes();
        totalCompletas();

        const arrayTareas = filtradas.length ? filtradas : tareas;

        if(arrayTareas.length === 0){
            const contenedorTareas = document.querySelector('#listado-tareas');

            const textoNoTareas = document.createElement('LI');
            textoNoTareas.textContent = 'No Hay Tareas Aún'
            textoNoTareas.classList.add('no-tareas')

            contenedorTareas.appendChild(textoNoTareas);
        }

        // Si hay Tareas

        const estados = {
            0: 'Pendiente',
            1: 'Completada'
        }
        arrayTareas.forEach(tarea => {
            const contenedorTarea = document.createElement('LI');
            contenedorTarea.dataset.tareaId = tarea.id;
            contenedorTarea.classList.add('tarea');

            const nombreTarea = document.createElement('P');
            nombreTarea.textContent = tarea.nombre;
            nombreTarea.ondblclick = function(){
                mostrarFormulario(true, {...tarea});
            }

            const opcionesDiv = document.createElement('DIV');
            opcionesDiv.classList.add('opciones');

            // Botones
            const btnEstadoTarea = document.createElement('BUTTON');
            btnEstadoTarea.classList.add('estado-tarea');
            btnEstadoTarea.classList.add(`${estados[tarea.estado].toLowerCase()}`);
            btnEstadoTarea.textContent = estados[tarea.estado];
            btnEstadoTarea.dataset.estadoTarea = tarea.estado;
            btnEstadoTarea.ondblclick = function(){
                cambiarEstadoTarea({...tarea});
            }

            const btnEliminarTarea = document.createElement('BUTTON');
            btnEliminarTarea.classList.add('eliminar-tarea');
            btnEliminarTarea.dataset.idTarea = tarea.id;
            btnEliminarTarea.textContent = 'Eliminar Tarea';
            btnEliminarTarea.onclick = function(){
                confirmarEliminarTarea({...tarea});
            }

            opcionesDiv.appendChild(btnEstadoTarea);
            opcionesDiv.appendChild(btnEliminarTarea);

            contenedorTarea.appendChild(nombreTarea);
            contenedorTarea.appendChild(opcionesDiv);

            const listadoTareas = document.querySelector('#listado-tareas');
            listadoTareas.appendChild(contenedorTarea);

        })
    }

    function totalPendientes(){
        // Contar tareas pendientes con filter
        const totalPendientes = tareas.filter(tarea => tarea.estado === "0")
        const pendientesRadio = document.querySelector('#pendientes');

        if(totalPendientes.length === 0){
            pendientesRadio.disabled = true;
        } else {
            pendientesRadio.disabled = false;
        }
    }

    function totalCompletas(){
        // Contar tareas completadas con filter
        const totalCompletas = tareas.filter(tarea => tarea.estado === "1")
        const completasRadio = document.querySelector('#completadas');

        if(totalCompletas.length === 0){
            completasRadio.disabled = true;
        } else {
            completasRadio.disabled = false;
        }
    }

    function mostrarFormulario(editar = false, tarea = {}){
        console.log(tarea)
        modal = document.createElement('DIV');
        modal.classList.add('modal');
        modal.innerHTML = `
          <form class="formulario nueva-tarea">
              <legend>${editar ? 'Editar Tarea' : 'Añade una Nueva Tarea'}</legend>

             <div class="campo">
                 <label>Tarea</label>
                 <input 
                     type="text"
                     name="tarea"
                     placeholder="${editar ? 'Edita Tu Tarea' : 'Añadir Tarea al Proyecto Actual'}"
                     id="tarea"
                     value="${tarea.nombre ? tarea.nombre : ''}"
                     >
             </div>

             <div class="opciones">
                 <input 
                    type="submit"
                    class="submit-nueva-tarea"
                    value="${tarea.nombre ? 'Guardar Cambio' : 'Añadir Tarea'}" />

                 <button type="button" class="cerrar-modal">Cancelar</button>
             </div>
          
          </form>
        `;

        /*** Importante:
         * JavaScript trabaja de un método particular
         * Funciona siguiendo el proceso Stack (pila), Heap (Montículo), Queue (Cola)
         * En el siguiente código no hemos seleccionado directamente el elemento 'cerrar-modal'
         * Esto es porque estos elementos y el modal fueron creados en este mismo archivo
         * Siguiendo la forma en que trabaja JavaScript, ciertas partes de su código se ejecutarán primero
         * Las funciones se ejecutan junto al stack, que es lo primero que llama JS, después los objetos
         * En este caso el innerHTML se agrupa a un orden sin estructura (Heap)
         * Y por esa razón no existen aún los elementos del modal al ejecutarse las funciones
         * Es por eso que se trabaja con el elemento 'modal' directamente y con if en sus elementos siguientes
         * Para que en su proceso de 'loop de eventos' los encuentre y les asigne un evento
         * La razon por la que el 'formulario' lo pudimos seleccionar sin problema
         * Es porque se encuentra dentro de un setTimeOut, el cual se ejecuta como mensaje en cola, cuando todo lo demás ya está listo 
         *  ***/

        setTimeout(() => {
            const formulario = document.querySelector('.formulario')
            formulario.classList.add('animar');
        }, 0);

        // const btnCerrarModal = document.querySelector('.cerrar-modal'); No encontrará nada

        modal.addEventListener('click', function(e){
            e.preventDefault();
            
            if(e.target.classList.contains('cerrar-modal')){
                const formulario = document.querySelector('.formulario')
                formulario.classList.add('cerrar');
                setTimeout(() => {
                    modal.remove();
                }, 500);
            } 

            if(e.target.classList.contains('submit-nueva-tarea')){
                const nombreTarea = document.querySelector('#tarea').value.trim();

                 if(nombreTarea === ''){
                   // Mostrar Alerta de Error
                   mostrarAlerta('No has Introducido ningún nombre para tu tarea', 
                   'error', document.querySelector('.formulario legend'));
                   return
                 }

                 if(editar){
                    tarea.nombre = nombreTarea;
                    actualizarTarea(tarea);
                 } else{
                    agregarTarea(nombreTarea);
                 }
            }

        })

        document.querySelector('.dashboard').appendChild(modal)
    }

    

    // Muestra un Mensaje en la interfaz
    function mostrarAlerta(mensaje, tipo, referencia){
        // Previene la creación de múltiples alertas
        const alertaPrevia = document.querySelector('.alerta')
        if(alertaPrevia){
            alertaPrevia.remove();
        }

        const alerta = document.createElement('DIV');
        alerta.classList.add('alerta', tipo);
        alerta.textContent = mensaje;

        // Inserta la alerta entre el legend y el campo
        referencia.parentElement.insertBefore(alerta, referencia.nextElementSibling)

        // Eliminar Alerta depués de 5 segundos
        setTimeout(() => {
            alerta.remove();
        }, 5000);
    }

    // Consultar el Servidor para crear una tarea al proyecto actual
    async function agregarTarea(tarea){
        // Construir la peticion
        const datos = new FormData();
        datos.append('nombre', tarea);
        datos.append('proyectoId', obtenerProyecto());

        try {
            const url = '/api/tarea';
            const respuesta = await fetch(url, {
                method: 'POST',
                body: datos
            });

            const resultado = await respuesta.json();

            mostrarAlerta(resultado.mensaje, resultado.tipo, document.querySelector('.formulario legend'));
           
            if(resultado.tipo === 'exito'){
                const modal = document.querySelector('.modal');
                setTimeout(() => {
                    modal.remove();
                }, 3000);

                // Agregar el objeto de tarea al global de tareas
                const tareaObj = {
                    id: String(resultado.id),
                    nombre: tarea,
                    estado: "0",
                    proyectoId: resultado.proyectoId
                }

                tareas = [...tareas, tareaObj];
                mostrarTareas();
            }

        } catch (error) {
            console.log(error);
        }
    }

    function cambiarEstadoTarea(tarea){
        const nuevoEstado = tarea.estado === "1" ? "0" : "1";
        tarea.estado = nuevoEstado;
        actualizarTarea(tarea);

    }

    async function actualizarTarea(tarea){
        const { estado, id, nombre, proyectoId } = tarea;
        const datos = new FormData();
        datos.append('id', id);
        datos.append('nombre', nombre);
        datos.append('estado', estado);
        datos.append('proyectoId', obtenerProyecto());

        try {
            const url = '/api/tarea/actualizar'

            const respuesta = await fetch(url, {
                method: 'POST',
                body: datos
            })
            const resultado = await respuesta.json();

            const modal = document.querySelector('.modal')

             if(resultado.respuesta.tipo === 'exito'){
                if(modal){
                    Swal.fire(
                    'Actualizado',
                    resultado.respuesta.mensaje,
                    'success'
                )
                    modal.remove();
                } 

                tareas = tareas.map(tareaMemoria => {
                    if(tareaMemoria.id === id){
                        tareaMemoria.estado = estado;
                        tareaMemoria.nombre = nombre;
                    }

                    return tareaMemoria;
                });

                mostrarTareas();
            }
        } catch (error) {
            console.log(error)
        }
    }

    function confirmarEliminarTarea(tarea){
        Swal.fire({
        title: "¿Eliminar Tarea?",
        showCancelButton: true,
        confirmButtonText: "Confirmar",
        cancelButtonText: 'Cancelar'
    }).then((result) => {
          if (result.isConfirmed) {
              eliminarTarea(tarea);
          } 
        });
    }

    async function eliminarTarea(tarea) {
        const { estado, id, nombre } = tarea;
        const datos = new FormData();
        datos.append('id', id);
        datos.append('nombre', nombre);
        datos.append('estado', estado);
        datos.append('proyectoId', obtenerProyecto());;
        
        try {
            const url = '/api/tarea/eliminar';
            const respuesta = await fetch(url, {
                method: 'POST',
                body: datos
            });

            const resultado = await respuesta.json();
            if(resultado.resultado){
                // mostrarAlerta(
                //     resultado.mensaje,
                //     resultado.tipo,
                //     document.querySelector('.contenedor-nueva-tarea')
                // );

                Swal.fire('Eliminado', resultado.mensaje, 'success');

                tareas = tareas.filter( tareaMemoria => tareaMemoria.id !== tarea.id);
                mostrarTareas();
            }
        } catch (error) {
            
        }
    }

    function obtenerProyecto(){
        // Obtener ID (URL) del Proyecto
        const proyectoParams = new URLSearchParams(window.location.search);
        const proyecto = Object.fromEntries(proyectoParams.entries());
        return proyecto.id;
    }

    function limpiarTareas(){
        const listadoTareas = document.querySelector('#listado-tareas');

        while(listadoTareas.firstChild){
            listadoTareas.removeChild(listadoTareas.firstChild);
        }
    }

})();
