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
use App\Models\Resume;
use DateTimeImmutable;
use Throwable;

final class ApplicationController extends Controller
{
    /** @return array<string, string> */
    public static function statusOptions(): array
    {
        return [
            'saved' => 'Kaydedildi',
            'applied' => 'Başvuruldu',
            'hr_interview' => 'İK görüşmesi',
            'technical_interview' => 'Teknik görüşme',
            'offer' => 'Teklif',
            'rejected' => 'Olumsuz',
            'withdrawn' => 'Geri çekildi',
        ];
    }

    public function create(): void
    {
        $user = $this->requireUser();
        $this->view('applications/form', [
            'pageTitle' => 'Yeni başvuru',
            'application' => [],
            'statusOptions' => self::statusOptions(),
            'employmentTypes' => $this->employmentTypes(),
            'workModels' => $this->workModels(),
            'resumes' => (new Resume())->allForUser($user['id']),
            'requirements' => [],
            'requirementStatuses' => ApplicationRequirement::STATUS_LABELS,
            'formAction' => url('/applications'),
            'submitLabel' => 'Başvuruyu kaydet',
            'formMode' => 'create',
        ]);
    }

    public function store(): void
    {
        $user = $this->requireUser();
        $this->verifyCsrf('/applications/create');
        [$data, $requirements, $errors] = $this->validatedData($user['id']);
        Session::flash('old_input', $_POST);

        if ($errors !== []) {
            Session::flash('errors', $errors);
            redirect('/applications/create');
        }

        try {
            $connection = Database::connection();
            $connection->beginTransaction();
            $applicationId = (new Application())->create($user['id'], $data);
            (new ApplicationRequirement())->syncForApplication($applicationId, $user['id'], $requirements);
            (new ApplicationActivity())->record(
                $applicationId,
                $user['id'],
                ApplicationActivity::CREATED,
                null,
                (string) $data['status'],
                'Başvuru rotaya eklendi.'
            );
            $connection->commit();
            Session::forget('old_input');
            Session::flash('success', 'Başvuru rotana eklendi. Sıradaki adımın artık görünür.');
            redirect('/dashboard');
        } catch (Throwable $exception) {
            if (isset($connection) && $connection->inTransaction()) {
                $connection->rollBack();
            }

            error_log($exception->__toString());
            Session::flash('error', 'Başvuru kaydedilemedi. Bilgileri kontrol edip yeniden dene.');
            redirect('/applications/create');
        }
    }

    public function edit(string $id): void
    {
        $user = $this->requireUser();
        $applicationId = $this->validId($id);
        $application = (new Application())->findForUser($applicationId, $user['id']);

        if ($application === null) {
            $this->notFound();
        }

        $this->view('applications/form', [
            'pageTitle' => 'Başvuruyu düzenle',
            'application' => $application,
            'statusOptions' => self::statusOptions(),
            'employmentTypes' => $this->employmentTypes(),
            'workModels' => $this->workModels(),
            'resumes' => (new Resume())->allForUser($user['id']),
            'requirements' => (new ApplicationRequirement())->forApplication($applicationId, $user['id']),
            'requirementStatuses' => ApplicationRequirement::STATUS_LABELS,
            'formAction' => url('/applications/' . $applicationId . '/update'),
            'submitLabel' => 'Değişiklikleri kaydet',
            'formMode' => 'edit',
        ]);
    }

    public function update(string $id): void
    {
        $user = $this->requireUser();
        $applicationId = $this->validId($id);
        $redirectPath = '/applications/' . $applicationId . '/edit';
        $this->verifyCsrf($redirectPath);
        $applications = new Application();
        $existingApplication = $applications->findForUser($applicationId, $user['id']);

        if ($existingApplication === null) {
            $this->notFound();
        }

        [$data, $requirements, $errors] = $this->validatedData($user['id']);
        Session::flash('old_input', $_POST);

        if ($errors !== []) {
            Session::flash('errors', $errors);
            redirect($redirectPath);
        }

        try {
            $connection = Database::connection();
            $connection->beginTransaction();
            $applications->updateForUser($applicationId, $user['id'], $data);
            (new ApplicationRequirement())->syncForApplication($applicationId, $user['id'], $requirements);
            $previousStatus = (string) $existingApplication['status'];
            $nextStatus = (string) $data['status'];
            $activityType = $previousStatus !== $nextStatus
                ? ApplicationActivity::STATUS_CHANGED
                : ApplicationActivity::UPDATED;
            $description = $activityType === ApplicationActivity::UPDATED
                ? 'Başvuru ayrıntıları güncellendi.'
                : 'Başvuru aşaması form üzerinden güncellendi.';

            (new ApplicationActivity())->record(
                $applicationId,
                $user['id'],
                $activityType,
                $previousStatus,
                $nextStatus,
                $description
            );
            $connection->commit();
            Session::forget('old_input');
            Session::flash('success', 'Başvuru bilgileri güncellendi.');
            redirect('/dashboard');
        } catch (Throwable $exception) {
            if (isset($connection) && $connection->inTransaction()) {
                $connection->rollBack();
            }

            error_log($exception->__toString());
            Session::flash('error', 'Değişiklikler kaydedilemedi. Tekrar deneyebilirsin.');
            redirect($redirectPath);
        }
    }

    public function changeStatus(string $id): void
    {
        $user = $this->requireUser();
        $applicationId = $this->validId($id);
        $redirectPath = ($_POST['_redirect'] ?? '') === '/kanban' ? '/kanban' : '/dashboard';
        $this->verifyCsrf($redirectPath);
        $status = trim((string) ($_POST['status'] ?? ''));

        if (! in_array($status, Application::STATUSES, true)) {
            Session::flash('error', 'Seçilen başvuru durumu geçerli değil.');
            redirect($redirectPath);
        }

        $applications = new Application();

        $existingApplication = $applications->findForUser($applicationId, $user['id']);

        if ($existingApplication === null) {
            $this->notFound();
        }

        $previousStatus = (string) $existingApplication['status'];

        if ($previousStatus === $status) {
            Session::flash('success', 'Başvuru zaten “' . self::statusOptions()[$status] . '” aşamasında.');
            redirect($redirectPath);
        }

        try {
            $connection = Database::connection();
            $connection->beginTransaction();
            $applications->updateStatusForUser($applicationId, $user['id'], $status);
            (new ApplicationActivity())->record(
                $applicationId,
                $user['id'],
                ApplicationActivity::STATUS_CHANGED,
                $previousStatus,
                $status,
                'Başvuru aşaması hızlı işlemle güncellendi.'
            );
            $connection->commit();
        } catch (Throwable $exception) {
            if (isset($connection) && $connection->inTransaction()) {
                $connection->rollBack();
            }

            error_log($exception->__toString());
            Session::flash('error', 'Başvuru aşaması güncellenemedi. Tekrar deneyebilirsin.');
            redirect($redirectPath);
        }

        Session::flash('success', 'Başvurunun aşaması “' . self::statusOptions()[$status] . '” olarak güncellendi.');
        redirect($redirectPath);
    }

    public function delete(string $id): void
    {
        $user = $this->requireUser();
        $applicationId = $this->validId($id);
        $this->verifyCsrf('/dashboard');

        if (! (new Application())->deleteForUser($applicationId, $user['id'])) {
            $this->notFound();
        }

        Session::flash('success', 'Başvuru çalışma alanından kaldırıldı.');
        redirect('/dashboard');
    }

    /** @return array{0: array<string, mixed>, 1: array<int, array{content: string, status: string, sort_order: int}>, 2: array<string, string>} */
    private function validatedData(int $userId): array
    {
        $companyName = trim((string) ($_POST['company_name'] ?? ''));
        $position = trim((string) ($_POST['position'] ?? ''));
        $jobUrl = trim((string) ($_POST['job_url'] ?? ''));
        $jobDescription = trim((string) ($_POST['job_description'] ?? ''));
        $employmentType = trim((string) ($_POST['employment_type'] ?? ''));
        $workModel = trim((string) ($_POST['work_model'] ?? ''));
        $location = trim((string) ($_POST['location'] ?? ''));
        $salaryInput = trim((string) ($_POST['salary_expectation'] ?? ''));
        $currency = strtoupper(trim((string) ($_POST['currency'] ?? 'TRY')));
        $resumeInput = trim((string) ($_POST['resume_id'] ?? ''));
        $status = trim((string) ($_POST['status'] ?? 'saved'));
        $applicationDate = trim((string) ($_POST['application_date'] ?? ''));
        $deadline = trim((string) ($_POST['deadline'] ?? ''));
        $followUpDate = trim((string) ($_POST['follow_up_date'] ?? ''));
        $notes = trim((string) ($_POST['notes'] ?? ''));
        $requirementTexts = $_POST['requirement_text'] ?? [];
        $requirementStates = $_POST['requirement_status'] ?? [];
        $errors = [];
        $resumeId = null;
        $requirements = [];

        if (mb_strlen($companyName) < 2 || mb_strlen($companyName) > 160) {
            $errors['company_name'] = 'Şirket adı 2 ile 160 karakter arasında olmalı.';
        }

        if (mb_strlen($position) < 2 || mb_strlen($position) > 160) {
            $errors['position'] = 'Pozisyon adı 2 ile 160 karakter arasında olmalı.';
        }

        $jobScheme = strtolower((string) parse_url($jobUrl, PHP_URL_SCHEME));

        if ($jobUrl !== '' && (
            mb_strlen($jobUrl) > 2048
            || ! filter_var($jobUrl, FILTER_VALIDATE_URL)
            || ! in_array($jobScheme, ['http', 'https'], true)
        )) {
            $errors['job_url'] = 'http veya https ile başlayan geçerli bir ilan bağlantısı gir.';
        }

        if (mb_strlen($jobDescription) > 20000) {
            $errors['job_description'] = 'İlan metni en fazla 20.000 karakter olabilir.';
        }

        if (! is_array($requirementTexts) || ! is_array($requirementStates)) {
            $errors['requirements'] = 'Uyum maddeleri doğrulanamadı.';
        } elseif (count($requirementTexts) > 12) {
            $errors['requirements'] = 'En fazla 12 uyum maddesi ekleyebilirsin.';
        } else {
            $seenRequirements = [];

            foreach ($requirementTexts as $index => $requirementText) {
                if (! is_scalar($requirementText)) {
                    $errors['requirements'] = 'Uyum maddelerinden biri geçerli değil.';
                    continue;
                }

                $content = trim((string) $requirementText);

                if ($content === '') {
                    continue;
                }

                if (mb_strlen($content) < 3 || mb_strlen($content) > 255) {
                    $errors['requirements'] = 'Her uyum maddesi 3 ile 255 karakter arasında olmalı.';
                    continue;
                }

                $statusInput = $requirementStates[$index] ?? 'prepare';
                $status = is_scalar($statusInput) ? (string) $statusInput : '';

                if (! in_array($status, ApplicationRequirement::STATUSES, true)) {
                    $errors['requirements'] = 'Uyum maddelerinden birinin durumu geçerli değil.';
                    continue;
                }

                $normalizedContent = mb_strtolower($content);

                if (isset($seenRequirements[$normalizedContent])) {
                    $errors['requirements'] = 'Aynı uyum maddesini birden fazla kez ekleme.';
                    continue;
                }

                $seenRequirements[$normalizedContent] = true;
                $requirements[] = [
                    'content' => $content,
                    'status' => $status,
                    'sort_order' => count($requirements),
                ];
            }
        }

        if ($employmentType !== '' && ! array_key_exists($employmentType, $this->employmentTypes())) {
            $errors['employment_type'] = 'Geçerli bir çalışma türü seç.';
        }

        if ($workModel !== '' && ! array_key_exists($workModel, $this->workModels())) {
            $errors['work_model'] = 'Geçerli bir çalışma modeli seç.';
        }

        if (mb_strlen($location) > 160) {
            $errors['location'] = 'Konum en fazla 160 karakter olabilir.';
        }

        $normalizedSalary = str_replace(',', '.', $salaryInput);

        if ($salaryInput !== '' && (! is_numeric($normalizedSalary) || (float) $normalizedSalary < 0 || (float) $normalizedSalary > 9999999999.99)) {
            $errors['salary_expectation'] = 'Geçerli bir maaş beklentisi gir.';
        }

        if (! in_array($currency, ['TRY', 'USD', 'EUR', 'GBP'], true)) {
            $errors['currency'] = 'Geçerli bir para birimi seç.';
        }

        if ($resumeInput !== '') {
            if (! ctype_digit($resumeInput) || (int) $resumeInput < 1) {
                $errors['resume_id'] = 'Geçerli bir CV seç.';
            } else {
                $resumeId = (int) $resumeInput;

                if ((new Resume())->findForUser($resumeId, $userId) === null) {
                    $errors['resume_id'] = 'Seçilen CV hesabında bulunamadı.';
                    $resumeId = null;
                }
            }
        }

        if (! in_array($status, Application::STATUSES, true)) {
            $errors['status'] = 'Geçerli bir başvuru aşaması seç.';
        }

        foreach ([
            'application_date' => ['value' => $applicationDate, 'label' => 'Başvuru tarihi'],
            'deadline' => ['value' => $deadline, 'label' => 'Son başvuru tarihi'],
            'follow_up_date' => ['value' => $followUpDate, 'label' => 'Takip tarihi'],
        ] as $key => $dateField) {
            if ($dateField['value'] !== '' && ! $this->isValidDate($dateField['value'])) {
                $errors[$key] = $dateField['label'] . ' geçerli bir tarih olmalı.';
            }
        }

        if (mb_strlen($notes) > 5000) {
            $errors['notes'] = 'Notlar en fazla 5000 karakter olabilir.';
        }

        return [[
            'company_name' => $companyName,
            'position' => $position,
            'job_url' => $jobUrl !== '' ? $jobUrl : null,
            'job_description' => $jobDescription !== '' ? $jobDescription : null,
            'employment_type' => $employmentType !== '' ? $employmentType : null,
            'work_model' => $workModel !== '' ? $workModel : null,
            'location' => $location !== '' ? $location : null,
            'salary_expectation' => $salaryInput !== '' ? number_format((float) $normalizedSalary, 2, '.', '') : null,
            'currency' => $currency,
            'resume_id' => $resumeId,
            'status' => $status,
            'application_date' => $applicationDate !== '' ? $applicationDate : null,
            'deadline' => $deadline !== '' ? $deadline : null,
            'follow_up_date' => $followUpDate !== '' ? $followUpDate : null,
            'notes' => $notes !== '' ? $notes : null,
        ], $requirements, $errors];
    }

    /** @return array{id: int, name: string, email: string} */
    private function requireUser(): array
    {
        $user = auth_user();

        if ($user === null) {
            Session::flash('error', 'Başvurularını yönetmek için önce giriş yap.');
            redirect('/login');
        }

        return $user;
    }

    private function verifyCsrf(string $redirectPath): void
    {
        if (Csrf::validate($_POST['_token'] ?? null)) {
            return;
        }

        Session::flash('error', 'Formun süresi doldu. Bilgilerini kontrol edip yeniden dene.');
        redirect($redirectPath);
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

    private function isValidDate(string $date): bool
    {
        $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date);

        return $parsed !== false && $parsed->format('Y-m-d') === $date;
    }

    /** @return array<string, string> */
    private function employmentTypes(): array
    {
        return [
            'full_time' => 'Tam zamanlı',
            'part_time' => 'Yarı zamanlı',
            'contract' => 'Sözleşmeli',
            'internship' => 'Staj',
            'freelance' => 'Serbest çalışma',
        ];
    }

    /** @return array<string, string> */
    private function workModels(): array
    {
        return [
            'on_site' => 'Ofisten',
            'hybrid' => 'Hibrit',
            'remote' => 'Uzaktan',
        ];
    }
}
