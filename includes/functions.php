<?php



$script_dir = dirname($_SERVER['SCRIPT_NAME']);
$doc_root = $_SERVER['DOCUMENT_ROOT'];

define('BASE_URL', '/projet-monkapi/public');

define('APP_SALT', 'vianney-mon-kapi');

function get_ip_hash(): string {
    $ip = $_SERVER['HTTP_X_FORWARDED_FOR']
       ?? $_SERVER['REMOTE_ADDR']
       ?? '0.0.0.0';
    
    $ip = trim(explode(',', $ip)[0]);
    return hash('sha256', $ip . APP_SALT);
}



function h(?string $str):string {
    return htmlspecialchars($str ?? '');
}

function redirect(string $url): never {
    header('Location: ' . $url);
    exit;
}


function date_fr(string $datetime): string {
    $mois = ['','janvier','février','mars','avril','mai','juin',
             'juillet','août','septembre','octobre','novembre','décembre'];
    $ts = strtotime($datetime);
    return date('j', $ts) . ' ' . $mois[(int)date('n', $ts)] . ' ' . date('Y', $ts);
}


function statut_label(string $statut): string {
    return match($statut) {
        'recue'    => 'Reçue',
        'en_etude' => 'en étude',
        'prevue'   => 'Prévue',
        'realisee' => 'Réalisée',
        'refusee'  => 'Refusée',
        default    => $statut,
    };
}

function statut_class(string $statut): string {
    return match($statut) {
        'recue'    => 'badge--grey',
        'en_etude' => 'badge--blue',
        'prevue'   => 'badge--orange',
        'realisee' => 'badge--green',
        'refusee'  => 'badge--red',
        default    => 'badge--blue',
    };
}



function flash_set(string $type, string $message): void {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function flash_get(): ?array {
    if (!empty($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}


function csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_verify(): void {
    $token = $_POST['csrf_token'] ?? '';
    if (!hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
        http_response_code(403);
        die('Token CSRF invalide.');
    }
}
