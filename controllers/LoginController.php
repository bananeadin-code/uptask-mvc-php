<?php 

namespace Controllers;

use Classes\Email;
use Model\Usuario;
use MVC\Router;

class LoginController {
    public static function login(Router $router){
        $alertas = [];

        if($_SERVER['REQUEST_METHOD'] === 'POST'){
            $auth = new Usuario($_POST);

            $alertas = $auth->validarLogin();

            if(empty($alertas)){
                // Verificar que el Usuario exista
                $usuario = Usuario::where('email', $auth->email);

                if(!$usuario || $usuario->confirmado === "0"){
                    Usuario::setAlerta('error', 'El usuario no existe o no está confirmado');
                } else {
                    // El Usuario si existe
                    if( password_verify($_POST['password'], $usuario->password) ){
                        
                        // Iniciar la sesión
                        session_start();
                        $_SESSION['id'] = $usuario->id;
                        $_SESSION['nombre'] = $usuario->nombre;
                        $_SESSION['email'] = $usuario->email;
                        $_SESSION['login'] = true;

                        // Redireccionar
                        header('Location: /dashboard');
                        
                    } else {
                        Usuario::setAlerta('error', 'La Contraseña es Incorrecta');
                    }
                }
                
            }
        }

        $alertas = Usuario::getAlertas();

        // Render a la vista
        $router->render('auth/login',[
            'titulo' => 'Iniciar Sesión',
            'alertas' => $alertas
        ]);
    }

      public static function logout(){
        session_start();
        $_SESSION = [];

        header('Location: /');
    }

     public static function crear(Router $router){
        $alertas = [];
        $usuario = new Usuario;

        if($_SERVER['REQUEST_METHOD'] === 'POST'){
            $usuario->sincronizar($_POST);
            $alertas = $usuario->validarNuevaCuenta();

            if(empty($alertas)){
                $existeUsuario = Usuario::where('email', $usuario->email);
            
                if($existeUsuario){
                Usuario::setAlerta('error', 'El Usuario ya Está Registrado');
                $alertas = Usuario::getAlertas();

                }else{
                    // Hashear el Password
                    $usuario->hashPassword();
                    
                    // Eliminar password2
                    unset($usuario->password2);
                   
                    // Generar el Token
                    $usuario->crearToken();

                    // Crear un Nuevo Usuario
                    $resultado = $usuario->guardar();

                    // Enviar Email
                    $email = new Email($usuario->email, $usuario->nombre, $usuario->token);

                    $email->enviarConfirmacion();

                    if($resultado){
                        header('Location: /mensaje');
                    }
                }

            }
        }

        $router->render('auth/crear',[
            'titulo' => 'Crea tu Cuenta',
            'usuario' => $usuario,
            'alertas' => $alertas
        ]);
    }

    public static function olvide(Router $router){
        $alertas = [];
        if($_SERVER['REQUEST_METHOD'] === 'POST'){
            $usuario = new Usuario($_POST);
            $alertas = $usuario->validarEmail();

            if(empty($alertas)){
                // Buscar el Usuario
                $usuario = Usuario::where('email', $usuario->email);

                if($usuario && $usuario->confirmado === "1"){
                    // Generar un nuevo Token
                    $usuario->crearToken();
                    unset($usuario->password2);

                    // Actualizar el Usuario
                    $usuario->guardar();

                    // Enviar el Email
                    $email = new Email($usuario->email, $usuario->nombre, $usuario->token);
                    $email->enviarInstrucciones();

                    // Imprimir alerta
                    Usuario::setAlerta('exito', 'Te hemos enviado las Intrucciones a tu Email');

                } else {
                    Usuario::setAlerta('error', 'El usuario no existe o no está confirmado');
                }
            }
        }

        $alertas = Usuario::getAlertas();

        $router->render('auth/olvide',[
            'titulo' => 'Olvide mi Contraseña',
            'alertas' => $alertas
        ]);

    }

     public static function reestablecer(Router $router){
        $token = s($_GET['token']);
        $mostrar = true;

        if(!$token) header('Location: /');

        // Identificar el Usuario con el token
        $usuario = Usuario::where('token', $token);

        if(empty($usuario)){
            Usuario::setAlerta('error', 'Token no válido');
            $mostrar = false;
        }
        if($_SERVER['REQUEST_METHOD'] === 'POST'){

            // Añadir el Nuevo Password
            $usuario->sincronizar($_POST);

            //Validar el password
            $usuario->validarPassword();

            if(empty($alertas)){
                // Hashear el nuevo Password
                $usuario->hashPassword();
                unset($usuario->password2);

                // Eliminar el token
                $usuario->token = '';

                // Guardar Usuario
                $resultado = $usuario->guardar();

                // Redireccionar
                if($resultado){
                    header('Location: /');
                }
            }
        }

        $alertas = Usuario::getAlertas();

        $router->render('auth/reestablecer',[
            'titulo' => 'Reestablecer mi Contraseña',
            'alertas' => $alertas,
            'mostrar' => $mostrar
        ]);
    }

     public static function mensaje(Router $router){
        $router->render('auth/mensaje',[
            'titulo' => 'Mensaje'
        ]);
    }

     public static function confirmar(Router $router){
        $token = s($_GET['token']);

        if(!$token) header('Location: /');
           

        // Encontrar al usuario con este token
        $usuario = Usuario::where('token', $token);
        if(empty($usuario)){
            Usuario::setAlerta('error', 'Token no válido');
        } else {
            // Confirmar la Cuenta
            $usuario->confirmado = 1;
            $usuario->token = '';
            unset($usuario->password2);

            // Guardar en la DB
            $usuario->guardar();
            Usuario::setAlerta('exito', 'Cuenta comprobada correctamente');
            
        }

        $alertas = Usuario::getAlertas();

        $router->render('auth/confirmar',[
            'titulo' => 'Confirma tu Cuenta Uptask',
            'alertas' => $alertas
        ]);
    }
}