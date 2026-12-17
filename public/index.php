<?php

declare(strict_types=1);

use App\Auth\UserSession;
use App\Controller\AuthController;
use App\Database\LazyConnection;
use App\Http\Request;
use App\Http\Response;
use App\Middleware\ErrorHandler;
use App\Middleware\Pipeline;
use App\Repository\UserRepository;
use App\Router\Router;
use App\Validator\LoginValidator;
use App\Validator\PasswordPolicy;
use App\Validator\RegistrationValidator;

ini_set('display_errors', '0');
ini_set('log_errors', '1');

require dirname(__DIR__) . '/src/autoload.php';

$auth = static function (): AuthController {
    return new AuthController(
        new UserRepository(new LazyConnection()),
        new RegistrationValidator(new PasswordPolicy()),
        new LoginValidator(),
        new UserSession(),
    );
};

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

$pipeline = new Pipeline([
    new ErrorHandler(),
]);

$response = $pipeline->handle(
    Request::fromGlobals(),
    static fn (Request $request): Response => $router->dispatch($request),
);
$response->send();
