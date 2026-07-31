<?php

declare(strict_types=1);

use App\Core\Csrf;
use App\Core\Database;
use App\Models\Application;
use App\Models\ApplicationActivity;
use App\Models\ApplicationRequirement;
use App\Models\InterviewPreparation;
use App\Models\Resume;
use App\Models\User;

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require dirname(__DIR__) . DIRECTORY_SEPARATOR . 'bootstrap' . DIRECTORY_SEPARATOR . 'app.php';

/** @var array<int, string> $passedTests */
$passedTests = [];

function test_assert(bool $condition, string $message): void
{
    global $passedTests;

    if (! $condition) {
        throw new RuntimeException($message);
    }

    $passedTests[] = $message;
    fwrite(STDOUT, '[pass] ' . $message . PHP_EOL);
}

try {
    $connection = Database::connection();
    $connection->beginTransaction();
    $users = new User();
    $applications = new Application();
    $activities = new ApplicationActivity();
    $requirements = new ApplicationRequirement();
    $interviewPreparations = new InterviewPreparation();
    $resumes = new Resume();
    $unique = bin2hex(random_bytes(6));
    $primaryUserId = $users->create('Test User', 'test.' . $unique . '@applyflow.test', 'TestPassword!2026');
    $otherUserId = $users->create('Other User', 'other.' . $unique . '@applyflow.test', 'TestPassword!2026');

    $firstResumeId = $resumes->create(
        $primaryUserId,
        'Backend CV',
        'backend-cv.pdf',
        bin2hex(random_bytes(24)) . '.pdf',
        'application/pdf',
        245760
    );
    $secondResumeId = $resumes->create(
        $primaryUserId,
        'Full Stack CV',
        'full-stack-cv.pdf',
        bin2hex(random_bytes(24)) . '.pdf',
        'application/pdf',
        286720
    );
    $otherResumeId = $resumes->create(
        $otherUserId,
        'Other User CV',
        'other-user-cv.pdf',
        bin2hex(random_bytes(24)) . '.pdf',
        'application/pdf',
        220160
    );

    $applicationData = [
        'resume_id' => $firstResumeId,
        'company_name' => 'Orbit Labs',
        'position' => 'Backend Developer',
        'job_url' => 'https://example.com/jobs/backend',
        'job_description' => 'Build secure PHP APIs and maintain MySQL-backed services.',
        'employment_type' => 'full_time',
        'work_model' => 'hybrid',
        'location' => 'İstanbul',
        'salary_expectation' => '75000.00',
        'currency' => 'TRY',
        'status' => 'applied',
        'application_date' => date('Y-m-d'),
        'deadline' => null,
        'follow_up_date' => date('Y-m-d', strtotime('+3 days')),
        'notes' => 'Integration test record.',
    ];
    $applicationId = $applications->create($primaryUserId, $applicationData);
    $requirements->syncForApplication($applicationId, $primaryUserId, [
        ['content' => 'PHP 8', 'status' => 'ready', 'sort_order' => 0],
        ['content' => 'REST API design', 'status' => 'prepare', 'sort_order' => 1],
        ['content' => 'English communication', 'status' => 'ask', 'sort_order' => 2],
    ]);
    $activities->record(
        $applicationId,
        $primaryUserId,
        ApplicationActivity::CREATED,
        null,
        'applied'
    );

    test_assert($applicationId > 0, 'Application can be created');
    test_assert(count($applications->searchForUser($primaryUserId, 'Orbit')) === 1, 'Application search uses native prepared statements');
    test_assert(count($applications->searchForUser($primaryUserId, '', 'applied')) === 1, 'Application status filter returns matching records');
    test_assert($applications->findForUser($applicationId, $otherUserId) === null, 'Applications are isolated between users');
    $applicationWithResume = $applications->findForUser($applicationId, $primaryUserId);
    test_assert($applicationWithResume !== null && $applicationWithResume['resume_title'] === 'Backend CV', 'Application returns its linked resume');
    test_assert($applicationWithResume !== null && (int) $applicationWithResume['requirement_total'] === 3, 'Application returns its preparation summary');
    test_assert(count($requirements->forApplication($applicationId, $primaryUserId)) === 3, 'Application requirements can be synchronized');

    $interviewPreparations->upsertForApplication($applicationId, $primaryUserId, [
        'interview_type' => 'technical',
        'scheduled_at' => date('Y-m-d H:i:s', strtotime('+2 days')),
        'interviewer_name' => 'Taylor Morgan',
        'interviewer_role' => 'Engineering Manager',
        'meeting_url' => 'https://meet.example.com/technical',
        'company_research' => 'Orbit Labs builds workflow software.',
        'role_pitch' => 'Secure PHP backend developer.',
        'star_story' => 'Situation, task, action and measurable result.',
        'technical_focus' => 'Transactions and API security.',
        'questions_to_ask' => 'How is success measured in the first 90 days?',
        'closing_notes' => null,
        'confidence' => 4,
    ]);
    $interviewPreparation = $interviewPreparations->findForApplication($applicationId, $primaryUserId);
    $interviewProgress = InterviewPreparation::progress($interviewPreparation);
    test_assert($interviewPreparation !== null && $interviewPreparation['interview_type'] === 'technical', 'Interview preparation can be saved');
    test_assert($interviewProgress['percentage'] === 100, 'Interview preparation progress is calculated');
    test_assert(isset($interviewPreparations->forUserIndexed($primaryUserId)[$applicationId]), 'Interview preparations can be indexed for Kanban');

    $crossUserInterviewBlocked = false;

    try {
        $interviewPreparations->upsertForApplication($applicationId, $otherUserId, [
            'interview_type' => 'hr',
            'scheduled_at' => null,
            'interviewer_name' => null,
            'interviewer_role' => null,
            'meeting_url' => null,
            'company_research' => null,
            'role_pitch' => null,
            'star_story' => null,
            'technical_focus' => null,
            'questions_to_ask' => null,
            'closing_notes' => null,
            'confidence' => 3,
        ]);
    } catch (InvalidArgumentException) {
        $crossUserInterviewBlocked = true;
    }

    test_assert($crossUserInterviewBlocked, 'Another user cannot replace interview preparation');

    $crossUserRequirementsBlocked = false;

    try {
        $requirements->syncForApplication($applicationId, $otherUserId, [
            ['content' => 'Unauthorized requirement', 'status' => 'ready', 'sort_order' => 0],
        ]);
    } catch (InvalidArgumentException) {
        $crossUserRequirementsBlocked = true;
    }

    test_assert($crossUserRequirementsBlocked, 'Another user cannot replace application requirements');

    $crossUserResumeBlocked = false;

    try {
        $applications->create($primaryUserId, array_merge($applicationData, ['resume_id' => $otherResumeId]));
    } catch (InvalidArgumentException) {
        $crossUserResumeBlocked = true;
    }

    test_assert($crossUserResumeBlocked, 'Application cannot use another user resume');

    $applications->updateStatusForUser($applicationId, $primaryUserId, 'technical_interview');
    $activities->record(
        $applicationId,
        $primaryUserId,
        ApplicationActivity::STATUS_CHANGED,
        'applied',
        'technical_interview'
    );
    $updatedApplication = $applications->findForUser($applicationId, $primaryUserId);

    test_assert($updatedApplication !== null && $updatedApplication['status'] === 'technical_interview', 'Application status can be updated');
    test_assert(count($activities->forApplication($applicationId, $primaryUserId)) === 2, 'Application activity history is recorded');
    test_assert(count($activities->recentForUser($primaryUserId)) === 2, 'User timeline returns recent activity');

    $summary = $applications->summaryForUser($primaryUserId);
    test_assert($summary['total'] === 1 && $summary['interviews'] === 1, 'Dashboard summary reflects application state');
    $analytics = $applications->analyticsForUser($primaryUserId);
    test_assert($analytics['interview_rate'] === 100 && $analytics['readiness_rate'] === 33, 'Dashboard analytics calculate conversion and preparation rates');

    $csrfToken = Csrf::token();
    test_assert(Csrf::validate($csrfToken) && ! Csrf::validate('invalid-token'), 'CSRF tokens accept valid input and reject invalid input');

    $resumeList = $resumes->allForUser($primaryUserId);
    test_assert(count($resumeList) === 2 && (int) $resumeList[0]['id'] === $firstResumeId, 'First resume is selected as primary automatically');
    test_assert((int) $resumeList[0]['usage_count'] === 1, 'Resume usage count reflects linked applications');
    test_assert($resumes->findForUser($firstResumeId, $otherUserId) === null, 'Resume records are isolated between users');

    $resumes->setPrimaryForUser($secondResumeId, $primaryUserId);
    $selectedResume = $resumes->findForUser($secondResumeId, $primaryUserId);
    test_assert($selectedResume !== null && (int) $selectedResume['is_primary'] === 1, 'Primary resume can be changed');

    $applications->updateForUser($applicationId, $primaryUserId, array_merge($applicationData, [
        'resume_id' => $secondResumeId,
        'status' => 'technical_interview',
    ]));
    $resumes->deleteForUser($secondResumeId, $primaryUserId);
    $remainingResume = $resumes->findForUser($firstResumeId, $primaryUserId);
    test_assert($remainingResume !== null && (int) $remainingResume['is_primary'] === 1, 'Deleting the primary resume promotes the latest remaining resume');
    $applicationAfterResumeDelete = $applications->findForUser($applicationId, $primaryUserId);
    test_assert($applicationAfterResumeDelete !== null && $applicationAfterResumeDelete['resume_id'] === null, 'Deleting a resume keeps the application and clears its link');

    $connection->rollBack();
    fwrite(STDOUT, sprintf('%d integration checks passed.%s', count($passedTests), PHP_EOL));
} catch (Throwable $exception) {
    if (isset($connection) && $connection->inTransaction()) {
        $connection->rollBack();
    }

    fwrite(STDERR, '[fail] ' . $exception->getMessage() . PHP_EOL);
    exit(1);
}
