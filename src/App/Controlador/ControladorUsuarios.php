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
        // El correo se compara siempre en minúsculas: Ana@x.com y ana@x.com son la misma cuenta
        $email = mb_strtolower($this->request->texto('inputEmail'));
        $password = $this->request->texto('inputPassword', false); // la contraseña no se recorta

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
        $htmlClass = "mi-cuenta-pages";
        $this->renderTwig('register.twig', compact('htmlClass'));
    }

    public function procesarRegistro()
    {
        try {
            $usuario = $this->modeloInstancia->registrar(
                $this->request->texto('inputNombre'),
                $this->request->texto('inputEmail'),
                $this->request->texto('inputPassword', false),
                $this->request->texto('inputConfirmarPassword', false)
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
        $htmlClass = "mi-cuenta-pages";
        $this->renderTwig('recuperar-contrasenia.twig', compact('htmlClass'));
    }

    public function procesarRecuperarContrasenia()
    {
        $email = mb_strtolower($this->request->texto('inputEmail'));

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->redireccionarAtrasConError('⚠️ Por favor ingresá un correo electrónico válido');
        }

        // La app no envía correos: el pedido queda registrado para que lo atienda un administrador.
        if ($this->modeloInstancia->existeEmail($email)) {
            $this->logger->info('Pedido de recuperación de contraseña', ['correo' => $email]);
        }

        // Mismo mensaje exista o no el correo: así nadie puede averiguar qué correos están registrados
        $this->redireccionarConExito('/login', '✅ Recibimos tu pedido. Si el correo está registrado, un administrador se va a comunicar con vos para restablecer la contraseña.');
    }
}
