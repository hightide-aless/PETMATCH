<?php
try {
    $p = new PDO('sqlite:database/database.sqlite');
    $p->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    echo "USERS\n";
    $users = $p->query("PRAGMA table_info('users')")->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode($users, JSON_PRETTY_PRINT) . "\n\n";

    echo "PETS\n";
    $pets = $p->query("PRAGMA table_info('pets')")->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode($pets, JSON_PRETTY_PRINT) . "\n\n";

    echo "INDEXES\n";
    $idx = $p->query("SELECT name,tbl_name,sql FROM sqlite_master WHERE type='index' AND tbl_name IN ('users','pets')")->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode($idx, JSON_PRETTY_PRINT) . "\n\n";

    echo "TRIGGERS\n";
    $tr = $p->query("SELECT name,tbl_name,sql FROM sqlite_master WHERE type='trigger' AND tbl_name IN ('users','pets')")->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode($tr, JSON_PRETTY_PRINT) . "\n";

} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
