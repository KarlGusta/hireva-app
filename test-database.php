
<?php

require_once __DIR__ . '/includes/database.php';

echo '<h2 style="color:green;">Hireva Database Connected Successfully!</h2>';

echo '<p>MySQL connection is working.</p>';

echo '<h3>Available Tables:</h3>';

$stmt = $pdo->query("SHOW TABLES");

echo '<ul>';

while ($table = $stmt->fetch(PDO::FETCH_NUM)) {
    echo '<li>' . htmlspecialchars($table[0]) . '</li>';
}

echo '</ul>';
