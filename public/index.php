<?php

declare(strict_types=1);

use App\Controller\AuthController;
use App\Database\Connection;
use App\Http\Request;
use App\Http\Response;
use App\Middleware\ErrorHandler;
use App\Middleware\Pipeline;
use App\Repository\UserRepository;
use App\Router\Router;
use App\Validator\PasswordPolicy;
use App\Validator\RegistrationValidator;

ini_set('display_errors', '0');
ini_set('log_errors', '1');

require dirname(__DIR__) . '/src/autoload.php';

$router = new Router();
$router->map('POST', '/api/register', static function (Request $request): Response {
    $auth = new AuthController(
        new UserRepository(Connection::fromEnvironment()),
        new RegistrationValidator(new PasswordPolicy()),
    );

    return $auth->register($request);
});
$router->map('POST', '/api/login', static function (Request $request): Response {
    return Response::error(501, 'not_implemented', 'Not implemented');
});

$pipeline = new Pipeline([
    new ErrorHandler(),
]);

$response = $pipeline->handle(
    Request::fromGlobals(),
    static fn (Request $request): Response => $router->dispatch($request),
);
$response->send();
