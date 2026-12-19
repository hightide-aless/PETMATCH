<?php
// bootstrap.php
try {
    $databasePath = getenv('DB_PATH');
    if ($databasePath === false || trim($databasePath) === '') {
        $databasePath = dirname(__DIR__, 2) . '/petmatch-data/database.sqlite';
    }

    $databaseDirectory = dirname($databasePath);
    if (!is_dir($databaseDirectory) && !mkdir($databaseDirectory, 0775, true) && !is_dir($databaseDirectory)) {
        throw new RuntimeException('No se pudo crear el directorio de la base de datos.');
    }

    // Preserve an existing database when moving to the external path.
    $legacyDatabasePath = getenv('LEGACY_DB_PATH');
    if ($legacyDatabasePath === false || trim($legacyDatabasePath) === '') {
        $legacyDatabasePath = __DIR__ . '/database.sqlite';
    }
    if (!is_file($databasePath) && is_file($legacyDatabasePath) && !copy($legacyDatabasePath, $databasePath)) {
        throw new RuntimeException('No se pudo copiar la base de datos existente.');
    }

    $pdo = new PDO('sqlite:' . $databasePath);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->exec("PRAGMA foreign_keys = ON;"); // Habilitar claves foráneas

    // --------------------------------------------------
    // 1. Tabla de USUARIOS (Cuidadores) - esquema enriquecido
    // --------------------------------------------------
    $sqlUsers = "CREATE TABLE IF NOT EXISTS users (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        nombre TEXT NOT NULL,
        email TEXT NOT NULL UNIQUE,
        password TEXT NOT NULL,
        role TEXT NOT NULL DEFAULT 'admin' CHECK(role IN ('admin', 'caregiver')),
        metros_cuadrados INTEGER NOT NULL,
        carga_mascotas INTEGER DEFAULT 0,
        reset_token TEXT,
        reset_expires INTEGER,
        created_at DATETIME DEFAULT (CURRENT_TIMESTAMP),
        updated_at DATETIME DEFAULT (CURRENT_TIMESTAMP)
    )";
    $pdo->exec($sqlUsers);

    // --------------------------------------------------
    // 2. Tabla de MASCOTAS (Entidad Principal) - enriquecida
    // --------------------------------------------------
    $sqlPets = "CREATE TABLE IF NOT EXISTS pets (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        nombre TEXT NOT NULL,
        especie TEXT NOT NULL,
        raza TEXT,
        energia INTEGER NOT NULL CHECK(energia BETWEEN 1 AND 10),
        descripcion TEXT,
        user_id INTEGER,
        created_at DATETIME DEFAULT (CURRENT_TIMESTAMP),
        updated_at DATETIME DEFAULT (CURRENT_TIMESTAMP),
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
    )";
    $pdo->exec($sqlPets);

    // Índice para consultas por cuidador
    $pdo->exec("CREATE INDEX IF NOT EXISTS idx_pets_user_id ON pets(user_id)");

    // Triggers para mantener updated_at (se ejecutan sólo si no fue modificado explícitamente)
    $pdo->exec(<<<'SQL'
CREATE TRIGGER IF NOT EXISTS users_update_timestamp
AFTER UPDATE ON users
WHEN NEW.updated_at = OLD.updated_at
BEGIN
  UPDATE users SET updated_at = CURRENT_TIMESTAMP WHERE id = NEW.id;
END;
SQL
    );

    $pdo->exec(<<<'SQL'
CREATE TRIGGER IF NOT EXISTS pets_update_timestamp
AFTER UPDATE ON pets
WHEN NEW.updated_at = OLD.updated_at
BEGIN
  UPDATE pets SET updated_at = CURRENT_TIMESTAMP WHERE id = NEW.id;
END;
SQL
    );

    // Para bases existentes: añadir columnas si no existen (ALTER TABLE ADD COLUMN)
    function table_has_column($pdo, $table, $col) {
        $stmt = $pdo->query("PRAGMA table_info('" . $table . "')");
        $cols = $stmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($cols as $c) if (strcasecmp($c['name'], $col) === 0) return true;
        return false;
    }

    // Usuarios: columnas opcionales
    if (!table_has_column($pdo, 'users', 'reset_token')) {
        $pdo->exec("ALTER TABLE users ADD COLUMN reset_token TEXT");
    }
    if (!table_has_column($pdo, 'users', 'reset_expires')) {
        $pdo->exec("ALTER TABLE users ADD COLUMN reset_expires INTEGER");
    }
    if (!table_has_column($pdo, 'users', 'role')) {
        $pdo->exec("ALTER TABLE users ADD COLUMN role TEXT NOT NULL DEFAULT 'admin'");
    }
    if (!table_has_column($pdo, 'users', 'created_at')) {
        $pdo->exec("ALTER TABLE users ADD COLUMN created_at DATETIME");
    }
    if (!table_has_column($pdo, 'users', 'updated_at')) {
        $pdo->exec("ALTER TABLE users ADD COLUMN updated_at DATETIME");
    }

    // Mascotas: columnas opcionales
    if (!table_has_column($pdo, 'pets', 'created_at')) {
        $pdo->exec("ALTER TABLE pets ADD COLUMN created_at DATETIME");
    }
    if (!table_has_column($pdo, 'pets', 'updated_at')) {
        $pdo->exec("ALTER TABLE pets ADD COLUMN updated_at DATETIME");
    }
    if (!table_has_column($pdo, 'pets', 'energia')) {
        // si no existe, añadir sin CHECK (si requiere validación a futuro, se realiza por trigger abajo)
        $pdo->exec("ALTER TABLE pets ADD COLUMN energia INTEGER DEFAULT 1");
    }

    // Si la DB existente no soporta CHECK agregado en CREATE (por ser una tabla vieja), añadimos triggers que validen rango en INSERT/UPDATE
    $pdo->exec(<<<'SQL'
CREATE TRIGGER IF NOT EXISTS pets_energia_check
BEFORE INSERT ON pets
BEGIN
  SELECT CASE WHEN NEW.energia IS NULL OR NEW.energia < 1 OR NEW.energia > 10 THEN RAISE(ABORT, 'energia fuera de rango (1-10)') END;
END;
SQL
    );
    $pdo->exec(<<<'SQL'
CREATE TRIGGER IF NOT EXISTS pets_energia_check_update
BEFORE UPDATE ON pets
BEGIN
  SELECT CASE WHEN NEW.energia IS NULL OR NEW.energia < 1 OR NEW.energia > 10 THEN RAISE(ABORT, 'energia fuera de rango (1-10)') END;
END;
SQL
    );

} catch (PDOException $e) {
    die("Error de conexión: " . $e->getMessage());
}
?>
