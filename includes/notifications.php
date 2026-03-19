<?php
/**
 * Notification Helper — Apostolic Vicariate of San Jose
 * Creates notifications for users across the system.
 */

require_once __DIR__ . '/db.php';

/**
 * Send a notification to a specific user
 */
function notify($user_id, $title, $message, $type = 'system', $link = null) {
    global $conn;
    $stmt = $conn->prepare("INSERT INTO notifications (user_id, title, message, type, link) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param('issss', $user_id, $title, $message, $type, $link);
    return $stmt->execute();
}

/**
 * Send notification to all users with a specific role
 */
function notifyRole($role, $title, $message, $type = 'system', $link = null) {
    global $conn;
    $r = $conn->prepare("SELECT id FROM users WHERE role=? AND status='active'");
    $r->bind_param('s', $role);
    $r->execute();
    $users = $r->get_result();
    while ($u = $users->fetch_assoc()) {
        notify($u['id'], $title, $message, $type, $link);
    }
}

/**
 * Send notification to all staff of a parish
 */
function notifyParishStaff($parish_id, $title, $message, $type = 'system', $link = null) {
    global $conn;
    $r = $conn->prepare("SELECT id FROM users WHERE parish_id=? AND role IN ('secretary','bookkeeper') AND status='active'");
    $r->bind_param('i', $parish_id);
    $r->execute();
    $users = $r->get_result();
    while ($u = $users->fetch_assoc()) {
        notify($u['id'], $title, $message, $type, $link);
    }
}

/**
 * Get unread notification count for a user
 */
function getUnreadCount($user_id) {
    global $conn;
    $stmt = $conn->prepare("SELECT COUNT(*) as c FROM notifications WHERE user_id=? AND is_read=0");
    $stmt->bind_param('i', $user_id);
    $stmt->execute();
    return (int)($stmt->get_result()->fetch_assoc()['c'] ?? 0);
}

/**
 * Mark notification as read
 */
function markNotificationRead($id, $user_id) {
    global $conn;
    $stmt = $conn->prepare("UPDATE notifications SET is_read=1 WHERE id=? AND user_id=?");
    $stmt->bind_param('ii', $id, $user_id);
    return $stmt->execute();
}

/**
 * Mark all notifications as read for a user
 */
function markAllRead($user_id) {
    global $conn;
    $stmt = $conn->prepare("UPDATE notifications SET is_read=1 WHERE user_id=? AND is_read=0");
    $stmt->bind_param('i', $user_id);
    return $stmt->execute();
}

/**
 * Log an action to the audit trail
 */
function auditLog($user_id, $action, $entity_type, $entity_id = null, $details = null) {
    global $conn;
    $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
    $stmt = $conn->prepare("INSERT INTO audit_trail (user_id, action, entity_type, entity_id, details, ip_address) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param('ississ', $user_id, $action, $entity_type, $entity_id, $details, $ip);
    return $stmt->execute();
}
