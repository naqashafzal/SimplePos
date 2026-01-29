<?php
require_once __DIR__ . '/../config/db.php';

function getSetting($key) {
    global $pdo;
    try {
        $stmt = $pdo->prepare("SELECT setting_value FROM system_settings WHERE setting_key = ?");
        $stmt->execute([$key]);
        $result = $stmt->fetchColumn();
        return $result ? $result : null;
    } catch (PDOException $e) {
        return null;
    }
}

function updateSetting($key, $value) {
    global $pdo;
    try {
        // Check if exists
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM system_settings WHERE setting_key = ?");
        $stmt->execute([$key]);
        if ($stmt->fetchColumn() > 0) {
            $stmt = $pdo->prepare("UPDATE system_settings SET setting_value = ? WHERE setting_key = ?");
            $stmt->execute([$value, $key]);
        } else {
            $stmt = $pdo->prepare("INSERT INTO system_settings (setting_key, setting_value) VALUES (?, ?)");
            $stmt->execute([$key, $value]);
        }
        return true;
    } catch (PDOException $e) {
        return false;
    }
}

function formatCurrency($amount) {
    $symbol = getSetting('currency_symbol');
    if (!$symbol) $symbol = '$'; // Default
    return $symbol . number_format($amount, 2);
}
?>
