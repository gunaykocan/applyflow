<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Csrf;
use App\Core\Database;
use App\Core\Session;
use App\Core\View;
use App\Models\Application;
use App\Models\ApplicationActivity;
use App\Models\ApplicationRequirement;
use App\Models\InterviewPreparation;
use DateTimeImmutable;
use Throwable;

final class InterviewController extends Controller
{
    public function show(string $id): void
    {
        $user = $this->requireUser();
        $applicationId = $this->validId($id);
        $application = (new Application())->findForUser($applicationId, $user['id']);

        if ($application === null) {
            $this->notFound();
        }

        $preparation = (new InterviewPreparation())->findForApplication($applicationId, $user['id']);

        $this->view('interviews/show', [
            'pageTitle' => 'Mülakat hazırlığı',
            'application' => $application,
            'preparation' => $preparation,
            'progress' => InterviewPreparation::progress($preparation),
            'requirements' => (new ApplicationRequirement())->forApplication($applicationId, $user['id']),
            'requirementStatuses' => ApplicationRequirement::STATUS_LABELS,
            'interviewTypes' => InterviewPreparation::TYPE_LABELS,
            'errors' => Session::get('interview_errors', []),
            'oldInput' => Session::get('interview_old_input', []),
        ]);
    }

    public function save(string $id): void
    {
        $user = $this->requireUser();
        $applicationId = $this->validId($id);
        $redirectPath = '/applications/' . $applicationId . '/interview';

        if (! Csrf::validate($_POST['_token'] ?? null)) {
            Session::flash('error', 'Formun süresi doldu. Mülakat notlarını kontrol edip yeniden dene.');
            redirect($redirectPath);
        }

        $application = (new Application())->findForUser($applicationId, $user['id']);

        if ($application === null) {
            $this->notFound();
        }

        [$data, $errors] = $this->validatedData();
        $oldInput = $_POST;
        unset($oldInput['_token']);
        Session::flash('interview_old_input', $oldInput);

        if ($errors !== []) {
            Session::flash('interview_errors', $errors);
            redirect($redirectPath);
        }

        try {
            $connection = Database::connection();
            $connection->beginTransaction();
            (new InterviewPreparation())->upsertForApplication($applicationId, $user['id'], $data);
            (new ApplicationActivity())->record(
                $applicationId,
                $user['id'],
                ApplicationActivity::INTERVIEW_PREPARED,
                (string) $application['status'],
                (string) $application['status'],
                'Mülakat brifingi güncellendi.'
            );
            $connection->commit();
            Session::forget('interview_old_input');
            Session::forget('interview_errors');
            Session::flash('success', 'Mülakat brifingi kaydedildi. Hazırlık notların tek yerde.');
        } catch (Throwable $exception) {
            if (isset($connection) && $connection->inTransaction()) {
                $connection->rollBack();
            }

            error_log($exception->__toString());
            Session::flash('error', 'Mülakat brifingi kaydedilemedi. Tekrar deneyebilirsin.');
        }

        redirect($redirectPath);
    }

    /** @return array{0: array<string, mixed>, 1: array<string, string>} */
    private function validatedData(): array
    {
        $interviewType = trim((string) ($_POST['interview_type'] ?? 'hr'));
        $scheduledInput = trim((string) ($_POST['scheduled_at'] ?? ''));
        $interviewerName = trim((string) ($_POST['interviewer_name'] ?? ''));
        $interviewerRole = trim((string) ($_POST['interviewer_role'] ?? ''));
        $meetingUrl = trim((string) ($_POST['meeting_url'] ?? ''));
        $confidenceInput = trim((string) ($_POST['confidence'] ?? '3'));
        $errors = [];

        if (! in_array($interviewType, InterviewPreparation::TYPES, true)) {
            $errors['interview_type'] = 'Geçerli bir görüşme türü seç.';
        }

        $scheduledAt = null;

        if ($scheduledInput !== '') {
            $scheduled = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $scheduledInput);

            if (! $scheduled instanceof DateTimeImmutable || $scheduled->format('Y-m-d\TH:i') !== $scheduledInput) {
                $errors['scheduled_at'] = 'Geçerli bir görüşme tarihi ve saati seç.';
            } else {
                $scheduledAt = $scheduled->format('Y-m-d H:i:s');
            }
        }

        if (mb_strlen($interviewerName) > 120) {
            $errors['interviewer_name'] = 'Görüşmeci adı en fazla 120 karakter olabilir.';
        }

        if (mb_strlen($interviewerRole) > 160) {
            $errors['interviewer_role'] = 'Görüşmeci rolü en fazla 160 karakter olabilir.';
        }

        $meetingScheme = strtolower((string) parse_url($meetingUrl, PHP_URL_SCHEME));

        if ($meetingUrl !== '' && (
            mb_strlen($meetingUrl) > 2048
            || ! filter_var($meetingUrl, FILTER_VALIDATE_URL)
            || ! in_array($meetingScheme, ['http', 'https'], true)
        )) {
            $errors['meeting_url'] = 'http veya https ile başlayan geçerli bir görüşme bağlantısı gir.';
        }

        $textFields = [
            'company_research' => ['label' => 'Şirket ve rol araştırması', 'limit' => 5000],
            'role_pitch' => ['label' => 'Kısa tanıtım', 'limit' => 2500],
            'star_story' => ['label' => 'STAR hikâyesi', 'limit' => 5000],
            'technical_focus' => ['label' => 'Teknik odak', 'limit' => 5000],
            'questions_to_ask' => ['label' => 'Sorulacak sorular', 'limit' => 5000],
            'closing_notes' => ['label' => 'Görüşme sonrası notları', 'limit' => 5000],
        ];
        $normalizedText = [];

        foreach ($textFields as $field => $rules) {
            $value = trim((string) ($_POST[$field] ?? ''));

            if (mb_strlen($value) > $rules['limit']) {
                $errors[$field] = $rules['label'] . ' en fazla ' . number_format($rules['limit'], 0, ',', '.') . ' karakter olabilir.';
            }

            $normalizedText[$field] = $value !== '' ? $value : null;
        }

        $confidence = ctype_digit($confidenceInput) ? (int) $confidenceInput : 0;

        if ($confidence < 1 || $confidence > 5) {
            $errors['confidence'] = 'Hazırlık hissi 1 ile 5 arasında olmalı.';
            $confidence = 3;
        }

        return [array_merge([
            'interview_type' => $interviewType,
            'scheduled_at' => $scheduledAt,
            'interviewer_name' => $interviewerName !== '' ? $interviewerName : null,
            'interviewer_role' => $interviewerRole !== '' ? $interviewerRole : null,
            'meeting_url' => $meetingUrl !== '' ? $meetingUrl : null,
            'confidence' => $confidence,
        ], $normalizedText), $errors];
    }

    /** @return array{id: int, name: string, email: string} */
    private function requireUser(): array
    {
        $user = auth_user();

        if ($user === null) {
            Session::flash('error', 'Mülakat hazırlığını yönetmek için önce giriş yap.');
            redirect('/login');
        }

        return $user;
    }

    private function validId(string $id): int
    {
        if (! ctype_digit($id) || (int) $id < 1) {
            $this->notFound();
        }

        return (int) $id;
    }

    private function notFound(): void
    {
        http_response_code(404);
        View::render('errors/404', ['pageTitle' => 'Başvuru bulunamadı']);
        exit;
    }
}
