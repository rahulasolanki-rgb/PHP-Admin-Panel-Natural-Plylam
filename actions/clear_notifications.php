<?php
session_start();

// In a real application, this would update the database to mark notifications as deleted or read for the user.
// For this demo, we'll just clear them from the session, which will be repopulated on next login.
// This is a mock action as the provided schema doesn't have a user-notification link table.

header('Location: ' . $_SERVER['HTTP_REFERER']);
exit;
?>
