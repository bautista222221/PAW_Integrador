<?php

namespace PAW\src\App\Controlador;

use PAW\src\Core\Controlador;
use PAW\src\App\Modelos\ColeccionUsuarios;
use PAW\src\Core\Security\Sesion;
use PAW\src\App\Modelos\ColeccionIntentosLogin;

class ControladorUsuarios extends Controlador
{
    public ?string $modelo = ColeccionUsuarios::class;

    public function login()
    {
        global $request;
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

        // Cargar certificados aprobados
        $sql = "SELECT i.nota, i.fecha_aprobado, c.titulo as curso_titulo, c.id as curso_id
                FROM inscripciones i
                JOIN cursos c ON i.curso_id = c.id
                WHERE i.usuario_id = :usuario_id AND i.aprobado = true
                ORDER BY i.fecha_aprobado DESC";
        global $connection;
        $qb = new \PAW\src\Core\Database\QueryBuilder($connection);
        $certificados = $qb->selectRaw($sql, ['usuario_id' => $usuario['id']]);

        require $this->viewsDir . 'user-profile.view.php';
    }

    public function logout()
    {
        Sesion::cerrar();
        $this->redireccionarConExito('/', '✅ Sesión cerrada exitosamente');
    }

    public function procesarLogin()
    {
        global $request;
        $email = $request->get('inputEmail');
        $password = $request->get('inputPassword');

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
        $intentos = new ColeccionIntentosLogin;
        $intentos->setQueryBuilder($this->modeloInstancia->queryBuilder);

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
        global $request;
        if (
            empty($request->get('inputNombre')) ||
            empty($request->get('inputEmail')) ||
            empty($request->get('inputPassword')) ||
            empty($request->get('inputConfirmarPassword'))
        ) {
            $this->redireccionarAtrasConError('Todos los campos obligatorios deben completarse.');
            return;
        }
        // Recoger los datos del formulario
        $nombre = $request->get('inputNombre');
        $email = $request->get('inputEmail');
        $password = $request->get('inputPassword');
        $confirmarPassword = $request->get('inputConfirmarPassword');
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
        global $request;
        if (
            empty($request->get('password')) ||
            empty($request->get('confirmar_password'))
        ) {
            $this->redireccionarAtrasConError('Todos los campos obligatorios deben completarse');
            return;
        }

        $nombre = $request->get('inputNombre');
        if (empty($nombre)) {
            $nombre = $_SESSION['usuario']['nombre'];
        }
        $email = $request->get('inputEmail');
        if (empty($email)) {
            $email = $_SESSION['usuario']['email'];
        }
        $password = $request->get('password');
        $confirmarPassword = $request->get('confirmar_password');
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
        global $request;
        $email = trim($request->get('inputEmail') ?? '');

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
