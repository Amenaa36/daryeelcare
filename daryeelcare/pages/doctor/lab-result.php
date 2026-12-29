<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';

require_role('doctor');

$pageTitle = 'Add Lab Result';

$userId = $_SESSION['user_id'] ?? null;
$message = '';
$error = '';

// Hel doctor ID
$stmt = $pdo->prepare("
    SELECT id
    FROM doctors
    WHERE user_id = ?
    LIMIT 1
");
$stmt->execute([$userId]);
$doctor = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$doctor) {
    die('Doctor account not found.');
}

$doctorId = $doctor['id'];

// Kaydi natiijada baaritaanka
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();

    $visitId = filter_input(INPUT_POST, 'visit_id', FILTER_VALIDATE_INT);
    $testName = trim($_POST['test_name'] ?? '');
    $result = trim($_POST['result'] ?? '');

    $filePath = null;
    $uploadedFile = null;

    if (!$visitId || $testName === '' || $result === '') {
        $error = 'Please fill in all required fields.';
    } elseif (strlen($testName) > 255) {
        $error = 'Test name is too long.';
    } else {
        // Hubi in visit-ku leeyahay dhakhtarkan
        $stmt = $pdo->prepare("
            SELECT v.id
            FROM visits v
            INNER JOIN appointments a
                ON a.id = v.appointment_id
            WHERE v.id = ?
              AND a.doctor_id = ?
            LIMIT 1
        ");
        $stmt->execute([$visitId, $doctorId]);

        if (!$stmt->fetch()) {
            $error = 'Invalid visit selected.';
        }
    }

    // Hubi file-ka haddii la soo geliyey
    if (
        !$error &&
        isset($_FILES['lab_file']) &&
        $_FILES['lab_file']['error'] !== UPLOAD_ERR_NO_FILE
    ) {
        $file = $_FILES['lab_file'];

        if ($file['error'] !== UPLOAD_ERR_OK) {
            $error = 'File upload failed.';
        } elseif ($file['size'] > 5 * 1024 * 1024) {
            $error = 'File must not exceed 5MB.';
        } else {
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->file($file['tmp_name']);

            $allowedTypes = [
                'application/pdf' => 'pdf',
                'image/jpeg' => 'jpg',
                'image/png' => 'png'
            ];

            if (!isset($allowedTypes[$mime])) {
                $error = 'Only PDF, JPG and PNG files are allowed.';
            } else {
                $uploadDir = __DIR__ . '/../../uploads/lab_results/';

                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0755, true);
                }

                $fileName = bin2hex(random_bytes(16))
                    . '.' . $allowedTypes[$mime];

                $filePath = 'uploads/lab_results/' . $fileName;
                $uploadedFile = $uploadDir . $fileName;

                if (
                    !move_uploaded_file(
                        $file['tmp_name'],
                        $uploadedFile
                    )
                ) {
                    $error = 'Could not save uploaded file.';
                }
            }
        }
    }

    // Geli database-ka
    if (!$error) {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO lab_results
                    (visit_id, test_name, result, file_path)
                VALUES (?, ?, ?, ?)
            ");

            $stmt->execute([
                $visitId,
                $testName,
                $result,
                $filePath
            ]);

            $message = 'Lab result saved successfully!';

        } catch (PDOException $e) {
            if ($uploadedFile && file_exists($uploadedFile)) {
                unlink($uploadedFile);
            }

            $error = 'Database error while saving lab result.';
        }
    }
}

// Soo qaad visits-ka dhakhtarkan
$stmt = $pdo->prepare("
    SELECT
        v.id,
        a.appointment_date,
        u.full_name AS patient_name
    FROM visits v
    INNER JOIN appointments a
        ON a.id = v.appointment_id
    INNER JOIN patients p
        ON p.id = a.patient_id
    INNER JOIN users u
        ON u.id = p.user_id
    WHERE a.doctor_id = ?
    ORDER BY a.appointment_date DESC
");
$stmt->execute([$doctorId]);
$visits = $stmt->fetchAll(PDO::FETCH_ASSOC);

include '../../includes/header.php';
?>

<div class="container">
    <h2>Add Laboratory Result</h2>

    <?php if ($message): ?>
        <div class="alert alert-success">
            <?= e($message) ?>
        </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="alert alert-danger">
            <?= e($error) ?>
        </div>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data">

        <?= csrf_field() ?>

        <div class="form-group">
            <label>Select Patient Visit</label>

            <select name="visit_id" required>
                <option value="">-- Select Visit --</option>

                <?php foreach ($visits as $visit): ?>
                    <option value="<?= e($visit['id']) ?>">
                        <?= e($visit['patient_name']) ?>
                        - <?= e($visit['appointment_date']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group">
            <label>Test Name</label>

            <input
                type="text"
                name="test_name"
                maxlength="255"
                required
            >
        </div>

        <div class="form-group">
            <label>Test Result</label>

            <textarea
                name="result"
                rows="5"
                required
            ></textarea>
        </div>

        <div class="form-group">
            <label>Upload PDF or Image (Optional)</label>

            <input
                type="file"
                name="lab_file"
                accept=".pdf,.jpg,.jpeg,.png"
            >

            <small>Maximum file size: 5MB.</small>
        </div>

        <button type="submit" class="btn btn-primary">
            Save Lab Result
        </button>

    </form>
</div>

<?php include '../../includes/footer.php'; ?>