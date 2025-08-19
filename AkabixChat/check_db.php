<?php
require_once 'includes/config.php';

echo "Users table structure:\n";
$result = $conn->query('DESCRIBE users');
while ($row = $result->fetch_assoc()) {
    print_r($row);
}

echo "\n\nChats table structure:\n";
$result = $conn->query('DESCRIBE chats');
while ($row = $result->fetch_assoc()) {
    print_r($row);
}
?>