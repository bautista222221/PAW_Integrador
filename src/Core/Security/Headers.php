<?php

namespace PAW\src\Core\Security;

class Headers
{
    public static function enviar(bool $produccion): void
    {
        header_remove('X-Powered-By');
        header('X-Frame-Options: DENY');
        header('X-Content-Type-Options: nosniff');
        header('Referrer-Policy: strict-origin-when-cross-origin');

        if ($produccion) {
            header('Strict-Transport-Security: max-age=31536000');
        }

        // Content Security Policy: el navegador solo ejecuta scripts de este sitio y de jsDelivr (Chart.js).
        $csp = [
            "default-src 'self'",
            "script-src 'self' https://cdn.jsdelivr.net",
            "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com https://cdnjs.cloudflare.com",
            "font-src 'self' https://fonts.gstatic.com https://cdnjs.cloudflare.com",
            "img-src 'self' data: https:",
            "media-src 'self' https:",
            "frame-src 'self' https://www.youtube.com https://res.cloudinary.com",
            "object-src 'self' https://res.cloudinary.com",
            "base-uri 'self'",
            "form-action 'self'",
            "frame-ancestors 'none'",
        ];
        header('Content-Security-Policy: ' . implode('; ', $csp));
    }
}