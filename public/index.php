<?php

declare(strict_types=1);

use App\Auth\UserSession;
use App\Controller\AuthController;
use App\Controller\ProfileController;
use App\Database\LazyConnection;
use App\Http\Request;
use App\Http\Response;
use App\Middleware\ErrorHandler;
use App\Middleware\Pipeline;
use App\Middleware\RequireUser;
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

$auth = static function (): AuthController {
    return new AuthController(
        new UserRepository(new LazyConnection()),
        new RegistrationValidator(new PasswordPolicy()),
        new LoginValidator(),
        new PasswordChangeValidator(new PasswordPolicy()),
        new UserSession(),
    );
};

$profile = static function (): ProfileController {
    return new ProfileController(
        new UserRepository(new LazyConnection()),
        new ProfileValidator(),
        new UserSession(),
    );
};

$requireUser = new RequireUser(new UserSession());

$router = new Router();
$router->map('POST', '/api/register', static function (Request $request) use ($auth): Response {
    return $auth()->register($request);
});
$router->map('POST', '/api/login', static function (Request $request) use ($auth): Response {
    return $auth()->login($request);
});
$router->map('POST', '/api/logout', static function () use ($auth): Response {
    return $auth()->logout();
});
$router->map('GET', '/api/me', static function (Request $request) use ($profile, $requireUser): Response {
    return $requireUser->process($request, static function () use ($profile): Response {
        return $profile()->show();
    });
});
$router->map('PATCH', '/api/me', static function (Request $request) use ($profile, $requireUser): Response {
    return $requireUser->process($request, static function (Request $request) use ($profile): Response {
        return $profile()->update($request);
    });
});
$router->map('PATCH', '/api/me/password', static function (Request $request) use ($auth, $requireUser): Response {
    return $requireUser->process($request, static function (Request $request) use ($auth): Response {
        return $auth()->changePassword($request);
    });
});
$router->map('DELETE', '/api/me', static function (Request $request) use ($profile, $requireUser): Response {
    return $requireUser->process($request, static function (Request $request) use ($profile): Response {
        return $profile()->delete($request);
    });
});

$pipeline = new Pipeline([
    new ErrorHandler(),
]);

$response = $pipeline->handle(
    Request::fromGlobals(),
    static fn (Request $request): Response => $router->dispatch($request),
);
$response->send();
