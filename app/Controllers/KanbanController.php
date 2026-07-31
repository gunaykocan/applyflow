<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Models\Application;
use App\Models\InterviewPreparation;

final class KanbanController extends Controller
{
    public function index(): void
    {
        $user = auth_user();

        if ($user === null) {
            redirect('/login');
        }

        $statusOptions = ApplicationController::statusOptions();
        $applications = (new Application())->searchForUser($user['id']);
        $preparations = (new InterviewPreparation())->forUserIndexed($user['id']);
        $columns = [];
        $preparationProgress = [];

        foreach (Application::STATUSES as $status) {
            $columns[$status] = [];
        }

        foreach ($applications as $application) {
            $status = in_array($application['status'], Application::STATUSES, true)
                ? (string) $application['status']
                : 'saved';
            $applicationId = (int) $application['id'];
            $columns[$status][] = $application;
            $preparationProgress[$applicationId] = InterviewPreparation::progress(
                $preparations[$applicationId] ?? null
            );
        }

        $this->view('kanban/index', [
            'pageTitle' => 'Kanban akışı',
            'columns' => $columns,
            'statusOptions' => $statusOptions,
            'statusOrder' => Application::STATUSES,
            'preparationProgress' => $preparationProgress,
            'totalApplications' => count($applications),
        ]);
    }
}
