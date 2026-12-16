<?php

namespace PAW\src\Core\Services;

use finfo;
use Monolog\Logger;
use PAW\src\Core\Config;
use PAW\src\Core\Exceptions\ArchivoInvalidoException;

// Valida y guarda los archivos que suben los administradores
class GestorArchivos
{
    private const TAMANIO_MAXIMO = 20 * 1024 * 1024; // 20 MB

    // Lista blanca: extensión permitida => tipos MIME reales que aceptamos para ella
    private const TIPOS_PERMITIDOS = [
        'pdf'  => ['application/pdf'],
        'jpg'  => ['image/jpeg'],
        'jpeg' => ['image/jpeg'],
        'png'  => ['image/png'],
        'gif'  => ['image/gif'],
        'webp' => ['image/webp'],
        'mp3'  => ['audio/mpeg'],
        'wav'  => ['audio/wav', 'audio/x-wav', 'audio/vnd.wave'],
        'ogg'  => ['audio/ogg'],
    ];

    private const IMAGENES = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

    private Config $config;
    private Logger $logger;

    public function __construct(Config $config, Logger $logger)
    {
        $this->config = $config;
        $this->logger = $logger;
    }

    // $_FILES['modulos'] agrupa los datos por campo (name, tmp_name...);
    // esto arma el archivo de un solo módulo, o devuelve null si no se subió ninguno
    public static function archivoDeModulo(array $archivos, int|string $indice): ?array
    {
        if (empty($archivos['name'][$indice]['archivo'])) {
            return null;
        }

        return [
            'name' => $archivos['name'][$indice]['archivo'],
            'tmp_name' => $archivos['tmp_name'][$indice]['archivo'],
            'error' => $archivos['error'][$indice]['archivo'],
        ];
    }

    // Lanza una excepción con un mensaje para el usuario si el archivo no es aceptable
    public function validar(array $archivo, bool $soloImagenes = false): void
    {
        $nombre = $archivo['name'];

        if ($archivo['error'] !== UPLOAD_ERR_OK) {
            throw new ArchivoInvalidoException("No se pudo subir \"{$nombre}\". Verificá que no supere los 20 MB.");
        }

        if (!is_uploaded_file($archivo['tmp_name'])) {
            throw new ArchivoInvalidoException("El archivo \"{$nombre}\" no es válido.");
        }

        if (filesize($archivo['tmp_name']) > self::TAMANIO_MAXIMO) {
            throw new ArchivoInvalidoException("\"{$nombre}\" supera el máximo de 20 MB.");
        }

        $extension = strtolower(pathinfo($nombre, PATHINFO_EXTENSION));
        $permitidas = $soloImagenes ? self::IMAGENES : array_keys(self::TIPOS_PERMITIDOS);

        if (!in_array($extension, $permitidas, true)) {
            $lista = strtoupper(implode(', ', $permitidas));
            throw new ArchivoInvalidoException("El formato de \"{$nombre}\" no está permitido. Se aceptan: {$lista}.");
        }

        // La extensión la elige el usuario; el MIME se obtiene leyendo el contenido real
        if (!class_exists(finfo::class)) {
            throw new ArchivoInvalidoException('El servidor no tiene habilitada la extensión PHP fileinfo, necesaria para validar archivos.');
        }

        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($archivo['tmp_name']);

        if (!in_array($mime, self::TIPOS_PERMITIDOS[$extension], true)) {
            $this->logger->warning('Archivo rechazado: el contenido no coincide con la extensión', [
                'nombre' => $nombre,
                'mime' => $mime,
            ]);
            throw new ArchivoInvalidoException("El contenido de \"{$nombre}\" no coincide con su extensión.");
        }
    }

    // Guarda un archivo ya validado y devuelve su URL pública
    public function guardar(array $archivo): string
    {
        // Nombre aleatorio: no se puede adivinar ni pisar otro archivo
        $extension = strtolower(pathinfo($archivo['name'], PATHINFO_EXTENSION));
        $nombreUnico = bin2hex(random_bytes(16)) . '.' . $extension;

        $cloudinary = new CloudinaryService($this->config, $this->logger);
        $urlNube = $cloudinary->subirArchivo($archivo['tmp_name'], $nombreUnico);
        if ($urlNube) {
            return $urlNube;
        }

        // Si Cloudinary no está configurado o falla, se guarda en el servidor
        $carpeta = __DIR__ . '/../../../public/uploads';
        if (!is_dir($carpeta) && !mkdir($carpeta, 0755, true) && !is_dir($carpeta)) {
            $this->logger->error('No se pudo crear el directorio de archivos subidos', ['directorio' => $carpeta]);
            throw new ArchivoInvalidoException("No se pudo preparar el almacenamiento para \"{$archivo['name']}\".");
        }

        if (move_uploaded_file($archivo['tmp_name'], $carpeta . DIRECTORY_SEPARATOR . $nombreUnico)) {
            return '/uploads/' . $nombreUnico;
        }

        $this->logger->error('No se pudo guardar el archivo subido', ['nombre' => $archivo['name']]);
        throw new ArchivoInvalidoException("No se pudo guardar \"{$archivo['name']}\". Intentá de nuevo.");
    }
}
