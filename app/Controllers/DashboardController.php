<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Models\Application;
use App\Models\ApplicationActivity;

final class DashboardController extends Controller
{
    public function index(): void
    {
        $user = auth_user();

        if ($user === null) {
            redirect('/login');
        }

        $query = mb_substr(trim((string) ($_GET['q'] ?? '')), 0, 100);
        $status = trim((string) ($_GET['status'] ?? ''));

        if (! in_array($status, Application::STATUSES, true)) {
            $status = '';
        }

        $applications = new Application();
        $counts = $applications->countsByStatusForUser($user['id']);
        $statusOptions = ApplicationController::statusOptions();
        $stages = [];

        foreach (['saved', 'applied', 'hr_interview', 'technical_interview', 'offer'] as $stage) {
            $stages[] = [
                'value' => $stage,
                'label' => $statusOptions[$stage],
                'short' => match ($stage) {
                    'saved' => 'K',
                    'applied' => 'B',
                    'hr_interview' => 'İK',
                    'technical_interview' => 'T',
                    default => '✓',
                },
                'count' => $counts[$stage] ?? 0,
            ];
        }

        $this->view('dashboard/index', [
            'pageTitle' => 'Başvuru merkezi',
            'applications' => $applications->searchForUser($user['id'], $query, $status),
            'summary' => $applications->summaryForUser($user['id']),
            'analytics' => $applications->analyticsForUser($user['id']),
            'upcoming' => $applications->upcomingForUser($user['id']),
            'activities' => (new ApplicationActivity())->recentForUser($user['id'], 8),
            'stages' => $stages,
            'statusOptions' => $statusOptions,
            'query' => $query,
            'selectedStatus' => $status,
        ]);
    }
}
