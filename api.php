<?php
declare(strict_types=1);

require_once __DIR__ . '/config/config.php';
ini_set('display_errors', '0');
ini_set('log_errors', '1');
if (!is_dir(STORAGE_PATH . DIRECTORY_SEPARATOR . 'logs')) {
    @mkdir(STORAGE_PATH . DIRECTORY_SEPARATOR . 'logs', 0750, true);
}
ini_set('error_log', STORAGE_PATH . DIRECTORY_SEPARATOR . 'logs' . DIRECTORY_SEPARATOR . 'php_error.log');
require_once __DIR__ . '/src/Helpers.php';
require_once __DIR__ . '/src/Crypto.php';
require_once __DIR__ . '/src/Audit.php';
require_once __DIR__ . '/src/Auth.php';
require_once __DIR__ . '/src/Seeder.php';
require_once __DIR__ . '/src/Database.php';

foreach (glob(__DIR__ . '/src/Controllers/*.php') ?: [] as $ctrlFile) {
    require_once $ctrlFile;
}

Auth::startSession();

$action = trim((string) ($_GET['action'] ?? ''));
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

// Actions that stream binary files rather than JSON
$binaryActions = ['student_photo', 'document_view', 'document_download', 'backup_download'];

try {
    $pdo = Database::get();

    // Public auth / bootstrap routes
    if ($action === 'session') {
        $user = Auth::currentUser();
        $sampleActive = (string) ($pdo->query("SELECT setting_value FROM system_settings WHERE setting_key = 'sample_data_active'")->fetchColumn() ?: '0');
        $schoolName = (string) ($pdo->query("SELECT setting_value FROM system_settings WHERE setting_key = 'school_name'")->fetchColumn() ?: APP_NAME);
        Helpers::jsonSuccess([
            'authenticated' => $user !== null,
            'user' => $user,
            'csrf_token' => Auth::csrfToken(),
            'sample_data_active' => $sampleActive === '1',
            'school_name' => $schoolName,
        ]);
    }

    if ($action === 'login' && $method === 'POST') {
        Auth::verifyCsrf();
        $data = Helpers::jsonInput();
        Helpers::requireFields($data, ['username' => 'පරිශීලක නාමය', 'password' => 'මුරපදය']);
        $user = Auth::login($pdo, (string) $data['username'], (string) $data['password']);
        Helpers::jsonSuccess(['user' => $user, 'csrf_token' => Auth::csrfToken(), 'message' => 'සාදරයෙන් පිළිගනිමු!']);
    }

    if ($action === 'logout' && $method === 'POST') {
        Auth::verifyCsrf();
        Auth::logout($pdo);
        Helpers::jsonSuccess(['message' => 'පද්ධතියෙන් ආරක්ෂිතව පිටවිය.']);
    }

    // All remaining routes require authentication
    Auth::requireAuth();

    // Enforce CSRF on all state-changing requests
    if ($method !== 'GET') {
        Auth::verifyCsrf();
    }

    $id = (int) ($_GET['id'] ?? 0);

    switch ($action) {
        case 'dashboard':
            DashboardController::stats($pdo);
            break;

        // Teachers
        case 'teachers':
            TeacherController::list($pdo);
            break;
        case 'teacher':
            TeacherController::get($pdo, $id);
            break;
        case 'teacher_save':
            TeacherController::save($pdo);
            break;
        case 'teacher_delete':
            TeacherController::delete($pdo, $id);
            break;

        // Parents
        case 'parents':
            ParentController::list($pdo);
            break;
        case 'parent':
            ParentController::get($pdo, $id);
            break;
        case 'parent_save':
            ParentController::save($pdo);
            break;
        case 'parent_delete':
            ParentController::delete($pdo, $id);
            break;

        // Students
        case 'students':
            StudentController::list($pdo);
            break;
        case 'student':
            StudentController::get($pdo, $id);
            break;
        case 'student_save':
            StudentController::save($pdo);
            break;
        case 'student_photo_upload':
            StudentController::uploadPhoto($pdo, $id);
            break;
        case 'student_photo':
            StudentController::servePhoto($pdo, $id);
            break;
        case 'student_transfer':
            StudentController::transferOrPromote($pdo);
            break;
        case 'student_delete':
            StudentController::delete($pdo, $id);
            break;

        // Documents
        case 'documents':
            DocumentController::list($pdo);
            break;
        case 'document_upload':
            DocumentController::upload($pdo);
            break;
        case 'document_view':
            DocumentController::serve($pdo, $id, false);
            break;
        case 'document_download':
            DocumentController::serve($pdo, $id, true);
            break;
        case 'document_delete':
            DocumentController::delete($pdo, $id);
            break;

        // Classes
        case 'classes':
            ClassController::list($pdo);
            break;
        case 'class_save':
            ClassController::save($pdo);
            break;
        case 'class_delete':
            ClassController::delete($pdo, $id);
            break;

        // Attendance
        case 'student_attendance':
            AttendanceController::getStudentAttendance($pdo);
            break;
        case 'student_attendance_save':
            AttendanceController::saveStudentAttendance($pdo);
            break;
        case 'teacher_attendance':
            AttendanceController::getTeacherAttendance($pdo);
            break;
        case 'teacher_attendance_save':
            AttendanceController::saveTeacherAttendance($pdo);
            break;

        // Competitions
        case 'competitions':
            CompetitionController::list($pdo);
            break;
        case 'competition':
            CompetitionController::get($pdo, $id);
            break;
        case 'competition_save':
            CompetitionController::save($pdo);
            break;
        case 'competition_participant_save':
            CompetitionController::saveParticipant($pdo);
            break;
        case 'competition_participant_delete':
            CompetitionController::removeParticipant($pdo, $id);
            break;
        case 'competition_delete':
            CompetitionController::delete($pdo, $id);
            break;

        // Exams
        case 'exams':
            ExamController::list($pdo);
            break;
        case 'exam':
            ExamController::get($pdo, $id);
            break;
        case 'exam_save':
            ExamController::save($pdo);
            break;
        case 'exam_register':
            ExamController::registerStudents($pdo);
            break;
        case 'exam_unregister':
            ExamController::unregisterStudent($pdo);
            break;
        case 'exam_marks_save':
            ExamController::saveMarks($pdo);
            break;
        case 'exam_delete':
            ExamController::delete($pdo, $id);
            break;

        // Mal Lakunu
        case 'mal_lakunu':
            MalLakunuController::list($pdo);
            break;
        case 'mal_lakunu_save':
            MalLakunuController::save($pdo);
            break;
        case 'mal_lakunu_delete':
            MalLakunuController::delete($pdo, $id);
            break;

        // Refreshments
        case 'refreshments':
            RefreshmentController::list($pdo);
            break;
        case 'refreshment_save':
            RefreshmentController::save($pdo);
            break;
        case 'refreshment_delete':
            RefreshmentController::delete($pdo, $id);
            break;

        // Office Administration
        case 'office_sections':
            OfficeAdminController::listSections($pdo);
            break;
        case 'office_assignment_save':
            OfficeAdminController::saveAssignment($pdo);
            break;
        case 'office_assignment_delete':
            OfficeAdminController::deleteAssignment($pdo, $id);
            break;

        // Announcements
        case 'announcements':
            AnnouncementController::list($pdo);
            break;
        case 'announcement_save':
            AnnouncementController::save($pdo);
            break;
        case 'announcement_delete':
            AnnouncementController::delete($pdo, $id);
            break;

        // Reports
        case 'report':
            ReportController::generate($pdo);
            break;

        // System, Users, Backups, Audit
        case 'users':
            SystemController::users($pdo);
            break;
        case 'user_save':
            SystemController::saveUser($pdo);
            break;
        case 'user_delete':
            SystemController::deleteUser($pdo, $id);
            break;
        case 'audit_logs':
            SystemController::auditLogs($pdo);
            break;
        case 'backups':
            SystemController::backups($pdo);
            break;
        case 'backup_create':
            SystemController::createBackup($pdo);
            break;
        case 'backup_download':
            SystemController::downloadBackup();
            break;
        case 'backup_restore':
            SystemController::restoreBackup($pdo);
            break;
        case 'settings':
            SystemController::settings($pdo);
            break;
        case 'settings_save':
            SystemController::saveSettings($pdo);
            break;
        case 'remove_sample_data':
            SystemController::removeSampleData($pdo);
            break;

        default:
            Helpers::jsonError('හඳුනා නොගත් API විධානයකි.', 404);
    }
} catch (Throwable $e) {
    if (in_array($action, $binaryActions, true)) {
        http_response_code(500);
        exit('ගොනුව ලබා ගැනීමේදී දෝෂයක් ඇතිවිය.');
    }
    Helpers::jsonError('පද්ධති දෝෂයකි: ' . $e->getMessage(), 500);
}
