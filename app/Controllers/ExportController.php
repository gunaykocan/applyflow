<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Session;
use App\Models\Application;
use App\Models\ApplicationRequirement;
use App\Models\InterviewPreparation;

final class ExportController extends Controller
{
    public function applicationsCsv(): void
    {
        $user = $this->requireUser();
        $applications = (new Application())->searchForUser($user['id']);
        $interviewPreparations = (new InterviewPreparation())->forUserIndexed($user['id']);
        $filename = 'applyflow-applications-' . date('Y-m-d') . '.csv';

        header('Content-Type: text/csv; charset=UTF-8');
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, no-store, max-age=0');
        header('Content-Disposition: attachment; filename="' . $filename . '"');

        $output = fopen('php://output', 'wb');

        if ($output === false) {
            http_response_code(500);
            exit;
        }

        fwrite($output, "\xEF\xBB\xBF");
        fputcsv($output, [
            'Şirket', 'Pozisyon', 'Aşama', 'Kullanılan CV', 'İlan bağlantısı',
            'Konum', 'Çalışma modeli', 'Çalışma türü', 'Başvuru tarihi',
            'Takip tarihi', 'Görüşme türü', 'Görüşme zamanı', 'Mülakat hazırlığı (%)',
            'Hazır beklenti', 'Toplam beklenti', 'İlan metni', 'Notlar',
        ], ',', '"', '');

        foreach ($applications as $application) {
            $interviewPreparation = $interviewPreparations[(int) $application['id']] ?? null;
            $interviewProgress = InterviewPreparation::progress($interviewPreparation);
            fputcsv($output, array_map([$this, 'safeCsvValue'], [
                $application['company_name'],
                $application['position'],
                $application['status'],
                $application['resume_title'] ?? '',
                $application['job_url'] ?? '',
                $application['location'] ?? '',
                $application['work_model'] ?? '',
                $application['employment_type'] ?? '',
                $application['application_date'] ?? '',
                $application['follow_up_date'] ?? '',
                $interviewPreparation['interview_type'] ?? '',
                $interviewPreparation['scheduled_at'] ?? '',
                $interviewProgress['percentage'],
                $application['requirement_ready'] ?? 0,
                $application['requirement_total'] ?? 0,
                $application['job_description'] ?? '',
                $application['notes'] ?? '',
            ]), ',', '"', '');
        }

        fclose($output);
        exit;
    }

    public function applicationsJson(): void
    {
        $user = $this->requireUser();
        $applications = (new Application())->searchForUser($user['id']);
        $requirementModel = new ApplicationRequirement();        $interviewPreparations = (new InterviewPreparation())->forUserIndexed($user['id']);
        $exportedApplications = [];

        foreach ($applications as $application) {
            $requirements = array_map(
                static fn (array $requirement): array => [
                    'content' => $requirement['content'],
                    'status' => $requirement['status'],
                    'sort_order' => (int) $requirement['sort_order'],
                ],
                $requirementModel->forApplication(
                    (int) $application['id'],
                    $user['id']
                )
            );
            $interviewPreparation = $interviewPreparations[(int) $application['id']] ?? null;
            $interviewExport = null;

            if (is_array($interviewPreparation)) {
                $interviewExport = [
                    'interview_type' => $interviewPreparation['interview_type'],
                    'scheduled_at' => $interviewPreparation['scheduled_at'],
                    'interviewer_name' => $interviewPreparation['interviewer_name'],
                    'interviewer_role' => $interviewPreparation['interviewer_role'],
                    'meeting_url' => $interviewPreparation['meeting_url'],
                    'company_research' => $interviewPreparation['company_research'],
                    'role_pitch' => $interviewPreparation['role_pitch'],
                    'star_story' => $interviewPreparation['star_story'],
                    'technical_focus' => $interviewPreparation['technical_focus'],
                    'questions_to_ask' => $interviewPreparation['questions_to_ask'],
                    'closing_notes' => $interviewPreparation['closing_notes'],
                    'confidence' => (int) $interviewPreparation['confidence'],
                    'progress' => InterviewPreparation::progress($interviewPreparation),
                ];
            }

            $exportedApplications[] = [
                'company_name' => $application['company_name'],
                'position' => $application['position'],
                'status' => $application['status'],
                'job_url' => $application['job_url'],
                'job_description' => $application['job_description'],
                'employment_type' => $application['employment_type'],
                'work_model' => $application['work_model'],
                'location' => $application['location'],
                'salary_expectation' => $application['salary_expectation'],
                'currency' => $application['currency'],
                'application_date' => $application['application_date'],
                'deadline' => $application['deadline'],
                'follow_up_date' => $application['follow_up_date'],
                'notes' => $application['notes'],
                'resume_title' => $application['resume_title'] ?? null,
                'requirements' => $requirements,
                'interview_preparation' => $interviewExport,
                'created_at' => $application['created_at'],
                'updated_at' => $application['updated_at'],
            ];
        }

        header('Content-Type: application/json; charset=UTF-8');
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, no-store, max-age=0');
        header('Content-Disposition: attachment; filename="applyflow-applications-' . date('Y-m-d') . '.json"');

        echo json_encode([
            'exported_at' => date(DATE_ATOM),
            'application_count' => count($exportedApplications),
            'applications' => $exportedApplications,
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        exit;
    }

    private function safeCsvValue(mixed $value): string
    {
        $value = (string) $value;

        if (preg_match('/^[=+\-@]/u', ltrim($value)) === 1) {
            return "'" . $value;
        }

        return $value;
    }

    /** @return array{id: int, name: string, email: string} */
    private function requireUser(): array
    {
        $user = auth_user();

        if ($user === null) {
            Session::flash('error', 'Verilerini dışa aktarmak için önce giriş yap.');
            redirect('/login');
        }

        return $user;
    }
}
