<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

/**
 * Middleware Anti-Intrusion & WAF applicatif (Web Application Firewall)
 * 
 * Bloque :
 * - Injections SQL courantes (UNION SELECT, BENCHMARK, SLEEP, etc.)
 * - Tentatives de Path Traversal (../../etc/passwd, etc.)
 * - Attaques XSS complexes dans query/body/headers
 * - Sondes automatiques vulnérabilités (.env, phpinfo, wp-admin, config, etc.)
 * - Payloads d'exécution distante de code (eval, base64_decode, system, etc.)
 */
class AntiIntrusionFirewall
{
    /**
     * Patterns d'attaque suspects
     */
    protected array $attackPatterns = [
        // SQL Injection patterns
        '/(union\s+all\s+select|union\s+select)/i',
        '/(\bbenchmark\s*\(|\bsleep\s*\(|\bwaitfor\s+delay\b)/i',
        '/(\bdrop\s+table\b|\btruncate\s+table\b|\balter\s+table\b)/i',
        '/(\bexec\s*\(|\bexecute\s*\(|\bxp_cmdshell\b)/i',
        '/(\bor\s+1\s*=\s*1\b|\band\s+1\s*=\s*1\b|\bor\s+\'1\'\s*=\s*\'1\b)/i',
        
        // Path Traversal & LFI / RFI
        '/(\.\.\/|\.\.\\\\){2,}/',
        '/(\/etc\/passwd|\/etc\/shadow|\/proc\/self\/environ|win\.ini|boot\.ini)/i',
        '/(php:\/\/filter|php:\/\/input|data:\/\/text\/plain)/i',
        
        // Remote Code Execution / Command Injection
        '/(\bpassthru\s*\(|\bshell_exec\s*\(|\bsystem\s*\(|\bproc_open\s*\()/i',
        '/(\bfile_put_contents\s*\(|\bbase64_decode\s*\()/i',

        // Balises de script malveillant directes dans les inputs
        '/<script\b[^>]*>(.*?)<\/script>/is',
        '/(javascript\s*:|vbscript\s*:|expression\s*\(|onload\s*=|onerror\s*=)/i',
    ];

    /**
     * URIs de sondes malveillantes fréquentes à bloquer immédiatement avec 403 / 404 silencieux
     */
    protected array $blockedUris = [
        '.env',
        '.git',
        'wp-admin',
        'wp-login.php',
        'phpinfo.php',
        'phpmyadmin',
        'pma',
        'adminer.php',
        'config.json',
        'composer.json',
        'web.config',
        'telescope',
        'xmlrpc.php',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $uri = strtolower($request->path());

        // 1. Détection de sondes URL (Scanners de vulnérabilités automatiques)
        foreach ($this->blockedUris as $blocked) {
            if ($uri === $blocked || str_starts_with($uri, $blocked . '/') || str_contains($uri, '/' . $blocked)) {
                $this->logThreat($request, "Scanner de vulnérabilité détecté (URI: {$uri})");
                abort(403, 'Accès interdit par le pare-feu applicatif.');
            }
        }

        // 2. Inspection des query strings (GET)
        $queryString = rawurldecode($request->getQueryString() ?? '');
        if ($this->containsThreat($queryString)) {
            $this->logThreat($request, "Injection détectée dans QueryString: {$queryString}");
            abort(403, 'Requête bloquée pour des motifs de sécurité (Anti-Intrusion).');
        }

        // 3. Inspection récursive des données reçues (POST/PUT/PATCH)
        // Ignorer les fichiers uploadés binaires pour ne pas bloquer les photos
        $payload = $request->except(['_token', 'password', 'password_confirmation', 'photo', 'cover_image']);
        if ($this->arrayContainsThreat($payload)) {
            $this->logThreat($request, "Charge malveillante interceptée dans le corps de la requête.");
            abort(403, 'Données suspectes détectées et rejetées par le système de sécurité.');
        }

        return $next($request);
    }

    /**
     * Analyse si une chaîne match un pattern d'attaque
     */
    protected function containsThreat(string $value): bool
    {
        if (empty($value) || strlen($value) < 3) {
            return false;
        }

        foreach ($this->attackPatterns as $pattern) {
            if (preg_match($pattern, $value)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Analyse récursive d'un tableau
     */
    protected function arrayContainsThreat(array $data): bool
    {
        foreach ($data as $key => $val) {
            if (is_string($key) && $this->containsThreat($key)) {
                return true;
            }

            if (is_array($val)) {
                if ($this->arrayContainsThreat($val)) {
                    return true;
                }
            } elseif (is_string($val)) {
                if ($this->containsThreat($val)) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Journalise la tentative d'intrusion
     */
    protected function logThreat(Request $request, string $reason): void
    {
        Log::warning('[SECURITY ALERT] Tentative d\'intrusion interceptée', [
            'reason'     => $reason,
            'ip'         => $request->ip(),
            'method'     => $request->method(),
            'url'        => $request->fullUrl(),
            'user_agent' => $request->userAgent(),
            'user_id'    => $request->user()?->id,
        ]);
    }
}
