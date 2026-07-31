<?php

declare(strict_types=1);

use App\Controllers\AuthController;
use App\Controllers\ApplicationController;
use App\Controllers\DashboardController;
use App\Controllers\ExportController;
use App\Controllers\HomeController;
use App\Controllers\InterviewController;
use App\Controllers\KanbanController;
use App\Controllers\ResumeController;
use App\Core\Router;

/** @var Router $router */
$router->get('/', [HomeController::class, 'index']);
$router->get('/register', [AuthController::class, 'showRegister']);
$router->post('/register', [AuthController::class, 'register']);
$router->get('/login', [AuthController::class, 'showLogin']);
$router->post('/login', [AuthController::class, 'login']);
$router->post('/logout', [AuthController::class, 'logout']);
$router->get('/dashboard', [DashboardController::class, 'index']);
$router->get('/kanban', [KanbanController::class, 'index']);
$router->get('/applications/create', [ApplicationController::class, 'create']);
$router->post('/applications', [ApplicationController::class, 'store']);
$router->get('/applications/{id}/edit', [ApplicationController::class, 'edit']);
$router->post('/applications/{id}/update', [ApplicationController::class, 'update']);
$router->post('/applications/{id}/status', [ApplicationController::class, 'changeStatus']);
$router->get('/applications/{id}/interview', [InterviewController::class, 'show']);
$router->post('/applications/{id}/interview', [InterviewController::class, 'save']);
$router->post('/applications/{id}/delete', [ApplicationController::class, 'delete']);
$router->get('/resumes', [ResumeController::class, 'index']);
$router->post('/resumes', [ResumeController::class, 'store']);
$router->get('/resumes/{id}/view', [ResumeController::class, 'preview']);
$router->get('/resumes/{id}/download', [ResumeController::class, 'download']);
$router->post('/resumes/{id}/primary', [ResumeController::class, 'makePrimary']);
$router->post('/resumes/{id}/delete', [ResumeController::class, 'delete']);
$router->get('/exports/applications.csv', [ExportController::class, 'applicationsCsv']);
$router->get('/exports/applications.json', [ExportController::class, 'applicationsJson']);

$router->get('/health', static function (): string {
    header('Content-Type: application/json; charset=utf-8');

    return (string) json_encode([
        'status' => 'ok',
        'app' => config('app.name'),
        'environment' => config('app.environment'),
        'time' => date(DATE_ATOM),
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
});
