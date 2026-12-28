<?php

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/farmer_data.php';

function consultationExperts()
{
    return ['Dr. Farid Ahmed', 'Agr. Nasima Khanom', 'Dr. Kamal Hasan', 'Dr. Mizanur Rahman'];
}

function consultationStatusClass($status)
{
    if ($status === 'Completed') {
        return 'status-success';
    }

    if ($status === 'Cancelled') {
        return 'status-danger';
    }

    return 'status-info';
}

function consultationSelectSql()
{
    return "
        SELECT
            con.id,
            con.farmer_id,
            f.name AS farmer,
            con.expert,
            con.topic,
            con.consultation_date AS date,
            con.status
        FROM consultations con
        INNER JOIN farmers f ON f.id = con.farmer_id
    ";
}

function getAllConsultations()
{
    global $pdo;

    return $pdo->query(consultationSelectSql() . ' ORDER BY con.id ASC')->fetchAll();
}

function findConsultationById($id)
{
    global $pdo;

    $stmt = $pdo->prepare(consultationSelectSql() . ' WHERE con.id = ? LIMIT 1');
    $stmt->execute([$id]);

    return $stmt->fetch() ?: null;
}

function validateConsultation(array $input)
{
    $data = [
        'farmer_id' => trim($input['farmer_id'] ?? ''),
        'expert'    => trim($input['expert'] ?? ''),
        'topic'     => trim($input['topic'] ?? ''),
        'date'      => trim($input['date'] ?? ''),
    ];

    if (in_array('', $data, true)) {
        return [null, 'Please complete all required fields.'];
    }

    if (!in_array($data['expert'], consultationExperts(), true)) {
        return [null, 'Please select a valid expert.'];
    }

    $farmer = findFarmerById($data['farmer_id']);

    if (!$farmer) {
        return [null, 'Please select a valid farmer.'];
    }

    if ($farmer['status'] !== 'Active') {
        return [null, 'Inactive farmers cannot book consultations.'];
    }

    if (!isIsoDate($data['date'])) {
        return [null, 'Please enter a valid date.'];
    }

    return [$data, ''];
}

function nextConsultationId()
{
    global $pdo;

    $row = $pdo->query(
        'SELECT MAX(CAST(SUBSTRING(id, 4) AS UNSIGNED)) AS max_number FROM consultations'
    )->fetch();

    return 'CON' . str_pad(((int) ($row['max_number'] ?? 0)) + 1, 3, '0', STR_PAD_LEFT);
}

function saveConsultation(array $data)
{
    global $pdo;

    try {
        $pdo->prepare(
            "INSERT INTO consultations
                (id, farmer_id, expert, topic, consultation_date, status)
             VALUES (?, ?, ?, ?, ?, 'Scheduled')"
        )->execute([
            nextConsultationId(), $data['farmer_id'], $data['expert'], $data['topic'], $data['date'],
        ]);

        return true;
    } catch (PDOException $e) {
        return false;
    }
}

// Scheduled <-> Completed. Cancelled consultations cannot be changed.
function updateConsultation($id, array $data, $status)
{
    global $pdo;

    $consultation = findConsultationById($id);

    if (!$consultation) {
        return [false, 'Consultation not found.'];
    }

    if ($consultation['status'] === 'Cancelled') {
        return [false, 'A cancelled consultation cannot be changed.'];
    }

    if (!in_array($status, ['Scheduled', 'Completed'], true)) {
        return [false, 'Please select a valid status.'];
    }

    if (!in_array($data['expert'], consultationExperts(), true)) {
        return [false, 'Please select a valid expert.'];
    }

    if (!isIsoDate($data['date'])) {
        return [false, 'Please enter a valid date.'];
    }

    try {
        $pdo->prepare(
            'UPDATE consultations SET expert = ?, topic = ?, consultation_date = ?, status = ? WHERE id = ?'
        )->execute([$data['expert'], $data['topic'], $data['date'], $status, $id]);
    } catch (PDOException $e) {
        return [false, 'Unable to update the consultation. Please check the values.'];
    }

    return [true, ''];
}

function cancelConsultation($id)
{
    global $pdo;

    $consultation = findConsultationById($id);

    if (!$consultation || in_array($consultation['status'], ['Completed', 'Cancelled'], true)) {
        return false;
    }

    $pdo->prepare("UPDATE consultations SET status = 'Cancelled' WHERE id = ?")->execute([$id]);

    return true;
}
