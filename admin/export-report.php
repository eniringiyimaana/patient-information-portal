<?php
session_start();

// Check if logged in as admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("location: ../login.php");
    exit;
}

// Import database
include("../connection.php");

$type = isset($_GET['type']) ? $_GET['type'] : 'appointments';
$format = isset($_GET['format']) ? $_GET['format'] : 'csv';

// Set headers for CSV download
if ($format == 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=' . $type . '_report_' . date('Y-m-d') . '.csv');
    
    $output = fopen('php://output', 'w');
    
    // Add UTF-8 BOM for Excel compatibility
    fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
    
    switch ($type) {
        case 'appointments':
            // Appointments Report
            fputcsv($output, ['ID', 'Appointment #', 'Patient', 'Doctor', 'Session', 'Date', 'Time', 'Status', 'Booked On']);
            
            $sql = "SELECT a.*, s.title, s.scheduledate, s.scheduletime,
                           u_p.first_name as patient_first, u_p.last_name as patient_last,
                           u_d.first_name as doctor_first, u_d.last_name as doctor_last
                    FROM appointments a
                    JOIN patients p ON a.patient_id = p.id
                    JOIN users u_p ON p.user_id = u_p.id
                    JOIN schedules s ON a.schedule_id = s.scheduleid
                    JOIN doctors d ON s.doctor_id = d.id
                    JOIN users u_d ON d.user_id = u_d.id
                    ORDER BY a.created_at DESC";
            
            $result = $database->query($sql);
            while ($row = $result->fetch_assoc()) {
                fputcsv($output, [
                    $row['id'],
                    $row['appointment_number'],
                    $row['patient_first'] . ' ' . $row['patient_last'],
                    $row['doctor_first'] . ' ' . $row['doctor_last'],
                    $row['title'],
                    $row['scheduledate'],
                    $row['scheduletime'],
                    $row['status'],
                    $row['created_at']
                ]);
            }
            break;
            
        case 'patients':
            // Patients Report
            fputcsv($output, ['ID', 'Patient #', 'Name', 'Email', 'Phone', 'Gender', 'Date of Birth', 'Address', 'City', 'District', 'Registered']);
            
            $sql = "SELECT p.*, u.first_name, u.last_name, u.email, u.phone
                    FROM patients p
                    JOIN users u ON p.user_id = u.id
                    ORDER BY p.id DESC";
            
            $result = $database->query($sql);
            while ($row = $result->fetch_assoc()) {
                fputcsv($output, [
                    $row['id'],
                    $row['patient_number'],
                    $row['first_name'] . ' ' . $row['last_name'],
                    $row['email'],
                    $row['phone'],
                    $row['gender'],
                    $row['date_of_birth'],
                    $row['address'],
                    $row['city'],
                    $row['district'],
                    $row['created_at']
                ]);
            }
            break;
            
        case 'doctors':
            // Doctors Report
            fputcsv($output, ['ID', 'Doctor #', 'Name', 'Email', 'Phone', 'Specialization', 'License', 'Experience', 'Consultation Fee']);
            
            $sql = "SELECT d.*, u.first_name, u.last_name, u.email, u.phone, s.sname as specialty_name
                    FROM doctors d
                    JOIN users u ON d.user_id = u.id
                    LEFT JOIN specialties s ON d.specialization = s.id
                    ORDER BY d.id DESC";
            
            $result = $database->query($sql);
            while ($row = $result->fetch_assoc()) {
                fputcsv($output, [
                    $row['id'],
                    $row['doctor_number'],
                    $row['first_name'] . ' ' . $row['last_name'],
                    $row['email'],
                    $row['phone'],
                    $row['specialty_name'] ?? 'Not specified',
                    $row['license_number'],
                    $row['years_of_experience'],
                    $row['consultation_fee'] ?? '0.00'
                ]);
            }
            break;
            
        case 'lab':
            // Lab Results Report
            fputcsv($output, ['ID', 'Patient', 'Patient #', 'Test Name', 'Category', 'Sample Type', 'Status', 'Result Value', 'Reference Range', 'Result Date', 'Uploaded']);
            
            $sql = "SELECT l.*, u.first_name, u.last_name, p.patient_number
                    FROM laboratory_results l
                    JOIN patients p ON l.patient_id = p.id
                    JOIN users u ON p.user_id = u.id
                    ORDER BY l.created_at DESC";
            
            $result = $database->query($sql);
            while ($row = $result->fetch_assoc()) {
                fputcsv($output, [
                    $row['id'],
                    $row['first_name'] . ' ' . $row['last_name'],
                    $row['patient_number'],
                    $row['test_name'],
                    $row['test_category'],
                    $row['sample_type'],
                    $row['status'],
                    $row['result_value'],
                    $row['reference_range'],
                    $row['result_date'],
                    $row['created_at']
                ]);
            }
            break;
            
        case 'prescriptions':
            // Prescriptions Report
            fputcsv($output, ['ID', 'Prescription #', 'Patient', 'Patient #', 'Doctor', 'Medication', 'Dosage', 'Frequency', 'Duration', 'Quantity', 'Status', 'Date']);
            
            $sql = "SELECT p.*, 
                           u_p.first_name as patient_first, u_p.last_name as patient_last,
                           pat.patient_number,
                           u_d.first_name as doctor_first, u_d.last_name as doctor_last
                    FROM prescriptions p
                    JOIN patients pat ON p.patient_id = pat.id
                    JOIN users u_p ON pat.user_id = u_p.id
                    JOIN doctors d ON p.doctor_id = d.id
                    JOIN users u_d ON d.user_id = u_d.id
                    ORDER BY p.created_at DESC";
            
            $result = $database->query($sql);
            while ($row = $result->fetch_assoc()) {
                fputcsv($output, [
                    $row['id'],
                    $row['prescription_number'],
                    $row['patient_first'] . ' ' . $row['patient_last'],
                    $row['patient_number'],
                    $row['doctor_first'] . ' ' . $row['doctor_last'],
                    $row['medication_name'],
                    $row['dosage'],
                    $row['frequency'],
                    $row['duration'],
                    $row['quantity'],
                    $row['status'],
                    $row['prescription_date']
                ]);
            }
            break;
            
        default:
            fputcsv($output, ['Error', 'Invalid report type']);
            break;
    }
    
    fclose($output);
    exit;
}
?>