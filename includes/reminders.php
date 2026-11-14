<?php
// Automated appointment reminders
function sendAppointmentReminders($database) {
    $tomorrow = date('Y-m-d', strtotime('+1 day'));
    
    // Get appointments for tomorrow
    $stmt = $database->prepare("
        SELECT a.*, p.first_name, p.last_name, p.phone, u.email 
        FROM appointments a
        JOIN patients p ON a.patient_id = p.id
        JOIN users u ON p.user_id = u.id
        WHERE a.appointment_date = ? AND a.status IN ('Scheduled', 'Confirmed')
    ");
    $stmt->bind_param("s", $tomorrow);
    $stmt->execute();
    $result = $stmt->get_result();
    
    while ($appointment = $result->fetch_assoc()) {
        // Create notification
        $stmt2 = $database->prepare("
            INSERT INTO notifications (user_id, title, message, type) 
            VALUES (?, 'Appointment Reminder', ?, 'Appointment')
        ");
        $message = "Reminder: You have an appointment tomorrow at " . 
                   date('h:i A', strtotime($appointment['appointment_time']));
        $stmt2->bind_param("is", $appointment['user_id'], $message);
        $stmt2->execute();
        
        // In production, also send SMS/Email here
    }
}
?>