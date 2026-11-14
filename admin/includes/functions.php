<?php
// admin/includes/functions.php - Admin Helper Functions

/**
 * Display a success message
 */
function show_success($message) {
    echo '<div style="background:#d4edda; color:#155724; padding:15px; border-radius:8px; margin-bottom:20px; border:1px solid #c3e6cb;">✅ ' . htmlspecialchars($message) . '</div>';
}

/**
 * Display an error message
 */
function show_error($message) {
    echo '<div style="background:#f8d7da; color:#721c24; padding:15px; border-radius:8px; margin-bottom:20px; border:1px solid #f5c6cb;">❌ ' . htmlspecialchars($message) . '</div>';
}

/**
 * Display a warning message
 */
function show_warning($message) {
    echo '<div style="background:#fff3cd; color:#856404; padding:15px; border-radius:8px; margin-bottom:20px; border:1px solid #ffc107;">⚠️ ' . htmlspecialchars($message) . '</div>';
}

/**
 * Get pagination HTML
 */
function get_pagination($current_page, $total_pages, $base_url) {
    if ($total_pages <= 1) return '';
    
    $html = '<div style="display:flex; gap:5px; justify-content:center; margin:20px 0; flex-wrap:wrap;">';
    
    if ($current_page > 1) {
        $html .= '<a href="' . $base_url . '&page=' . ($current_page - 1) . '" style="padding:8px 15px; border:1px solid #ddd; border-radius:5px; text-decoration:none; color:#4a90d9;">« Prev</a>';
    }
    
    for ($i = 1; $i <= $total_pages; $i++) {
        if ($i == $current_page) {
            $html .= '<span style="padding:8px 15px; border:1px solid #4a90d9; border-radius:5px; background:#4a90d9; color:white;">' . $i . '</span>';
        } else {
            $html .= '<a href="' . $base_url . '&page=' . $i . '" style="padding:8px 15px; border:1px solid #ddd; border-radius:5px; text-decoration:none; color:#4a90d9;">' . $i . '</a>';
        }
    }
    
    if ($current_page < $total_pages) {
        $html .= '<a href="' . $base_url . '&page=' . ($current_page + 1) . '" style="padding:8px 15px; border:1px solid #ddd; border-radius:5px; text-decoration:none; color:#4a90d9;">Next »</a>';
    }
    
    $html .= '</div>';
    return $html;
}

/**
 * Get status badge HTML
 */
function get_status_badge($status) {
    $colors = [
        'Active' => '#28a745',
        'Inactive' => '#dc3545',
        'Pending' => '#ffc107',
        'Completed' => '#28a745',
        'Verified' => '#4a90d9',
        'Scheduled' => '#4a90d9',
        'Confirmed' => '#28a745',
        'Cancelled' => '#dc3545',
        'Expired' => '#6c7a8a',
        'Published' => '#28a745',
        'Draft' => '#ffc107',
        'Archived' => '#6c7a8a'
    ];
    
    $color = $colors[$status] ?? '#6c7a8a';
    return '<span style="display:inline-block; padding:2px 12px; border-radius:12px; font-size:12px; font-weight:600; background:' . $color . '20; color:' . $color . ';">' . $status . '</span>';
}

/**
 * Format date
 */
function format_date($date, $format = 'M d, Y') {
    if (!$date) return 'N/A';
    return date($format, strtotime($date));
}

/**
 * Truncate text
 */
function truncate($text, $length = 50) {
    if (strlen($text) <= $length) return $text;
    return substr($text, 0, $length) . '...';
}
?>