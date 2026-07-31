<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Csrf;
use App\Core\Session;
use App\Core\View;
use App\Models\Resume;
use finfo;
use RuntimeException;
use Throwable;

final class ResumeController extends Controller
{
    public function index(): void
    {
        $user = $this->requireUser();

        $this->view('resumes/index', [
            'pageTitle' => 'CV arşivi',
            'resumes' => (new Resume())->allForUser($user['id']),
            'maxFileSize' => $this->maxFileSize(),
        ]);
    }

    public function store(): void
    {
        $user = $this->requireUser();
        $this->verifyCsrf();
        $title = trim((string) ($_POST['title'] ?? ''));
        Session::flash('old_input', ['title' => $title]);

        if (mb_strlen($title) < 2 || mb_strlen($title) > 120) {
            Session::flash('errors', ['title' => 'CV başlığı 2 ile 120 karakter arasında olmalı.']);
            redirect('/resumes#upload');
        }

        $file = $_FILES['resume'] ?? null;
        $uploadError = $this->validateUpload($file);

        if ($uploadError !== null) {
            Session::flash('errors', ['resume' => $uploadError]);
            redirect('/resumes#upload');
        }

        /** @var array{name: string, tmp_name: string, size: int, error: int} $file */
        $originalName = $this->safeOriginalName((string) $file['name']);
        $storedName = bin2hex(random_bytes(24)) . '.pdf';
        $storageDirectory = $this->storageDirectory();
        $targetPath = $storageDirectory . DIRECTORY_SEPARATOR . $storedName;

        try {
            if (! is_dir($storageDirectory) && ! mkdir($storageDirectory, 0750, true) && ! is_dir($storageDirectory)) {
                throw new RuntimeException('CV saklama klasörü oluşturulamadı.');
            }

            if (! move_uploaded_file((string) $file['tmp_name'], $targetPath)) {
                throw new RuntimeException('Yüklenen CV güvenli alana taşınamadı.');
            }

            (new Resume())->create(
                $user['id'],
                $title,
                $originalName,
                $storedName,
                'application/pdf',
                (int) filesize($targetPath)
            );

            Session::forget('old_input');
            Session::flash('success', 'CV arşivine eklendi ve yalnızca hesabına özel olarak saklanıyor.');
            redirect('/resumes');
        } catch (Throwable $exception) {
            if (is_file($targetPath)) {
                @unlink($targetPath);
            }

            error_log($exception->__toString());
            Session::flash('error', 'CV yüklenemedi. Dosyayı kontrol edip yeniden deneyebilirsin.');
            redirect('/resumes#upload');
        }
    }

    public function preview(string $id): void
    {
        $this->sendFile($id, 'inline');
    }

    public function download(string $id): void
    {
        $this->sendFile($id, 'attachment');
    }

    public function makePrimary(string $id): void
    {
        $user = $this->requireUser();
        $this->verifyCsrf();
        $resumeId = $this->validId($id);

        try {
            if (! (new Resume())->setPrimaryForUser($resumeId, $user['id'])) {
                $this->notFound();
            }

            Session::flash('success', 'Varsayılan CV güncellendi.');
        } catch (Throwable $exception) {
            error_log($exception->__toString());
            Session::flash('error', 'Varsayılan CV değiştirilemedi. Tekrar deneyebilirsin.');
        }

        redirect('/resumes');
    }

    public function delete(string $id): void
    {
        $user = $this->requireUser();
        $this->verifyCsrf();
        $resumeId = $this->validId($id);
        $resumes = new Resume();
        $resume = $resumes->findForUser($resumeId, $user['id']);

        if ($resume === null) {
            $this->notFound();
        }

        try {
            if (! $resumes->deleteForUser($resumeId, $user['id'])) {
                $this->notFound();
            }

            $filePath = $this->filePath((string) $resume['stored_name']);

            if ($filePath !== null && is_file($filePath) && ! unlink($filePath)) {
                error_log('Resume file could not be removed: ' . $filePath);
            }

            Session::flash('success', 'CV arşivden kaldırıldı.');
        } catch (Throwable $exception) {
            error_log($exception->__toString());
            Session::flash('error', 'CV silinemedi. Tekrar deneyebilirsin.');
        }

        redirect('/resumes');
    }

    private function sendFile(string $id, string $disposition): void
    {
        $user = $this->requireUser();
        $resumeId = $this->validId($id);
        $resume = (new Resume())->findForUser($resumeId, $user['id']);

        if ($resume === null) {
            $this->notFound();
        }

        $filePath = $this->filePath((string) $resume['stored_name']);

        if ($filePath === null || ! is_file($filePath)) {
            Session::flash('error', 'CV dosyası depolama alanında bulunamadı.');
            redirect('/resumes');
        }

        $originalName = $this->safeOriginalName((string) $resume['original_name']);
        $fallbackName = preg_replace('/[^A-Za-z0-9._-]/', '_', $originalName) ?: 'cv.pdf';

        header('Content-Type: application/pdf');
        header('Content-Length: ' . (string) filesize($filePath));
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, no-store, max-age=0');
        header(sprintf(
            "Content-Disposition: %s; filename=\"%s\"; filename*=UTF-8''%s",
            $disposition,
            $fallbackName,
            rawurlencode($originalName)
        ));

        readfile($filePath);
        exit;
    }

    /** @param mixed $file */
    private function validateUpload($file): ?string
    {
        if (! is_array($file)) {
            return 'Yüklemek için bir PDF dosyası seç.';
        }

        $error = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);

        if ($error !== UPLOAD_ERR_OK) {
            return match ($error) {
                UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'PDF dosyası izin verilen boyutu aşıyor.',
                UPLOAD_ERR_PARTIAL => 'PDF yüklemesi yarıda kaldı. Dosyayı yeniden seç.',
                UPLOAD_ERR_NO_FILE => 'Yüklemek için bir PDF dosyası seç.',
                default => 'PDF yüklenemedi. Dosyayı yeniden seçip tekrar dene.',
            };
        }

        $temporaryPath = (string) ($file['tmp_name'] ?? '');

        if ($temporaryPath === '' || ! is_uploaded_file($temporaryPath)) {
            return 'Yüklenen dosya doğrulanamadı.';
        }

        $fileSize = filesize($temporaryPath);

        if ($fileSize === false || $fileSize < 5) {
            return 'PDF dosyası boş veya okunamıyor.';
        }

        if ($fileSize > $this->maxFileSize()) {
            return 'PDF en fazla ' . $this->formattedMaxSize() . ' olabilir.';
        }

        $originalName = (string) ($file['name'] ?? '');

        if (strtolower((string) pathinfo($originalName, PATHINFO_EXTENSION)) !== 'pdf') {
            return 'Yalnızca PDF formatındaki CV dosyaları kabul edilir.';
        }

        $mimeType = (new finfo(FILEINFO_MIME_TYPE))->file($temporaryPath);
        $signature = file_get_contents($temporaryPath, false, null, 0, 5);

        if ($mimeType !== 'application/pdf' || $signature !== '%PDF-') {
            return 'Seçilen dosya geçerli bir PDF değil.';
        }

        return null;
    }

    private function safeOriginalName(string $name): string
    {
        $name = basename(str_replace('\\', '/', trim($name)));
        $name = preg_replace('/[\x00-\x1F\x7F]/u', '', $name) ?: 'cv.pdf';

        if (mb_strlen($name) > 190) {
            $name = mb_substr((string) pathinfo($name, PATHINFO_FILENAME), 0, 185) . '.pdf';
        }

        return $name;
    }

    private function filePath(string $storedName): ?string
    {
        if (preg_match('/\A[a-f0-9]{48}\.pdf\z/D', $storedName) !== 1) {
            return null;
        }

        return $this->storageDirectory() . DIRECTORY_SEPARATOR . $storedName;
    }

    private function storageDirectory(): string
    {
        return (string) config('app.resumes.path', base_path('storage/resumes'));
    }

    private function maxFileSize(): int
    {
        return max(1024, (int) config('app.resumes.max_size', 5 * 1024 * 1024));
    }

    private function formattedMaxSize(): string
    {
        return number_format($this->maxFileSize() / 1024 / 1024, 0, ',', '.') . ' MB';
    }

    /** @return array{id: int, name: string, email: string} */
    private function requireUser(): array
    {
        $user = auth_user();

        if ($user === null) {
            Session::flash('error', 'CV arşivini kullanmak için önce giriş yap.');
            redirect('/login');
        }

        return $user;
    }

    private function verifyCsrf(): void
    {
        if (Csrf::validate($_POST['_token'] ?? null)) {
            return;
        }

        Session::flash('error', 'Formun süresi doldu. İşlemi yeniden deneyebilirsin.');
        redirect('/resumes');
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
        View::render('errors/404', ['pageTitle' => 'CV bulunamadı']);
        exit;
    }
}
