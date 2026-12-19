<?php
try {
    require_once dirname(__DIR__) . '/config.php';

    if ($pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql') {
        $users = $pdo->query("SHOW COLUMNS FROM users")->fetchAll(PDO::FETCH_ASSOC);
        $pets = $pdo->query("SHOW COLUMNS FROM pets")->fetchAll(PDO::FETCH_ASSOC);
        $idx = $pdo->query("SELECT TABLE_NAME, INDEX_NAME, COLUMN_NAME FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name IN ('users', 'pets')")->fetchAll(PDO::FETCH_ASSOC);
        $tr = $pdo->query("SELECT TRIGGER_NAME, EVENT_OBJECT_TABLE FROM information_schema.triggers WHERE trigger_schema = DATABASE() AND event_object_table IN ('users', 'pets')")->fetchAll(PDO::FETCH_ASSOC);
    } else {
        $users = $pdo->query("PRAGMA table_info('users')")->fetchAll(PDO::FETCH_ASSOC);
        $pets = $pdo->query("PRAGMA table_info('pets')")->fetchAll(PDO::FETCH_ASSOC);
        $idx = $pdo->query("SELECT name,tbl_name,sql FROM sqlite_master WHERE type='index' AND tbl_name IN ('users','pets')")->fetchAll(PDO::FETCH_ASSOC);
        $tr = $pdo->query("SELECT name,tbl_name,sql FROM sqlite_master WHERE type='trigger' AND tbl_name IN ('users','pets')")->fetchAll(PDO::FETCH_ASSOC);
    }

    echo "USERS\n" . json_encode($users, JSON_PRETTY_PRINT) . "\n\n";
    echo "PETS\n" . json_encode($pets, JSON_PRETTY_PRINT) . "\n\n";
    echo "INDEXES\n" . json_encode($idx, JSON_PRETTY_PRINT) . "\n\n";
    echo "TRIGGERS\n" . json_encode($tr, JSON_PRETTY_PRINT) . "\n";

} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
