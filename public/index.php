<?php
// public/index.php

// Aucune trace technique n'est renvoyée au client en cas d'exception non gérée
set_exception_handler(function (Throwable $e): void {
    error_log((string)$e);
    $isApi = str_starts_with($_SERVER['REQUEST_URI'] ?? '', '/api/')
        || str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json');
    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: ' . ($isApi ? 'application/json' : 'text/plain; charset=utf-8'));
    }
    echo $isApi
        ? json_encode(['success' => false, 'error' => 'Erreur interne'])
        : 'Une erreur interne est survenue.';
});

require __DIR__ . '/../src/autoload.php';

ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');
ini_set('session.gc_maxlifetime', '28800');
session_set_cookie_params([
    'lifetime' => 0,
    'path'     => '/',
    'secure'   => Request::isHttps(),
    'httponly' => true,
    'samesite' => 'Lax',
]);
// L'API des écrans de salle n'utilise pas de session (clé d'API) : on évite d'en créer une à chaque appel
$isRoomDisplayApi = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) === '/api/room-display';
if (!$isRoomDisplayApi) {
    session_start();
}
Language::init();

// Timezone
$appConfig = require __DIR__ . '/../config/app.php';
date_default_timezone_set($appConfig['timezone']);

// On permet de passer la date en GET pour avoir des liens directs vers une date
if (isset($_GET['date']) && Validator::isDate($_GET['date'])) {
    $_SESSION['selected_date'] = $_GET['date'];
}
// Utiliser la date en session ou par défaut celle d'aujourd'hui
$selectedDate = $_SESSION['selected_date'] ?? date('Y-m-d');

$config = require __DIR__ . '/../config/database.php';
$db = new PDO($config['dsn'], $config['username'], $config['password'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH); $method = $_SERVER['REQUEST_METHOD'];

// Gestion suppression via POST avec _method=DELETE
$originalMethod = $_SERVER['REQUEST_METHOD'];
if ($originalMethod === 'POST' && isset($_POST['_method'])) {
    $override = strtoupper((string)$_POST['_method']);
    if (in_array($override, ['PUT', 'DELETE'], true)) {
        $_SERVER['REQUEST_METHOD'] = $override;
        $method = $override;
    }
}

// Jeton CSRF exigé sur toute requête modifiante authentifiée
// (login et liens d'annulation par jeton restent exemptés)
$csrfExempt = $uri === '/login' || preg_match('#^/(room-)?booking/cancel/[a-f0-9]{64}$#', $uri);
if (!in_array($originalMethod, ['GET', 'HEAD', 'OPTIONS'], true) && !$csrfExempt) {
    CsrfMiddleware::check();
}

if ($uri === '/login') { $c = new AuthController($db); if ($method==='GET') $c->showLogin(); else $c->handleLogin(); exit; }
if ($uri === '/logout') { (new AuthController($db))->logout(); exit; }
if (preg_match('#^/booking/cancel/([a-f0-9]{64})$#', $uri, $m)) { $c = new BookingCancelController($db); if ($method==='GET') $c->showConfirmation($m[1]); else $c->executeCancel($m[1]); exit; }
if (preg_match('#^/room-booking/cancel/([a-f0-9]{64})$#', $uri, $m)) { $c = new RoomBookingCancelController($db); if ($method === 'GET') {$c->showConfirmation($m[1]); } else { $c->executeCancel($m[1]); } exit; }

if ($isRoomDisplayApi && $method === 'GET') { (new RoomDisplayApiController($db))->show(); exit; }

// Routes admin
if (str_starts_with($uri, '/admin') || str_starts_with($uri, '/api/admin')) {
    AdminMiddleware::check();
    match (true) {
        // Pages admin
        $uri==='/admin' => (new AdminDashboardController($db))->index(),
        $uri==='/admin/floors' => (new AdminFloorController($db))->index(),
        $uri==='/admin/sectors' => (new AdminSectorController($db))->index(),
        preg_match('#^/admin/sectors/(\d+)/plan$#',$uri,$m)===1 => (new AdminSectorController($db))->editPlan((int)$m[1]),
        $uri==='/admin/offices' => (new AdminOfficeController($db))->index(),
        $uri==='/admin/teams' => (new AdminTeamController($db))->index(),
        $uri==='/admin/rooms' => (new AdminRoomController($db))->index(),
        $uri==='/admin/assignments' => (new AdminAssignmentController($db))->index(),
        $uri==='/admin/bookings' => (new AdminBookingController($db))->index(),
        $uri==='/admin/access' => (new AdminAccessController($db))->index(),
        $uri==='/admin/logs' => (new AdminLogsController($db))->index(),

        // API Sectors
        $uri==='/api/admin/sectors' && $method==='GET' => (new AdminSectorController($db))->list(),
        $uri==='/api/admin/sectors' && $method==='POST' => (new AdminSectorController($db))->create(),
        $uri==='/api/admin/offices' && $method==='POST' => (new AdminOfficeController($db))->create(),
        preg_match('#^/api/admin/sectors/(\d+)$#',$uri,$m)===1 && $method==='PUT' => (new AdminSectorController($db))->update((int)$m[1]),
        preg_match('#^/api/admin/sectors/(\d+)$#',$uri,$m)===1 && $method==='DELETE' => (new AdminSectorController($db))->delete((int)$m[1]),
        preg_match('#^/api/admin/sectors/(\d+)/plan$#',$uri,$m)===1 && $method==='GET' => (new AdminSectorController($db))->getPlan((int)$m[1]),
        preg_match('#^/api/admin/sectors/(\d+)/plan$#',$uri,$m)===1 && $method==='PUT' => (new AdminSectorController($db))->savePlan((int)$m[1]),
        preg_match('#^/api/admin/sectors/(\d+)/sync-desks$#',$uri,$m)===1 && $method==='POST' => (new AdminSectorController($db))->syncDesks((int)$m[1]),

        // API Offices
        $uri==='/api/admin/offices' && $method==='GET' => (new AdminOfficeController($db))->list(),
        preg_match('#^/api/admin/offices/(\d+)$#',$uri,$m)===1 && $method==='PUT' => (new AdminOfficeController($db))->update((int)$m[1]),
        preg_match('#^/api/admin/offices/(\d+)$#',$uri,$m)===1 && $method==='DELETE' => (new AdminOfficeController($db))->delete((int)$m[1]),
        preg_match('#^/api/admin/offices/(\d+)/flex-slots$#',$uri,$m)===1 && $method==='GET' => (new AdminOfficeController($db))->getFlexSlots((int)$m[1]),
        preg_match('#^/api/admin/offices/(\d+)/flex-slots$#',$uri,$m)===1 && $method==='PUT' => (new AdminOfficeController($db))->saveFlexSlots((int)$m[1]),
        preg_match('#^/api/admin/offices/(\d+)/restrictions$#',$uri,$m)===1 && $method==='GET' => (new AdminOfficeController($db))->getRestrictions((int)$m[1]),
        preg_match('#^/api/admin/offices/(\d+)/restrictions$#',$uri,$m)===1 && $method==='PUT' => (new AdminOfficeController($db))->saveRestrictions((int)$m[1]),

        // API Teams
        $uri==='/api/admin/teams' && $method==='GET' => (new AdminTeamController($db))->list(),
        $uri==='/api/admin/teams' && $method==='POST' => (new AdminTeamController($db))->create(),
        preg_match('#^/api/admin/teams/(\d+)$#',$uri,$m)===1 && $method==='PUT' => (new AdminTeamController($db))->update((int)$m[1]),
        preg_match('#^/api/admin/teams/(\d+)$#',$uri,$m)===1 && $method==='DELETE' => (new AdminTeamController($db))->delete((int)$m[1]),

        // API Rooms
        $uri==='/api/admin/rooms' && $method==='GET' => (new AdminRoomController($db))->list(),
        $uri==='/api/admin/rooms' && $method==='POST' => (new AdminRoomController($db))->create(),
        preg_match('#^/api/admin/rooms/(\d+)$#',$uri,$m)===1 && $method==='PUT' => (new AdminRoomController($db))->update((int)$m[1]),
        preg_match('#^/api/admin/rooms/(\d+)$#',$uri,$m)===1 && $method==='DELETE' => (new AdminRoomController($db))->delete((int)$m[1]),

        // API Floors
        $uri==='/api/admin/floors' && $method==='GET' => (new AdminFloorController($db))->list(),
        preg_match('#^/api/admin/floors/(\d+)/sectors$#',$uri,$m)===1 && $method==='GET' => (new AdminFloorController($db))->getSectorsByFloor((int)$m[1]),
        $uri==='/api/admin/floors' && $method==='POST' => (new AdminFloorController($db))->create(),
        preg_match('#^/api/admin/floors/(\d+)$#',$uri,$m)===1 && $method==='PUT' => (new AdminFloorController($db))->update((int)$m[1]),
        preg_match('#^/api/admin/floors/(\d+)$#',$uri,$m)===1 && $method==='DELETE' => (new AdminFloorController($db))->delete((int)$m[1]),

        // API Assignments
        $uri==='/api/admin/assignments' && $method==='GET' => (new AdminAssignmentController($db))->list(),
        $uri==='/api/admin/assignments' && $method==='POST' => (new AdminAssignmentController($db))->create(),
        preg_match('#^/api/admin/assignments/(\d+)$#',$uri,$m)===1 && $method==='PUT' => (new AdminAssignmentController($db))->update((int)$m[1]),
        preg_match('#^/api/admin/assignments/(\d+)$#',$uri,$m)===1 && $method==='DELETE' => (new AdminAssignmentController($db))->delete((int)$m[1]),

        // API Access
        $uri==='/api/admin/access' && $method==='GET' => (new AdminAccessController($db))->list(),
        $uri==='/api/admin/access' && $method==='POST' => (new AdminAccessController($db))->create(),
        preg_match('#^/api/admin/access/(\d+)$#',$uri,$m)===1 && $method==='DELETE' => (new AdminAccessController($db))->delete((int)$m[1]),

        // API Bookings
        $uri==='/api/admin/bookings' && $method==='GET' => (new AdminBookingController($db))->list(),
        preg_match('#^/api/admin/bookings/(\d+)/cancel$#',$uri,$m)===1 && $method==='POST' => (new AdminBookingController($db))->cancel((int)$m[1]),
        preg_match('#^/api/admin/room-bookings/(\d+)/cancel$#',$uri,$m)===1 && $method==='POST' => (new AdminBookingController($db))->cancelRoom((int)$m[1]),

        default => http_response_code(404) && exit('Route admin non trouvée'),
    }; exit;
}

// Routes publiques
AuthMiddleware::check();
match (true) {
    $uri==='/' || $uri==='/dashboard' => (new DashboardController($db))->index(),
    preg_match('#^/floor/(\d+)$#',$uri,$m)===1 => (new FloorController($db))->show((int)$m[1]),
    preg_match('#^/sector/(\d+)$#',$uri,$m)===1 => (new SectorController($db))->show((int)$m[1]),
    $uri==='/api/offices' && $method==='GET' => (new SectorController($db))->apiGetOffices(),
    $uri==='/api/office-details' && $method==='GET' => (new SectorController($db))->apiGetOfficeDetails(),
    $uri==='/api/search' && $method==='GET' => (new SearchController($db))->search(),
    $uri==='/api/booking' && $method==='POST' => (new BookingApiController($db))->create(),
    preg_match('#^/api/booking/(\d+)$#',$uri,$m)===1 && $method==='DELETE' => (new BookingApiController($db))->cancel((int)$m[1]),
    $uri==='/api/room-details' && $method==='GET' => (new SectorController($db))->apiGetRoomDetails(),
    $uri==='/api/room-booking' && $method==='POST' => (new BookingApiController($db))->createRoomBooking(),
    preg_match('#^/api/room-booking/(\d+)$#',$uri,$m)===1 && $method==='DELETE' => (new BookingApiController($db))->cancelRoomBooking((int)$m[1]),
    // Profil utilisateur
    preg_match('#^/profile$#', $uri) === 1 && $method === 'GET' => (new ProfileController($db))->index(),
    preg_match('#^/api/profile/remote-work-days$#', $uri) === 1 && $method === 'POST' => (new ProfileController($db))->updateRemoteWorkDays(),
    preg_match('#^/api/profile/absence$#', $uri) === 1 && $method === 'POST' => (new ProfileController($db))->saveAbsence(),
    preg_match('#^/api/profile/absence$#', $uri) === 1 && $method === 'DELETE' => (new ProfileController($db))->deleteAbsence(),
    preg_match('#^/api/profile/locale$#', $uri) === 1 && $method === 'POST' => (new ProfileController($db))->updateLocale(),
    // Date
    preg_match('#^/api/set-selected-date$#', $uri) === 1 && $method === 'POST' => (function() {
        header('Content-Type: application/json');
        $date = $_POST['date'] ?? '';
        if (Validator::isDate($date)) {
            $_SESSION['selected_date'] = $date;
            echo json_encode(['success' => true]);
        } else {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Date invalide']);
        }
    })(),
    default => http_response_code(404) && exit('Page non trouvée'),
};

?>