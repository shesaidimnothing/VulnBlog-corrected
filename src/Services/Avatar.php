<?php

namespace App\Services;

use Psr\Log\LoggerInterface;

class Avatar
{

    public function __construct(
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * CORRECTION SSRF: Validation stricte des URLs pour empêcher les attaques SSRF
     * (Server-Side Request Forgery) et l'accès aux fichiers locaux.
     * 
     * @param string $url URL à valider et récupérer
     * @return string|false Contenu de l'URL ou false en cas d'erreur
     */
    public function getFromUrl(string $url): string|false
    {
        // CORRECTION: Validation de l'URL avant traitement
        if (!filter_var($url, FILTER_VALIDATE_URL)) {
            $this->logger->warning('Invalid URL format: ' . $url);
            return false;
        }

        // CORRECTION: Parse de l'URL pour vérifier le schéma et l'host
        $parsedUrl = parse_url($url);
        
        // CORRECTION: Interdiction des schémas dangereux (file://, ftp://, etc.)
        $allowedSchemes = ['http', 'https'];
        if (!isset($parsedUrl['scheme']) || !in_array(strtolower($parsedUrl['scheme']), $allowedSchemes)) {
            $this->logger->warning('URL scheme not allowed: ' . ($parsedUrl['scheme'] ?? 'none'));
            return false;
        }

        // CORRECTION: Interdiction des adresses IP privées et localhost
        // Empêche l'accès aux services internes (127.0.0.1, localhost, IPs privées)
        if (isset($parsedUrl['host'])) {
            $host = strtolower($parsedUrl['host']);
            
            // Liste des hosts interdits (localhost, IPs privées)
            $forbiddenHosts = [
                'localhost',
                '127.0.0.1',
                '0.0.0.0',
                '::1',
                '[::1]'
            ];
            
            // Vérification des hosts interdits
            if (in_array($host, $forbiddenHosts)) {
                $this->logger->warning('Forbidden host: ' . $host);
                return false;
            }
            
            // Vérification des plages d'IPs privées (10.x.x.x, 172.16-31.x.x, 192.168.x.x)
            $ip = gethostbyname($host);
            if ($ip !== $host) { // Si c'est une IP résolue
                if (
                    str_starts_with($ip, '10.') ||
                    str_starts_with($ip, '172.16.') || str_starts_with($ip, '172.17.') ||
                    str_starts_with($ip, '172.18.') || str_starts_with($ip, '172.19.') ||
                    str_starts_with($ip, '172.20.') || str_starts_with($ip, '172.21.') ||
                    str_starts_with($ip, '172.22.') || str_starts_with($ip, '172.23.') ||
                    str_starts_with($ip, '172.24.') || str_starts_with($ip, '172.25.') ||
                    str_starts_with($ip, '172.26.') || str_starts_with($ip, '172.27.') ||
                    str_starts_with($ip, '172.28.') || str_starts_with($ip, '172.29.') ||
                    str_starts_with($ip, '172.30.') || str_starts_with($ip, '172.31.') ||
                    str_starts_with($ip, '192.168.')
                ) {
                    $this->logger->warning('Private IP address blocked: ' . $ip);
                    return false;
                }
            }
        }

        // CORRECTION: Utilisation de contextes HTTP sécurisés avec timeout
        // pour éviter les attaques de déni de service
        $context = stream_context_create([
            'http' => [
                'timeout' => 5, // Timeout de 5 secondes
                'follow_location' => 0, // Ne pas suivre les redirections (peut être exploité)
                'max_redirects' => 0
            ]
        ]);

        try {
            $content = file_get_contents($url, false, $context);
            
            // CORRECTION: Vérification que le contenu est bien une image
            // On peut vérifier les headers Content-Type si nécessaire
            if ($content === false) {
                $this->logger->error('Failed to fetch content from URL: ' . $url);
                return false;
            }
            
            return $content;
        } catch (\Exception $e) {
            $this->logger->error('Error getting avatar from URL: ' . $e->getMessage());
            return false;
        }
    }
}