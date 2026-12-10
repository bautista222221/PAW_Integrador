<?php

namespace PAW\src\App\Controlador;

use PAW\src\Core\Controlador;
use PAW\src\App\Modelos\ColeccionUsuarios;
use PAW\src\Core\Security\Sesion;
use PAW\src\App\Modelos\ColeccionIntentosLogin;
use PAW\src\App\Modelos\ColeccionInscripcion;

class ControladorUsuarios extends Controlador
{
    public ?string $modelo = ColeccionUsuarios::class;

    public function login()
    {
        $datos = $_SESSION["usuario"] ?? null;
        if (!is_null($datos)) {
            $this->userProfile();
            return;
        }
        $htmlClass = "mi-cuenta-pages";
        $titulo = "PAD - Login";
        require $this->viewsDir . 'login.view.php';
    }

    public function userProfile()
    {
        if (!isset($_SESSION['usuario'])) {
            $this->redireccionarConError('/login', 'Debes iniciar sesión para acceder a tu perfil');
            return;
        }
        $usuario = $_SESSION['usuario'];
        $fecha = date("d/m/Y", strtotime($usuario["fecha_creacion"]));
        $titulo = 'PAD - Mi cuenta';
        $htmlClass = "mi-cuenta-pages";

        $inscripciones = $this->crearModelo(ColeccionInscripcion::class);
        $certificados = $inscripciones->obtenerAprobadasPorUsuario($usuario['id']);

        require $this->viewsDir . 'user-profile.view.php';
    }

    public function logout()
    {
        Sesion::cerrar();
        $this->redireccionarConExito('/', '✅ Sesión cerrada exitosamente');
    }

    public function procesarLogin()
    {
        $email = $this->request->get('inputEmail');
        $password = $this->request->get('inputPassword');

        // Validación mínima de formato
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->redireccionarAtrasConError('El correo electrónico ingresado no es válido.');
            return;
        }
        if (empty($password)) {
            $this->redireccionarAtrasConError('La contraseña no puede estar vacía.');
            return;
        }
        if (strlen($password) < 8) {
            $this->redireccionarAtrasConError('La contraseña debe tener al menos 8 caracteres.');
            return;
        }
        $intentos = $this->crearModelo(ColeccionIntentosLogin::class);

        if ($intentos->estaBloqueado($email)) {
            $this->logger->warning('Login bloqueado por intentos fallidos', ['correo' => $email]);
            $this->redireccionarAtrasConError('Demasiados intentos fallidos. Probá de nuevo en unos minutos.');
            return;
        }

        $usuario = $this->modeloInstancia->autenticar($email, $password);
        if (empty($usuario)) {
            $intentos->registrarFallo($email);
            $this->redireccionarAtrasConError('Correo electrónico o contraseña incorrectos.');
            return;
        }
        $intentos->limpiar($email);
        Sesion::guardarUsuario($usuario->campos);
        $this->redireccionarConExito("/", '¡Sesión iniciada exitosamente!');
        exit();
    }

    public function register()
    {
        $titulo = "PAD - Registro";
        $htmlClass = "mi-cuenta-pages";
        require $this->viewsDir . 'register.view.php';
    }

    public function procesarRegistro()
    {
        if (
            empty($this->request->get('inputNombre')) ||
            empty($this->request->get('inputEmail')) ||
            empty($this->request->get('inputPassword')) ||
            empty($this->request->get('inputConfirmarPassword'))
        ) {
            $this->redireccionarAtrasConError('Todos los campos obligatorios deben completarse.');
            return;
        }
        // Recoger los datos del formulario
        $nombre = $this->request->get('inputNombre');
        $email = $this->request->get('inputEmail');
        $password = $this->request->get('inputPassword');
        $confirmarPassword = $this->request->get('inputConfirmarPassword');
        $datos = [
            'nombre' => $nombre,
            'correo' => $email,
            'password' => password_hash($password, PASSWORD_DEFAULT),
        ];

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->redireccionarAtrasConError('El correo electrónico ingresado no es válido.');
            return;
        }

        if (!preg_match("/^[a-zA-ZáéíóúÁÉÍÓÚñÑ\s]+$/", $nombre)) {
            $this->redireccionarAtrasConError('El nombre ingresado no es válido.');
            return;
        }

        if (strlen($password) < 8) {
            $this->redireccionarAtrasConError('La contraseña debe tener al menos 8 caracteres.');
            return;
        }

        if ($password !== $confirmarPassword) {
            $this->redireccionarAtrasConError('Las contraseñas no coinciden.');
            return;
        }

        if ($this->modeloInstancia->existeEmail($email)) {
            $this->redireccionarAtrasConError('El correo electrónico ya está registrado.');
            return;
        }

        // Crear un nuevo usuario
        if (!$this->modeloInstancia->crear($datos)) {
            $this->redireccionarAtrasConError('Ocurrió un error al registrar el usuario.');
            return;
        }
        // Auto-login del usuario recién registrado
        $usuarioCreado = $this->modeloInstancia->queryBuilder->select('usuarios', ['correo' => $email]);
        if (!empty($usuarioCreado)) {
            Sesion::guardarUsuario($usuarioCreado[0]);
        }

        $this->redireccionarConExito("/user-profile", '¡Registro exitoso!');
        exit();
    }

    public function editarUsuario()
    {
        $datos = $_SESSION['usuario'];
        $titulo = 'PAWPrints - Editar usuario';
        $htmlClass = "mi-cuenta-pages";
        require $this->viewsDir . 'editar-usuario.view.php';
    }

    public function procesarEditarUsuario()
    {
        if (
            empty($this->request->get('password')) ||
            empty($this->request->get('confirmar_password'))
        ) {
            $this->redireccionarAtrasConError('Todos los campos obligatorios deben completarse');
            return;
        }

        $nombre = $this->request->get('inputNombre');
        if (empty($nombre)) {
            $nombre = $_SESSION['usuario']['nombre'];
        }
        $email = $this->request->get('inputEmail');
        if (empty($email)) {
            $email = $_SESSION['usuario']['email'];
        }
        $password = $this->request->get('password');
        $confirmarPassword = $this->request->get('confirmar_password');
        $datos = [
            'nombre' => $nombre,
            'email' => $email,
            'password' => password_hash($password, PASSWORD_DEFAULT),
        ];

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->redireccionarAtrasConError('Email no valido');
            return;
        }

        if (!preg_match("/^[a-zA-ZáéíóúÁÉÍÓÚñÑ\s]+$/", $nombre)) {
            $this->redireccionarAtrasConError('Nombre no valido');
            return;
        }

        if (strlen($password) < 8) {
            $this->redireccionarAtrasConError('La contraseña debe tener al menos 8 caracteres');
            return;
        }

        if ($password !== $confirmarPassword) {
            $this->redireccionarAtrasConError('Las contraseña no coinciden');
            return;
        }

        // Actualizar el usuario
        if (!$this->modeloInstancia->actualizar($_SESSION['usuario']['id'], $datos)) {
            $this->redireccionarAtrasConError('Error al actualizar el usuario');
            return;
        }

        $_SESSION['usuario'] = array_merge($_SESSION['usuario'], $datos);
        // Éxito: redirigir a página principal u otra
        $this->redireccionarConExito('/user-profile', 'Usuario actualizado exitosamente');
    }

    public function recuperarContrasenia()
    {
        $titulo = 'PAD - Recuperar contraseña';
        $htmlClass = "mi-cuenta-pages";
        require $this->viewsDir . 'recuperar-contrasenia.view.php';
    }

    public function procesarRecuperarContrasenia()
    {
        $email = trim($this->request->get('inputEmail') ?? '');

        if (empty($email)) {
            $this->redireccionarAtrasConError('⚠️ Por favor ingresá un correo electrónico válido');
            return;
        }

        // Consultar la base de datos para ver si el correo existe
        $resultados = $this->modeloInstancia->queryBuilder->select('usuarios', ['correo' => $email]);

        if (!empty($resultados)) {
            // El correo electrónico existe.
            $this->redireccionarConExito('/login', '✅ Se ha enviado un enlace para restablecer tu contraseña a tu correo electrónico.');
        } else {
            $this->redireccionarAtrasConError('❌ El correo electrónico ingresado no está registrado.');
        }
    }
}
