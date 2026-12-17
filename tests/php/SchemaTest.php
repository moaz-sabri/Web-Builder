<?php
// database/schema.sql is the whole database (decision 0014): it must load, and its foreign keys must hold.
declare(strict_types=1);

use App\Core\{Database, Schema, SchemaUpgrader};

return [
    'schema.sql builds every table it declares' => function (): void {
        Schema::ensure();
        assert_true(Schema::tables() !== [], 'database/schema.sql declares no table');
        assert_same([], Schema::missing());
    },
    'foreign keys in schema.sql point at real tables and columns' => function (): void {
        Schema::ensure();
        if (!Database::isSqlite()) {
            return;   // MySQL already refused a broken foreign key while installing.
        }
        foreach (Schema::tables() as $table) {
            foreach (Database::select("PRAGMA foreign_key_list(\"$table\")") as $fk) {
                $columns = array_column(Database::select('PRAGMA table_info("' . $fk['table'] . '")'), 'name');
                assert_true(in_array($fk['to'], $columns, true), "$table.{$fk['from']} → {$fk['table']}.{$fk['to']}");
            }
        }
    },
    'db:upgrade adds and renames without losing rows' => function (): void {
        $pdo = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        $pdo->exec('CREATE TABLE users (id INTEGER PRIMARY KEY, old_uid VARCHAR(80) NOT NULL UNIQUE)');
        $pdo->exec("INSERT INTO users (old_uid) VALUES ('c1')");
        $upgrader = new SchemaUpgrader($pdo, [
            "CREATE TABLE users (id INTEGER PRIMARY KEY, new_uid VARCHAR(80) NOT NULL UNIQUE, note VARCHAR(20) NOT NULL DEFAULT 'a,b', code CHAR(3) NOT NULL, UNIQUE (note, code))",
            'CREATE TABLE logs (id INTEGER PRIMARY KEY, amount DECIMAL(10,2))',
        ], '-- rename: users.old_uid > new_uid');
        assert_same(['users.new_uid', 'users.note', 'users.code', 'logs'], $upgrader->missing());
        assert_same([], $upgrader->upgrade()['failed']);
        assert_same([], $upgrader->missing());
        assert_same('c1', $pdo->query('SELECT new_uid FROM users')->fetchColumn());
        assert_same([], $upgrader->upgrade()['done']);
    },
    'installing over existing tables needs --fresh' => function (): void {
        Schema::ensure();
        assert_throws(fn () => Schema::install(), RuntimeException::class);
    },
];
