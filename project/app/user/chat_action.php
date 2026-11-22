<?php
require '../base.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user'])) {
    echo json_encode(['status' => 'error', 'message' => 'Please login first']);
    exit;
}

$action = $_POST['action'] ?? '';
$currentUserId = $_SESSION['user']['id'];
$isAdmin = isset($_POST['is_admin']) && $_POST['is_admin'] == 1 && is_admin();

// 1. Send Message
if ($action === 'send') {
    $message = trim($_POST['message']);
    if ($isAdmin) {
        $targetUserId = $_POST['target_user_id'] ?? null;
        $sender = 'admin';
        if (!$targetUserId || empty($message)) {
            echo json_encode(['status' => 'error', 'message' => 'Invalid data']);
            exit;
        }
    } else {
        $sender = 'user';
        $targetUserId = $currentUserId;
        if (empty($message)) {
            echo json_encode(['status' => 'error', 'message' => 'Empty message']);
            exit;
        }
    }

    $stmt = $_db->prepare("INSERT INTO chat_messages (user_id, sender, message, is_read) VALUES (?, ?, ?, 0)");
    $stmt->execute([$targetUserId, $sender, $message]);
    echo json_encode(['status' => 'success']);
    exit;
}

// 2. Return unread count 
if ($action === 'fetch') {
    $userId = $isAdmin ? ($_POST['target_user_id'] ?? 0) : $currentUserId;
    
    // Query messages
    $stmt = $_db->prepare("SELECT * FROM chat_messages WHERE user_id = ? ORDER BY created_at ASC");
    $stmt->execute([$userId]);
    $messages = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Calculate unread count (specifically for user-side red dot)
    // If User request, calculate unread count sent by Admin
    $unreadCount = 0;
    if (!$isAdmin) {
        $countStmt = $_db->prepare("SELECT COUNT(*) FROM chat_messages WHERE user_id = ? AND sender = 'admin' AND is_read = 0");
        $countStmt->execute([$currentUserId]);
        $unreadCount = $countStmt->fetchColumn();
    }

    foreach ($messages as &$msg) {
        $msg['time'] = date('h:i A', strtotime($msg['created_at']));
    }

    echo json_encode([
        'status' => 'success', 
        'messages' => $messages, 
        'unread_count' => $unreadCount // Return unread count
    ]);
    exit;
}

// 3. Mark as Read (Called when frontend opens the window)
if ($action === 'mark_read') {
    $targetUserId = $_POST['target_user_id'] ?? null;
    if ($isAdmin) {
        $stmt = $_db->prepare("UPDATE chat_messages SET is_read = 1 WHERE user_id = ? AND sender = 'user' AND is_read = 0");
        $stmt->execute([$targetUserId]);
    } else {
        // User side call: Mark Admin messages as read
        $stmt = $_db->prepare("UPDATE chat_messages SET is_read = 1 WHERE user_id = ? AND sender = 'admin' AND is_read = 0");
        $stmt->execute([$currentUserId]);
    }
    echo json_encode(['status' => 'success']);
    exit;
}

// 4. Get User List (For Admin)
if ($action === 'get_users') {
    if (!$isAdmin) {
        echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
        exit;
    }
    try {
        $stmt = $_db->prepare("
            SELECT u.id, u.username, MAX(cm.created_at) as last_message_time,
            (SELECT message FROM chat_messages WHERE user_id = u.id ORDER BY created_at DESC LIMIT 1) as last_msg_text,
            (SELECT sender FROM chat_messages WHERE user_id = u.id ORDER BY created_at DESC LIMIT 1) as last_msg_sender,
            COUNT(CASE WHEN cm.is_read = 0 AND cm.sender = 'user' THEN 1 END) as unread_count
            FROM user u JOIN chat_messages cm ON u.id = cm.user_id
            GROUP BY u.id, u.username ORDER BY last_message_time DESC
        ");
        $stmt->execute();
        $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode(['status' => 'success', 'users' => $users]);
    } catch (Exception $e) {
        echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
    }
    exit;
}
?>