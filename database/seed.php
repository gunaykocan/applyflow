<?php

declare(strict_types=1);

use App\Core\Database;
use App\Models\Application;
use App\Models\ApplicationActivity;
use App\Models\ApplicationRequirement;
use App\Models\InterviewPreparation;
use App\Models\User;

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require dirname(__DIR__) . DIRECTORY_SEPARATOR . 'bootstrap' . DIRECTORY_SEPARATOR . 'app.php';

$demoEmail = 'demo@applyflow.test';
$demoPassword = 'ApplyFlowDemo!2026';
$users = new User();
$applications = new Application();
$activities = new ApplicationActivity();
$requirements = new ApplicationRequirement();
$interviewPreparations = new InterviewPreparation();

try {
    $connection = Database::connection();
    $existingUser = $users->findByEmail($demoEmail);
    $today = new DateTimeImmutable('today');
    $demoApplications = [
        [
            'company_name' => 'Rota Teknoloji',
            'position' => 'Software Engineer',
            'job_url' => 'https://example.com/jobs/software-engineer',
            'job_description' => 'Ürün ekibiyle yakın çalışacak, PHP tabanlı servisler geliştirecek ve kod kalitesine katkı sağlayacak yazılım geliştirici aranıyor.',
            'employment_type' => 'full_time',
            'work_model' => 'hybrid',
            'location' => 'İstanbul',
            'salary_expectation' => '85000.00',
            'currency' => 'TRY',
            'status' => 'hr_interview',
            'application_date' => $today->modify('-10 days')->format('Y-m-d'),
            'deadline' => null,
            'follow_up_date' => $today->modify('+1 day')->format('Y-m-d'),
            'notes' => 'İK görüşmesinde ürün ekibi ve çalışma kültürü üzerine konuşulacak.',
            'requirements' => [
                ['content' => 'PHP 8 ve nesne yönelimli programlama', 'status' => 'ready', 'sort_order' => 0],
                ['content' => 'Ürün ekibiyle çalışma örnekleri', 'status' => 'prepare', 'sort_order' => 1],
                ['content' => 'Hibrit çalışma günleri', 'status' => 'ask', 'sort_order' => 2],
            ],
            'interview_preparation' => [
                'interview_type' => 'hr',
                'scheduled_at' => $today->modify('+1 day')->setTime(14, 0)->format('Y-m-d H:i:s'),
                'interviewer_name' => 'Ece Yılmaz',
                'interviewer_role' => 'People & Culture Specialist',
                'meeting_url' => 'https://meet.example.com/rota-intro',
                'company_research' => 'Rota Teknoloji, operasyon ekiplerinin iş akışlarını sadeleştiren B2B ürünler geliştiriyor. Rol, ürün ekibiyle yakın çalışmayı ve teknik kararları kullanıcı etkisiyle ilişkilendirmeyi gerektiriyor.',
                'role_pitch' => 'PHP ve MySQL ile güvenli web uygulamaları geliştiriyorum. ApplyFlow projesinde MVC, kullanıcı izolasyonu ve erişilebilir arayüz kararlarını birlikte ele aldım; bu deneyimi ürün odaklı bir ekibe taşımak istiyorum.',
                'star_story' => 'Başvuru takibinin dağınık kalması sorununu analiz ettim; bağımlılıksız MVC yapı, güvenli CV arşivi ve ölçülebilir hazırlık akışı tasarladım. Sonuçta testlerle doğrulanan, sunulabilir bir ürün ortaya çıktı.',
                'technical_focus' => null,
                'questions_to_ask' => "İlk 90 günde bu rolün başarısı nasıl ölçülüyor?\nÜrün ve mühendislik ekipleri teknik öncelikleri nasıl belirliyor?",
                'closing_notes' => null,
                'confidence' => 4,
            ],
        ],
        [
            'company_name' => 'Atlas Systems',
            'position' => 'Full Stack Developer',
            'job_url' => 'https://example.com/jobs/full-stack-developer',
            'job_description' => 'MVC mimarisi, güvenli veri işleme ve test edilebilir kod konusunda deneyimli full stack geliştirici aranıyor.',
            'employment_type' => 'full_time',
            'work_model' => 'remote',
            'location' => 'Türkiye',
            'salary_expectation' => '3200.00',
            'currency' => 'EUR',
            'status' => 'technical_interview',
            'application_date' => $today->modify('-18 days')->format('Y-m-d'),
            'deadline' => null,
            'follow_up_date' => $today->format('Y-m-d'),
            'notes' => 'Teknik görüşme için MVC kararı, veri güvenliği ve test yaklaşımı hazırlanacak.',
            'requirements' => [
                ['content' => 'MVC mimarisi ve REST API', 'status' => 'ready', 'sort_order' => 0],
                ['content' => 'Entegrasyon testi yaklaşımı', 'status' => 'prepare', 'sort_order' => 1],
                ['content' => 'Teknik ekip yapısı', 'status' => 'ask', 'sort_order' => 2],
            ],
            'interview_preparation' => [
                'interview_type' => 'technical',
                'scheduled_at' => $today->setTime(16, 30)->format('Y-m-d H:i:s'),
                'interviewer_name' => 'Mert Kaya',
                'interviewer_role' => 'Engineering Lead',
                'meeting_url' => 'https://meet.example.com/atlas-technical',
                'company_research' => 'Atlas Systems uzaktan çalışan ekipler için operasyon yazılımları geliştiriyor. İlanda güvenli veri işleme, test edilebilirlik ve MVC kararları özellikle vurgulanıyor.',
                'role_pitch' => 'Backend güvenliği ile anlaşılır arayüzleri birlikte düşünen bir geliştiriciyim. ApplyFlow’da native prepared statement, CSRF koruması, transaction ve dosya güvenliği kararlarını doğrudan uyguladım.',
                'star_story' => 'CV yükleme özelliğinde dosyayı yalnızca uzantıyla kabul etmek yerine MIME ve PDF imzası doğrulaması ekledim, dosyaları web kökü dışında sakladım ve sahiplik testleriyle erişimi güvence altına aldım.',
                'technical_focus' => "MVC sorumluluk sınırları\nPDO prepared statement ve transaction yaklaşımı\nDosya yükleme güvenliği\nEntegrasyon testi stratejisi",
                'questions_to_ask' => "Kod incelemelerinde en çok hangi kalite ölçütlerine bakılıyor?\nTeknik borç için sprint içinde nasıl alan açılıyor?",
                'closing_notes' => null,
                'confidence' => 4,
            ],
        ],
        [
            'company_name' => 'Mavi Labs',
            'position' => 'Backend Developer',
            'job_url' => 'https://example.com/jobs/backend-developer',
            'job_description' => 'PHP 8, MySQL ve REST API deneyimi olan; güvenli ve sürdürülebilir backend servisleri geliştirecek ekip arkadaşı aranıyor.',
            'employment_type' => 'full_time',
            'work_model' => 'on_site',
            'location' => 'Ankara',
            'salary_expectation' => null,
            'currency' => 'TRY',
            'status' => 'applied',
            'application_date' => $today->modify('-3 days')->format('Y-m-d'),
            'deadline' => $today->modify('+12 days')->format('Y-m-d'),
            'follow_up_date' => $today->modify('+3 days')->format('Y-m-d'),
            'notes' => 'İlanda PHP 8, MySQL ve REST API deneyimi öne çıkıyor.',
            'requirements' => [
                ['content' => 'PHP 8 ve MySQL', 'status' => 'ready', 'sort_order' => 0],
                ['content' => 'API güvenliği örneği', 'status' => 'prepare', 'sort_order' => 1],
                ['content' => 'Ofis çalışma düzeni', 'status' => 'ask', 'sort_order' => 2],
            ],
        ],
        [
            'company_name' => 'Northstar Studio',
            'position' => 'Product-minded PHP Developer',
            'job_url' => 'https://example.com/jobs/php-developer',
            'job_description' => 'Teknik kararları ürün hedefleriyle ilişkilendirebilen ve uzaktan çalışan uluslararası ekibe katılacak PHP geliştirici aranıyor.',
            'employment_type' => 'contract',
            'work_model' => 'remote',
            'location' => 'Avrupa',
            'salary_expectation' => '2800.00',
            'currency' => 'EUR',
            'status' => 'saved',
            'application_date' => null,
            'deadline' => $today->modify('+8 days')->format('Y-m-d'),
            'follow_up_date' => $today->modify('+2 days')->format('Y-m-d'),
            'notes' => 'Portföy bağlantısı ve İngilizce kısa ön yazı hazırlanacak.',
            'requirements' => [
                ['content' => 'İngilizce yazılı iletişim', 'status' => 'prepare', 'sort_order' => 0],
                ['content' => 'Ürün odaklı proje örneği', 'status' => 'prepare', 'sort_order' => 1],
                ['content' => 'Sözleşme ve saat dilimi', 'status' => 'ask', 'sort_order' => 2],
            ],
        ],
        [
            'company_name' => 'Lumen Works',
            'position' => 'Junior Backend Engineer',
            'job_url' => 'https://example.com/jobs/junior-backend',
            'job_description' => 'Backend temelleri güçlü, öğrenmeye açık ve takım içi kod inceleme süreçlerine katılacak junior geliştirici aranıyor.',
            'employment_type' => 'full_time',
            'work_model' => 'hybrid',
            'location' => 'İzmir',
            'salary_expectation' => '72000.00',
            'currency' => 'TRY',
            'status' => 'offer',
            'application_date' => $today->modify('-25 days')->format('Y-m-d'),
            'deadline' => null,
            'follow_up_date' => $today->modify('+2 days')->format('Y-m-d'),
            'notes' => 'Teklif koşulları, yan haklar ve başlangıç tarihi değerlendirilecek.',
            'requirements' => [
                ['content' => 'Backend temelleri', 'status' => 'ready', 'sort_order' => 0],
                ['content' => 'Kod inceleme deneyimi', 'status' => 'ready', 'sort_order' => 1],
                ['content' => 'Yan haklar ve gelişim bütçesi', 'status' => 'ask', 'sort_order' => 2],
            ],
        ],
    ];

    $connection->beginTransaction();
    $createdDemoUser = $existingUser === null;
    $userId = $createdDemoUser
        ? $users->create('ApplyFlow Demo', $demoEmail, $demoPassword)
        : $existingUser['id'];

    if (! $createdDemoUser && $applications->summaryForUser($userId)['total'] > 0) {
        $templatesByCompany = [];
        foreach ($demoApplications as $template) {
            $templatesByCompany[$template['company_name']] = $template;
        }

        $descriptionUpdate = $connection->prepare(
            'UPDATE applications
            SET job_description = :job_description
            WHERE id = :id
                AND user_id = :user_id
                AND (job_description IS NULL OR job_description = \'\')'
        );
        $enrichedCount = 0;

        foreach ($applications->searchForUser($userId) as $existingApplication) {
            $template = $templatesByCompany[$existingApplication['company_name']] ?? null;
            if ($template === null) {
                continue;
            }

            $descriptionUpdate->execute([
                'job_description' => $template['job_description'],
                'id' => $existingApplication['id'],
                'user_id' => $userId,
            ]);
            $changed = $descriptionUpdate->rowCount() > 0;

            if ((int) $existingApplication['requirement_total'] === 0) {
                $requirements->syncForApplication((int) $existingApplication['id'], $userId, $template['requirements']);
                $changed = true;
            }

            if (
                isset($template['interview_preparation'])
                && $interviewPreparations->findForApplication((int) $existingApplication['id'], $userId) === null
            ) {
                $interviewPreparations->upsertForApplication(
                    (int) $existingApplication['id'],
                    $userId,
                    $template['interview_preparation']
                );
                $changed = true;
            }

            if ($changed) {
                $enrichedCount++;
            }
        }

        $connection->commit();
        fwrite(STDOUT, $enrichedCount > 0
            ? 'Existing demo workspace enriched with job memory and preparation items.' . PHP_EOL
            : 'Demo data already contains the latest portfolio features. No records were changed.' . PHP_EOL);
        exit(0);
    }

    foreach ($demoApplications as $applicationData) {
        $applicationRequirements = $applicationData['requirements'];
        $interviewPreparation = $applicationData['interview_preparation'] ?? null;
        unset($applicationData['requirements'], $applicationData['interview_preparation']);

        $applicationId = $applications->create($userId, $applicationData);
        $requirements->syncForApplication($applicationId, $userId, $applicationRequirements);

        if (is_array($interviewPreparation)) {
            $interviewPreparations->upsertForApplication($applicationId, $userId, $interviewPreparation);
        }
        $activities->record(
            $applicationId,
            $userId,
            ApplicationActivity::CREATED,
            null,
            $applicationData['status'],
            'Demo başvurusu rotaya eklendi.'
        );
    }

    $connection->commit();
    fwrite(STDOUT, 'Demo workspace created.' . PHP_EOL);

    if ($createdDemoUser) {
        fwrite(STDOUT, 'Email: ' . $demoEmail . PHP_EOL);
        fwrite(STDOUT, 'Password: ' . $demoPassword . PHP_EOL);
    } else {
        fwrite(STDOUT, 'The existing demo account password was not changed.' . PHP_EOL);
    }
} catch (Throwable $exception) {
    if (isset($connection) && $connection->inTransaction()) {
        $connection->rollBack();
    }

    fwrite(STDERR, 'Seeding failed: ' . $exception->getMessage() . PHP_EOL);
    exit(1);
}
