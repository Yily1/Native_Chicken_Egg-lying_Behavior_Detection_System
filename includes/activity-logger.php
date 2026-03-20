<?php
function logActivity($message) {
    $logFile = '../../logs/activity.log';
    $timestamp = date('Y-m-d H:i:s');
    $logMessage = "[$timestamp] $message
";
    file_put_contents($logFile, $logMessage, FILE_APPEND);
}
?>