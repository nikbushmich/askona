<?php

declare(strict_types=1);

use App\Auth\UserSession;
use App\Controller\AuthController;
use App\Controller\CsrfController;
use App\Controller\ProfileController;
use App\Database\LazyConnection;
use App\Http\Request;
use App\Http\Response;
use App\Middleware\AttemptLimit;
use App\Middleware\ErrorHandler;
use App\Middleware\Pipeline;
use App\Middleware\RequireCsrf;
use App\Middleware\RequireUser;
use App\Repository\AuthAttemptRepository;
use App\Repository\UserRepository;
use App\Router\Router;
use App\Validator\LoginValidator;
use App\Validator\PasswordChangeValidator;
use App\Validator\PasswordPolicy;
use App\Validator\ProfileValidator;
use App\Validator\RegistrationValidator;

ini_set('display_errors', '0');
ini_set('log_errors', '1');

require dirname(__DIR__) . '/src/autoload.php';

$db = new LazyConnection();
$attempts = new AuthAttemptRepository($db);
$users = new UserRepository($db);
$session = new UserSession();
$csrf = new RequireCsrf($session);
$requireUser = new RequireUser($session, $users);

$auth = static function () use ($users, $attempts, $session): AuthController {
    return new AuthController(
        $users,
        new RegistrationValidator(new PasswordPolicy()),
        new LoginValidator(),
        new PasswordChangeValidator(new PasswordPolicy()),
        $session,
        $attempts,
    );
};

$profile = static function () use ($users, $session, $attempts): ProfileController {
    return new ProfileController(
        $users,
        new ProfileValidator(),
        $session,
        $attempts,
    );
};

$csrfToken = new CsrfController($session);

$guard = static function (array $middleware, callable $handler): callable {
    $pipeline = new Pipeline($middleware);

    return static function (Request $request) use ($pipeline, $handler): Response {
        return $pipeline->handle($request, $handler);
    };
};

$limit = static function (string $action, bool $record) use ($attempts): AttemptLimit {
    return new AttemptLimit($attempts, $action, $record);
};

$router = new Router();
$router->map('GET', '/api/csrf', $guard(
    [$limit(AuthAttemptRepository::CSRF, true)],
    static function (Request $request) use ($csrfToken): Response {
        return $csrfToken->show();
    },
));
$router->map('POST', '/api/register', $guard(
    [$csrf, $limit(AuthAttemptRepository::REGISTER, false)],
    static function (Request $request) use ($auth): Response {
        return $auth()->register($request);
    },
));
$router->map('POST', '/api/login', $guard(
    [$csrf, $limit(AuthAttemptRepository::LOGIN, false)],
    static function (Request $request) use ($auth): Response {
        return $auth()->login($request);
    },
));
$router->map('POST', '/api/logout', $guard(
    [$csrf],
    static function (Request $request) use ($auth): Response {
        return $auth()->logout();
    },
));
$router->map('GET', '/api/me', $guard(
    [$requireUser],
    static function (Request $request) use ($profile): Response {
        return $profile()->show();
    },
));
$router->map('PATCH', '/api/me', $guard(
    [$requireUser, $csrf, $limit(AuthAttemptRepository::PROFILE, false)],
    static function (Request $request) use ($profile): Response {
        return $profile()->update($request);
    },
));
$router->map('PATCH', '/api/me/password', $guard(
    [$requireUser, $csrf, $limit(AuthAttemptRepository::PASSWORD, false)],
    static function (Request $request) use ($auth): Response {
        return $auth()->changePassword($request);
    },
));
$router->map('DELETE', '/api/me', $guard(
    [$requireUser, $csrf, $limit(AuthAttemptRepository::DELETE, false)],
    static function (Request $request) use ($profile): Response {
        return $profile()->delete($request);
    },
));

$pipeline = new Pipeline([
    new ErrorHandler(),
]);

$response = $pipeline->handle(
    Request::fromGlobals(),
    static fn (Request $request): Response => $router->dispatch($request),
);
$response->send();
