<?php
declare(strict_types=1);
require __DIR__ . '/app/bootstrap.php';
(new App\Core\Router())->dispatch(current_route(), require ROOT . '/app/routes.php');
