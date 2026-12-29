<?php
require_once '../../includes/auth.php';
require_role('doctor');

require_once '../../config/database.php';

$pageTitle = 'Mark Appointment as No Show';

$userId = $_SESSION['user_id'] ?? null;

$stmt = $pdo->prepare("
    SELECT id
    FROM doctors
    WHERE user_id = ?
    LIMIT 1
");
$stmt->execute([$userId]);
$doctor = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$doctor) {
    flash('error', 'Doctor account not found.');
    redirect('../../index.php');
}

$doctorId = $doctor['id'];

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    flash('error', 'Invalid request.');
    redirect('today.php');
}

check_csrf();

$appointmentId = filter_input(INPUT_POST, 'appointment_id', FILTER_VALIDATE_INT);

if (!$appointmentId) {
    flash('error', 'Invalid appointment.');
    redirect('today.php');
}

try {
    $stmt = $pdo->prepare("
        SELECT id, status
        FROM appointments
        WHERE id = ?
          AND doctor_id = ?
        LIMIT 1
    ");
    $stmt->execute([$appointmentId, $doctorId]);
    $appointment = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$appointment) {
        flash('error', 'Appointment not found.');
        redirect('today.php');
    }

    if ($appointment['status'] !== 'booked') {
        flash('error', 'Only booked appointments can be marked as no-show.');
        redirect('today.php');
    }

    // Hubi in booqasho hore aan loo diiwaangelin
    $stmt = $pdo->prepare("
        SELECT id
        FROM visits
        WHERE appointment_id = ?
        LIMIT 1
    ");
    $stmt->execute([$appointmentId]);

    if ($stmt->fetch()) {
        flash('error', 'A visit has already been recorded for this appointment.');
        redirect('today.php');
    }

    $stmt = $pdo->prepare("
        UPDATE appointments
        SET status = 'no_show'
        WHERE id = ?
          AND doctor_id = ?
          AND status = 'booked'
    ");
    $stmt->execute([$appointmentId, $doctorId]);

    if ($stmt->rowCount() === 1) {
        flash('success', 'Appointment marked as no-show.');
    } else {
        flash('error', 'Appointment status could not be updated.');
    }

    redirect('today.php');

} catch (PDOException $e) {
    flash('error', 'A database error occurred.');
    redirect('today.php');
}