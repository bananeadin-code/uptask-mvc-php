<?php

namespace Model;

class Usuario extends ActiveRecord{
    protected static $tabla = 'usuarios';
    protected static $columnasDB = ['id', 'nombre', 'email', 
    'password', 'token', 'confirmado'];

    public $id;
    public $nombre;
    public $email;
    public $password;
    public $password2;
    public $password_actual;
    public $password_nuevo;
    public $token;
    public $confirmado;

    public function __construct($args = [])
    {
        $this->id = $args['id'] ?? null;
        $this->nombre = $args['nombre'] ?? '';
        $this->email = $args['email'] ?? '';
        $this->password = $args['password'] ?? ''; 
        $this->password2 = $args['password2'] ?? null; 
        $this->password_actual = $args['password_actual'] ?? ''; 
        $this->password_nuevo = $args['password_nuevo'] ?? ''; 
        $this->token = $args['token'] ?? '';
        $this->confirmado = $args['confirmado'] ?? 0;  
    }

    // Validar el login de los Usuarios
    public function validarLogin(){
        if(!$this->email){
            self::$alertas['error'][] = 'El Email del Usuario es Obligatorio';
        }
        if(!$this->password){
            self::$alertas['error'][] = 'La Contraseña del Usuario es Obligatoria';
        }

        return self::$alertas;
    }

    // Validación para Cuentas Nuevas
    public function validarNuevaCuenta(){
        if(!$this->nombre){
            self::$alertas['error'][] = 'El Nombre del Usuario es Obligatorio';
        }
        if(!$this->email){
            self::$alertas['error'][] = 'El Email del Usuario es Obligatorio';
        }
        if(!$this->password){
            self::$alertas['error'][] = 'La Contraseña del Usuario es Obligatoria';
        }
        if(strlen($this->password) <6 ){
            self::$alertas['error'][] = 'La Contraseña del Usuario Debe Contener al Menos 6 Caracteres';
        }
        if($this->password !== $this->password2){
            self::$alertas['error'][] = 'La Contraseña Repetida es Diferente a la Ingresada';
        }


        return self::$alertas;
    }

    // Valida un Email
    public function validarEmail(){
        if(!$this->email){
            self::$alertas['error'][] = 'El Email no puede ir vacío';
        }
        if(!filter_var($this->email, FILTER_VALIDATE_EMAIL)){
            self::$alertas['error'][] = 'El Email que has ingresado no es válido';
        }

        return self::$alertas;
    }

    // Valida un Password
    public function validarPassword(){
        if(!$this->password){
            self::$alertas['error'][] = 'La Contraseña del Usuario es Obligatoria';
        }
        if(strlen($this->password) <6 ){
            self::$alertas['error'][] = 'La Contraseña del Usuario Debe Contener al Menos 6 Caracteres';
        }

        return self::$alertas;
    }

    public function validarPerfil(){
        if(!$this->nombre){
            self::$alertas['error'][] = 'El nombre es obligatorio';
        }
        if(!$this->email){
            self::$alertas['error'][] = 'El email es obligatorio';
        }

        return self::$alertas;
    }

    public function nuevo_password(){
        if(!$this->password_actual){
            self::$alertas['error'][] = 'La contraseña actual no puede ir vacía';
        }
        if(!$this->password_nuevo){
            self::$alertas['error'][] = 'La contraseña nueva no puede ir vacía';
        }
         if(strlen($this->password_nuevo) < 6) {
            self::$alertas['error'][] = 'La contraseña debe contener al menos 6 caracteres';
        }

        return self::$alertas;
    }

    public function comprobar_password() : bool {
        return password_verify($this->password_actual, $this->password);
    }
    
    // Hashea el Password
    public function hashPassword() : void{
        $this->password = password_hash($this->password, PASSWORD_BCRYPT);
    }

    // Generar un Token
    public function crearToken() : void {
        $this->token = uniqid();
    }
}