<?php 

namespace Controllers;

use MVC\Router;
use Model\Proyecto;
use Model\Usuario;

class DashboardController{
    public static function index(Router $router){

        // Iniciar la sesión
        session_start();
        isAuth();

        $id = $_SESSION['id'];

        $proyectos = Proyecto::belongsTo('propietarioId', $id);

        $router->render('dashboard/index', [
            'titulo' => 'Proyectos',
            'proyectos' => $proyectos
        ]);
    }

    public static function crear_proyecto(Router $router){
        session_start();
        isAuth();
        $alertas = [];

            if($_SERVER['REQUEST_METHOD'] === 'POST'){
                $proyecto = new Proyecto($_POST);

                // Validación
                $alertas = $proyecto->validarProyecto();

                if(empty($alertas)){
                    // Generar una URL Unica
                    $hash = md5(uniqid());
                    $proyecto->url = $hash;

                    // Almacenar el Id del propietario
                    $proyecto->propietarioId = $_SESSION['id'];

                    // Guardar el Proyecto
                    $proyecto->guardar();

                    // Redireccionar
                    header('Location: /proyecto?id=' . $proyecto->url);
                }

            }

        $router->render('dashboard/crear-proyecto', [
            'alertas' => $alertas,
            'titulo' => 'Crear Proyecto'
        ]);
    }

    public static function proyecto(Router $router){
        session_start();
        isAuth();

        $token = $_GET['id'];
        if(!$token) header('Location: /dashboard');

        // Revisar que la persona quien visita el Proyecto es quien lo creó
        $proyecto = Proyecto::where('url', $token);

        if($proyecto->propietarioId !== $_SESSION['id']){
            header('Location: /dashboard');
        }


        
        $router->render('dashboard/proyecto', [
            'titulo' => $proyecto->proyecto
        ]);
    }

    public static function perfil(Router $router){
        session_start();
        isAuth();

        $alertas = [];

        $usuario = Usuario::find($_SESSION['id']);

        if($_SERVER['REQUEST_METHOD'] === 'POST'){
            $usuario->sincronizar($_POST);
            $alertas = $usuario->validarPerfil();

            if(empty($alertas)){
                // Verificar que el email cambiado no exista
                $existeUsuario = Usuario::where('email', $usuario->email);

                if($existeUsuario && $existeUsuario->id !== $usuario->id){
                    // Mensaje de error
                    Usuario::setAlerta('error', 'Un Usuario con este Email ya existe');
                } else {
                    // Guardar el Usuario
                    $usuario->guardar();
                    Usuario::setAlerta('exito', 'Datos Actualizados');
                   
                    // Asignar el Nuevo Nombre a la Sesion
                    $_SESSION['nombre'] = $usuario->nombre;
                 }
                }

               
        }

        $alertas = Usuario::getAlertas();

        $router->render('dashboard/perfil', [
            'titulo' => 'Perfil',
            'usuario' =>  $usuario,
            'alertas' => $alertas
        ]);
    }

    public static function cambiar_password(Router $router){
        session_start();
        isAuth();

        $alertas = [];

        if($_SERVER['REQUEST_METHOD'] === 'POST'){
            $usuario = Usuario::find($_SESSION['id']);

            // Sincronizar con los datos del Usuario
            $usuario->sincronizar($_POST);

            $alertas = $usuario->nuevo_password();

            if(empty($alertas)){
                $resultado = $usuario->comprobar_password();

                if($resultado){
                    $usuario->password = $usuario->password_nuevo;

                    // Eliminar propiedades no necesarias
                    unset($usuario->password_actual);
                    unset($usuario->password_nuevo);

                    // Hashear el password
                    $usuario->hashPassword();

                    // Asignar el nuevo password (actualizar)
                    $resultado = $usuario->guardar();

                    if($resultado){
                         Usuario::setAlerta('exito', 'La contraseña Nueva Fue Guardada Correctamente');
                    }

                } else {
                    Usuario::setAlerta('error', 'La contraseña actual es incorrecta');
                }
            }
            
        }

        $alertas = Usuario::getAlertas();

        $router->render('dashboard/cambiar-password', [
            'titulo' => 'Cambiar Contraseña',
            'alertas' => $alertas
        ]);
    }
    
}

