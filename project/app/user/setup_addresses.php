<?php
require '../base.php';

try {
    // Create user_address table
    $sql = "CREATE TABLE IF NOT EXISTS `user_address` (
      `id` int(11) NOT NULL AUTO_INCREMENT,
      `user_id` int(11) NOT NULL,
      `name` varchar(100) NOT NULL,
      `phone` varchar(20) NOT NULL,
      `address` text NOT NULL,
      `city` varchar(100) NOT NULL,
      `state` varchar(100) NOT NULL,
      `postcode` varchar(10) NOT NULL,
      `is_default` tinyint(1) DEFAULT 0,
      `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
      PRIMARY KEY (`id`),
      KEY `user_id` (`user_id`),
      CONSTRAINT `user_address_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `user` (`id`) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    
    $_db->exec($sql);
    
    echo "<h2>✅ Success!</h2>";
    echo "<p>User address table created successfully.</p>";
    echo "<p><a href='/user/my_addresses.php'>Go to My Addresses</a></p>";
    
} catch (PDOException $e) {
    echo "<h2>❌ Error</h2>";
    echo "<p>" . $e->getMessage() . "</p>";
}
?>
