<?php

namespace PAW\src\App\Controlador;

use PAW\src\Core\Controlador;
use PAW\src\App\Modelos\ColeccionUsuarios;
use PAW\src\Core\Security\Sesion;
use PAW\src\App\Modelos\ColeccionIntentosLogin;
use PAW\src\App\Modelos\ColeccionInscripcion;
use PAW\src\Core\Exceptions\InvalidValueFormatException;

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
        $this->renderTwig('login.twig', compact('htmlClass'));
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

        $this->renderTwig('user-profile.twig', compact('usuario', 'fecha', 'certificados', 'htmlClass'));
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
        $this->renderTwig('register.twig', compact('htmlClass'));
    }

    public function procesarRegistro()
    {
        try {
            $usuario = $this->modeloInstancia->registrar(
                $this->request->get('inputNombre') ?? '',
                $this->request->get('inputEmail') ?? '',
                $this->request->get('inputPassword') ?? '',
                $this->request->get('inputConfirmarPassword') ?? ''
            );
        } catch (InvalidValueFormatException $e) {
            $this->redireccionarAtrasConError($e->getMessage());
        }

        // Queda logueado apenas se registra
        Sesion::guardarUsuario($usuario);
        $this->redireccionarConExito("/user-profile", '¡Registro exitoso!');
    }

    public function recuperarContrasenia()
    {
        $titulo = 'PAD - Recuperar contraseña';
        $htmlClass = "mi-cuenta-pages";
        $this->renderTwig('recuperar-contrasenia.twig', compact('htmlClass'));
    }

    public function procesarRecuperarContrasenia()
    {
        $email = trim($this->request->get('inputEmail') ?? '');

        if (empty($email)) {
            $this->redireccionarAtrasConError('⚠️ Por favor ingresá un correo electrónico válido');
            return;
        }

        if ($this->modeloInstancia->existeEmail($email)) {
            // El correo electrónico existe.
            $this->redireccionarConExito('/login', '✅ Se ha enviado un enlace para restablecer tu contraseña a tu correo electrónico.');
        } else {
            $this->redireccionarAtrasConError('❌ El correo electrónico ingresado no está registrado.');
        }
    }
}
