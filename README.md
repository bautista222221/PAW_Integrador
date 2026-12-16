# Plataforma de Aprendizaje Dinámico (PAD)

Aplicación web para publicar cursos, organizar sus contenidos en módulos y permitir que los estudiantes realicen evaluaciones con corrección automática. El proyecto está desarrollado en PHP con una arquitectura MVC propia.

## Integrantes

- Pereyra Buch, Bautista | Legajo 193177
- Buzzo Marcelo, Rocco | Legajo 190292

## Funcionalidades

### Estudiantes

- Crear una cuenta, iniciar sesión, cerrar sesión y consultar el perfil.
- Solicitar la recuperación de una contraseña. El pedido queda registrado para que lo gestione un administrador; la aplicación no envía correos de recuperación.
- Explorar cursos e inscribirse.
- Consultar el temario, navegar por los módulos y seguir el progreso de cada curso.
- Acceder al material de los módulos, que admite enlaces web, videos de YouTube, PDF, imágenes y archivos de audio.
- Resolver evaluaciones con preguntas de opción múltiple, completar una frase y ordenar opciones. La calificación se calcula automáticamente sobre 10; se aprueba con 7 o más.
- Consultar el resultado y descargar/visualizar el certificado de un curso aprobado. Si el estudiante vuelve a rendir, se conserva la mejor nota aprobada.
- Comentar en el espacio de discusión de un curso inscripto.
- Consultar las preguntas frecuentes y enviar solicitudes al soporte. Los tickets se guardan en `log/soporte_tickets.log`; no se envían por correo.

### Administración

- Crear y editar cursos, temarios y módulos, incluyendo imágenes y recursos adjuntos.
- Crear y editar una evaluación por curso, con sus preguntas y opciones.
- Solicitar recomendaciones complementarias para un curso mediante IA.
- Consultar inscriptos y estadísticas del sistema desde el dashboard: usuarios, cursos, evaluaciones aprobadas, tickets, inscripciones por curso, resultados, progreso y registros.

### Funciones generales

- Interfaz adaptable con modo claro/oscuro.
- Gestión de sesiones, protección CSRF, cabeceras de seguridad y bloqueo temporal tras varios intentos fallidos de inicio de sesión.
- Registro de errores y eventos con Monolog; Whoops muestra errores detallados en desarrollo y evita exponer trazas al usuario en producción.

## Tecnologías y dependencias

| Tecnología / librería | Uso |
|---|---|
| PHP 8.4.1 o superior | Backend y servidor de desarrollo |
| PostgreSQL | Persistencia de usuarios, cursos, módulos, progreso, inscripciones y evaluaciones |
| PDO PostgreSQL (`pdo_pgsql`) | Conexión con la base de datos |
| Twig | Plantillas HTML |
| Composer | Dependencias y autoload PSR-4 |
| `vlucas/phpdotenv` | Lectura de variables de entorno desde `.env` |
| Monolog | Registro de eventos y errores |
| Whoops | Manejo de errores |
| Phinx | Migraciones de base de datos (dependencia de desarrollo) |
| HTML, CSS y JavaScript | Interfaz de usuario |
| Chart.js 4.5.1 | Gráficos del dashboard, cargado desde jsDelivr |
| Font Awesome 6.7.2 y Google Fonts | Iconos y tipografías |

Las recomendaciones de IA se conectan por HTTP con Gemini, OpenAI u OpenRouter; no requieren una biblioteca PHP adicional. Si el proveedor no responde, se genera un conjunto local de recomendaciones de respaldo. Cloudinary es una opción externa para almacenar archivos; si no está configurado o falla, se intenta guardar el archivo en `public/uploads/`.

## Requisitos

- PHP **8.4.1 o superior**, con las extensiones `pdo_pgsql`, `mbstring`, `fileinfo` y `curl`.
- Composer.
- Una instancia de PostgreSQL accesible desde la aplicación.
- Docker y Docker Compose solo si se desea ejecutar la aplicación en contenedor.

> El archivo `docker-compose.yml` levanta únicamente el contenedor de la aplicación; no crea una base de datos. Se debe proporcionar una instancia PostgreSQL por separado. En Docker, `DB_HOSTNAME` debe ser un hostname accesible desde el contenedor (por ejemplo, `host.docker.internal` para una base de datos en el equipo anfitrión).

## Configuración e instalación local

1. Clonar el repositorio e ingresar a la carpeta:

   ```bash
   git clone https://github.com/bautista222221/PAW_Integrador.git
   cd PAW_Integrador
   ```

2. Instalar dependencias:

   ```bash
   composer install
   ```

3. Crear `.env` a partir de `.env.example` y configurar las credenciales de PostgreSQL. Como mínimo:

   ```dotenv
   APP_ENV=development
   DB_ADAPTER=pgsql
   DB_HOSTNAME=127.0.0.1
   DB_PORT=5432
   DB_NAME=paw
   DB_USERNAME=admin
   DB_PASSWORD=tu_clave
   ```

   El `.env.example` incluido contiene valores de ejemplo para MySQL; cámbialos por la configuración PostgreSQL indicada arriba, ya que las consultas de la aplicación y las migraciones están preparadas para PostgreSQL. No publiques credenciales ni claves reales.

4. Crear la base de datos indicada en `DB_NAME` y ejecutar las migraciones:

   ```bash
   php vendor/bin/phinx migrate -e development
   ```

5. Iniciar el servidor local:

   ```bash
   php -S 127.0.0.1:8000 -t public
   ```

6. Abrir [http://localhost:8000](http://localhost:8000).

### Variables opcionales

| Variable | Descripción |
|---|---|
| `IA_PROVIDER` | Proveedor de recomendaciones: `gemini`, `openai` u `openrouter` |
| `IA_MODEL` | Modelo aceptado por el proveedor seleccionado |
| `IA_KEY` | Clave de API del proveedor de IA |
| `IA_DEBUG` | Activa el registro detallado de solicitudes/respuestas de IA (`true`/`false`) |
| `CLOUDINARY_CLOUD_NAME` | Nombre de la cuenta Cloudinary |
| `CLOUDINARY_UPLOAD_PRESET` | Preset de carga de Cloudinary |
| `APP_ENV` | Usa `development` para depuración local; cualquier otro valor activa el manejo de errores de producción |
| `LOG_LEVEL` / `LOG_PATH` | Nivel y destino de los logs |

Las claves de IA son necesarias solo para obtener recomendaciones del proveedor externo; Cloudinary es opcional. Los archivos que se cargan tienen un límite de 20 MB y se validan por extensión y tipo MIME.

## Ejecución con Docker

Con PostgreSQL ya disponible y las variables de entorno configuradas para que el contenedor pueda conectarse:

```bash
docker compose up --build
```

La aplicación queda publicada en [http://localhost:8080](http://localhost:8080). Para detener los contenedores, ejecutar `docker compose down`.

El Dockerfile instala el driver PostgreSQL, pero no instala explícitamente `mbstring` ni `curl`, que la aplicación necesita. Antes de usar el contenedor, asegúrate de que esas extensiones estén disponibles en la imagen.

URL pública documentada para Render: [paw-integrador.onrender.com](https://paw-integrador.onrender.com/).

## Rutas principales

| Método | Ruta | Descripción |
|---|---|---|
| GET | `/` | Inicio |
| GET | `/cursos` | Catálogo de cursos |
| GET | `/curso?id={id}` | Detalle, temario, comentarios e inscripción del curso |
| GET | `/ver-modulo?modulo={id}` | Contenido del módulo y navegación |
| POST | `/inscribirse` | Inscripción a un curso |
| GET / POST | `/login`, `/register` | Inicio de sesión y registro |
| GET / POST | `/recuperar-contrasenia` | Solicitud de recuperación |
| GET | `/user-profile` | Perfil, cursos y certificados |
| GET / POST | `/agregar-curso`, `/editar-curso` | Gestión administrativa de cursos |
| GET / POST | `/agregar-evaluacion`, `/editar-evaluacion` | Gestión administrativa de evaluaciones |
| GET / POST | `/resolver-evaluacion` | Resolver y corregir una evaluación |
| GET | `/descargar-certificado?curso={id}` | Certificado de un curso aprobado |
| GET | `/dashboard` | Dashboard exclusivo para administradores |
| GET / POST | `/soporte` | Formulario de soporte |
| GET | `/faq` | Preguntas frecuentes |
| GET | `/api/stats` y endpoints `/api/*` | Datos JSON del dashboard, solo para administradores |

Las acciones administrativas validan el rol del usuario. Las rutas POST protegidas usan tokens CSRF.

## Estructura del proyecto

```text
src/
  App/
    Controlador/   Controladores de páginas, usuarios, cursos y evaluaciones
    Modelos/       Acceso a datos y lógica del dominio
    views/         Plantillas Twig
  Core/            Router, configuración, base MVC, seguridad, base de datos y servicios
  bootstrap.php    Configuración de la aplicación y definición de rutas
db/migrations/     Migraciones Phinx
public/            Punto de entrada, CSS, JavaScript, imágenes y archivos públicos
log/               Logs de la aplicación y tickets de soporte
```

## Diagramas

### Sitemap

![Sitemap de PAD](sitemap.png)

### Modelo de datos

![Modelo de datos de PAD](modelo.png)

## Registro de errores

Los eventos de la aplicación se registran en la ruta configurada mediante `LOG_PATH`; asegúrate de que el proceso PHP pueda escribir allí. Las solicitudes al soporte se guardan por separado en `log/soporte_tickets.log`. En producción, los detalles de errores se registran en el log y se muestra una página genérica.
