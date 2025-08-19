<?php
session_start();
require_once '../includes/config.php';

$user_id = $_SESSION['user_id'];
$result = $conn->query("SELECT user_id, username, profile_pic, phone_number FROM users WHERE user_id != $user_id");

if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        ?>
        <div class="contact-item"
             data-user-id="<?php echo $row['user_id']; ?>"
             data-username="<?php echo htmlspecialchars($row['username']); ?>"
             data-phone="<?php echo htmlspecialchars($row['phone_number']); ?>">
            <img src="assets/uploads/profiles/<?php echo htmlspecialchars($row['profile_pic']); ?>" class="profile-pic small">
            <span><?php echo htmlspecialchars($row['username']); ?></span>
            <span style="font-size:12px;color:#888;margin-left:8px;"><?php echo htmlspecialchars($row['phone_number']); ?></span>
        </div>
        <?php
    }
} else {
    echo '<div style="padding: 15px; color: #888;">No users found.</div>';
}
?>