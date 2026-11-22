<?php
$path_to_root = '..';
include '../admin_header.php'; 
?>

<div class="chat-admin-container">
    <div class="user-list" id="user-list">
        <h3>Recent Chats</h3>
        <div id="user-list-content"></div>
    </div>

    <div class="chat-area">
        <div class="chat-title" id="chat-title">Select a user to chat</div>
        <div class="messages" id="admin-messages">
            <div style="color: #999; text-align: center; margin-top: 50px;">
                <i class="fas fa-comments" style="font-size: 40px; margin-bottom: 10px;"></i><br>
                Select a user from the list to start chatting
            </div>
        </div>
        
        <div class="input-area" style="display:none;" id="input-area">
            <input type="hidden" id="target-user-id">
            <input type="text" id="admin-input" placeholder="Type a reply..." onkeypress="handleAdminEnter(event)">
            <button onclick="sendAdminMessage()"><i class="fas fa-paper-plane"></i> Send</button>
        </div>
    </div>
</div>

<?php include '../admin_footer.php'; ?>