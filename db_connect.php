<?php
// Database configuration
$db_host = "localhost";
$db_user = "root";
$db_pass = "";
$db_name = "kokurikulum";

try {
	// PHP 8+ throws mysqli_sql_exception on connect failure; handle that path.
	mysqli_report(MYSQLI_REPORT_OFF);

	// Connect to MySQL server first (no database selected)
	$conn = new mysqli($db_host, $db_user, $db_pass);
	if ($conn->connect_error) {
		throw new Exception("Connection failed: " . $conn->connect_error);
	}

	// Create database if missing, then select it
	if (!$conn->query("CREATE DATABASE IF NOT EXISTS `" . $conn->real_escape_string($db_name) . "` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci")) {
		throw new Exception("Could not create database: " . $conn->error);
	}
	if (!$conn->select_db($db_name)) {
		throw new Exception("Could not select database: " . $conn->error);
	}

	$conn->set_charset("utf8mb4");

	// Ensure core tables / demo users exist (safe to re-run)
	$schema_file = __DIR__ . DIRECTORY_SEPARATOR . "create_tables.sql";
	$users_check = $conn->query("SHOW TABLES LIKE 'users'");
	if ($users_check && $users_check->num_rows === 0 && is_readable($schema_file)) {
		$sql = file_get_contents($schema_file);
		// Strip CREATE DATABASE / USE lines; we already selected the DB
		$sql = preg_replace('/^\s*CREATE\s+DATABASE[\s\S]*?;\s*/im', '', $sql);
		$sql = preg_replace('/^\s*USE\s+`?[\w]+`?\s*;\s*/im', '', $sql);
		if (!$conn->multi_query($sql)) {
			throw new Exception("Schema import failed: " . $conn->error);
		}
		// Flush multi_query results
		while ($conn->more_results() && $conn->next_result()) {
			if ($result = $conn->store_result()) {
				$result->free();
			}
		}
	}

	mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
} catch (Throwable $e) {
	error_log("Database connection error: " . $e->getMessage());
	die("Sorry, there was a problem connecting to the database. Please try again later.");
}

// Function to clean input data
function clean_input($data) {
	global $conn;
	$data = trim($data);
	$data = stripslashes($data);
	$data = htmlspecialchars($data);
	return $conn->real_escape_string($data);
}

// Function to close database connection
function close_connection() {
	global $conn;
	if (isset($conn) && $conn instanceof mysqli) {
		$conn->close();
	}
}

register_shutdown_function('close_connection');
?>
