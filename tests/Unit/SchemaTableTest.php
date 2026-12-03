<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Core\Blueprint;
use App\Core\Config;
use App\Core\Database;
use App\Core\Schema;
use PDO;
use PHPUnit\Framework\TestCase;
use ReflectionClass;

final class SchemaTableTest extends TestCase
{
    private $originalDriver;

    protected function setUp(): void
    {
        $this->originalDriver = getenv('DB_CONNECTION');
        Config::set('database.connection', 'sqlite');
        putenv('DB_CONNECTION=sqlite');
        $_ENV['DB_CONNECTION'] = 'sqlite';
        $_SERVER['DB_CONNECTION'] = 'sqlite';
    }

    protected function tearDown(): void
    {
        Config::reset();
        if ($this->originalDriver === false) {
            putenv('DB_CONNECTION');
            unset($_ENV['DB_CONNECTION'], $_SERVER['DB_CONNECTION']);
        } else {
            putenv('DB_CONNECTION=' . $this->originalDriver);
            $_ENV['DB_CONNECTION'] = $this->originalDriver;
            $_SERVER['DB_CONNECTION'] = $this->originalDriver;
        }
    }

    private function database(): Database
    {
        $reflection = new ReflectionClass(Database::class);
        $db = $reflection->newInstanceWithoutConstructor();
        $connection = $reflection->getProperty('pdo');
        $connection->setAccessible(true);
        $pdo = new PDO('sqlite::memory:', null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        $pdo->exec('PRAGMA foreign_keys = ON');
        $connection->setValue($db, $pdo);
        return $db;
    }

    public function testSqliteAlterPreservesDataAndSchemaAndEnforcesConstraints(): void
    {
        $db = $this->database();
        $pdo = $db->getConnection();
        $pdo->exec('CREATE TABLE roles (id INTEGER PRIMARY KEY)');
        $pdo->exec('CREATE TABLE users (id INTEGER PRIMARY KEY AUTOINCREMENT, role_id INTEGER, name TEXT, name_upper TEXT GENERATED ALWAYS AS (upper(name)) STORED)');
        $pdo->exec('CREATE INDEX old_users_name_idx ON users (name)');
        $pdo->exec('CREATE TABLE audit (user_id INTEGER)');
        $pdo->exec('CREATE TRIGGER users_audit AFTER INSERT ON users BEGIN INSERT INTO audit VALUES (new.id); END');
        $pdo->exec('CREATE VIEW user_names AS SELECT name FROM users');
        $pdo->exec('CREATE TABLE children (user_id INTEGER REFERENCES users(id))');
        $pdo->exec("INSERT INTO roles VALUES (1); INSERT INTO users (id, role_id, name) VALUES (10, 1, 'Ann'); INSERT INTO children VALUES (10); INSERT INTO users (id, name) VALUES (50, 'Deleted'); DELETE FROM users WHERE id = 50");

        Schema::table($db, 'users', function (Blueprint $table): void {
            $table->foreign('role_id')->references('id')->on('roles')->onDelete('SET NULL');
            $table->string('email')->nullable()->unique()->index();
            $table->check('role_id IS NULL OR role_id > 0', 'role_positive');
        });

        self::assertSame('ANN', $pdo->query('SELECT name_upper FROM users WHERE id = 10')->fetchColumn());
        self::assertSame('Ann', $pdo->query('SELECT name FROM user_names')->fetchColumn());
        self::assertSame(1, (int) $pdo->query('SELECT count(*) FROM children')->fetchColumn());
        self::assertSame(1, (int) $pdo->query('PRAGMA foreign_keys')->fetchColumn());
        self::assertCount(1, $pdo->query('PRAGMA foreign_key_list(users)')->fetchAll());
        $indexes = $pdo->query('PRAGMA index_list(users)')->fetchAll();
        self::assertCount(3, $indexes);
        $pdo->exec("INSERT INTO users (role_id, name, email) VALUES (1, 'Bob', 'b@example.com')");
        self::assertSame('51', $pdo->lastInsertId());
        self::assertSame(3, (int) $pdo->query('SELECT count(*) FROM audit')->fetchColumn());
        try {
            $pdo->exec("INSERT INTO users (role_id, name, email) VALUES (1, 'Duplicate', 'b@example.com')");
            self::fail('Expected unique constraint to reject duplicate email.');
        } catch (\PDOException $e) {
            self::assertStringContainsString('UNIQUE constraint failed', $e->getMessage());
        }
        try {
            $pdo->exec("INSERT INTO users (role_id, name) VALUES (99, 'Invalid')");
            self::fail('Expected foreign key to reject an unknown role.');
        } catch (\PDOException $e) {
            self::assertStringContainsString('FOREIGN KEY constraint failed', $e->getMessage());
        }
        $pdo->exec('DELETE FROM roles WHERE id = 1');
        self::assertNull($pdo->query('SELECT role_id FROM users WHERE id = 10')->fetchColumn());
    }

    public function testSqliteInvalidForeignKeyRollsBackAndRestoresPragmas(): void
    {
        $db = $this->database();
        $pdo = $db->getConnection();
        $pdo->exec('CREATE TABLE roles (id INTEGER PRIMARY KEY)');
        $pdo->exec('CREATE TABLE users (id INTEGER PRIMARY KEY, role_id INTEGER)');
        $pdo->exec('INSERT INTO users VALUES (1, 42)');

        try {
            Schema::table($db, 'users', function (Blueprint $table): void {
                $table->foreign('role_id')->references('id')->on('roles');
            });
            self::fail('Expected invalid existing foreign keys to be rejected.');
        } catch (\RuntimeException $e) {
            self::assertStringContainsString('Foreign key violations', $e->getMessage());
        }
        self::assertSame(42, (int) $pdo->query('SELECT role_id FROM users')->fetchColumn());
        self::assertCount(0, $pdo->query('PRAGMA foreign_key_list(users)')->fetchAll());
        self::assertSame(1, (int) $pdo->query('PRAGMA foreign_keys')->fetchColumn());
        self::assertSame(0, (int) $pdo->query('PRAGMA legacy_alter_table')->fetchColumn());
    }

    public function testSystemMigrationsAddAndRemoveForeignKeysWithoutDeletingData(): void
    {
        $db = $this->database();
        $pdo = $db->getConnection();
        $instance = (new ReflectionClass(Database::class))->getProperty('instance');
        $instance->setAccessible(true);
        $previous = $instance->getValue();
        $instance->setValue(null, $db);

        try {
            $path = dirname(__DIR__, 2) . '/database/migrations/system/';
            foreach ([
                '2024_01_01_000001_create_users_table.php',
                '2024_01_01_000002_create_roles_table.php',
                '2024_01_01_000003_create_user_roles_table.php',
                '2024_01_01_000004_create_role_permissions_table.php',
                '2024_01_01_000005_create_user_permissions_table.php',
                '2024_01_01_000006_add_foreign_table.php',
            ] as $file) {
                require_once $path . $file;
            }
            foreach ([
                new \CreateUsersTable(), new \CreateRolesTable(), new \CreateUserRolesTable(),
                new \CreateRolePermissionsTable(), new \CreateUserPermissionsTable(),
            ] as $migration) {
                $migration->up();
            }
            $migration = new \AddForeignTable();
            $migration->up();
            foreach (['users' => 1, 'user_roles' => 2, 'role_permissions' => 1, 'user_permissions' => 1] as $table => $count) {
                self::assertCount($count, $pdo->query('PRAGMA foreign_key_list(' . $table . ')')->fetchAll());
            }
            $pdo->exec("INSERT INTO roles (id, name, slug) VALUES (1, 'Admin', 'admin')");
            $pdo->exec("INSERT INTO users (id, username, email, password, role_id) VALUES (1, 'a', 'a@example.com', 'hash', 1)");
            $pdo->exec('INSERT INTO user_roles (user_id, role_id) VALUES (1, 1)');
            $migration->down();

            foreach (['users', 'user_roles', 'role_permissions', 'user_permissions'] as $table) {
                self::assertCount(0, $pdo->query('PRAGMA foreign_key_list(' . $table . ')')->fetchAll());
            }
            self::assertSame('a', $pdo->query('SELECT username FROM users WHERE id = 1')->fetchColumn());
            self::assertSame(1, (int) $pdo->query('SELECT count(*) FROM user_roles')->fetchColumn());
            $migration->up();
            self::assertCount(2, $pdo->query('PRAGMA foreign_key_list(user_roles)')->fetchAll());
        } finally {
            $instance->setValue(null, $previous);
        }
    }

    public function testSqliteDropForeignKeysRejectsMissingKeyWithoutChanges(): void
    {
        $db = $this->database();
        $pdo = $db->getConnection();
        $pdo->exec('CREATE TABLE roles (id INTEGER PRIMARY KEY)');
        $pdo->exec('CREATE TABLE users (id INTEGER PRIMARY KEY, role_id INTEGER, CONSTRAINT `fk_users_role_id` FOREIGN KEY (role_id) REFERENCES roles(id))');
        try {
            Schema::dropForeignKeys($db, 'users', ['fk_users_role_id', 'missing']);
            self::fail('Expected missing foreign key to fail.');
        } catch (\RuntimeException $e) {
            self::assertStringContainsString('missing', $e->getMessage());
        }
        self::assertCount(1, $pdo->query('PRAGMA foreign_key_list(users)')->fetchAll());
        self::assertSame(1, (int) $pdo->query('PRAGMA foreign_keys')->fetchColumn());
    }

    public function testSqliteAddsColumnsBeforeExistingTableConstraints(): void
    {
        $db = $this->database();
        $pdo = $db->getConnection();
        $pdo->exec('CREATE TABLE roles (id INTEGER PRIMARY KEY)');
        $pdo->exec("CREATE TABLE users (
            id INTEGER PRIMARY KEY, role_id INTEGER, name TEXT DEFAULT 'it''s,a,b',
            /* comma, parenthesis ) */ CONSTRAINT unique_name UNIQUE(name),
            -- comment with comma, and parenthesis )
            CHECK (name <> 'x,y'), FOREIGN KEY (role_id) REFERENCES roles(id)
        )");
        $pdo->exec("INSERT INTO roles VALUES (1); INSERT INTO users (id, role_id, name) VALUES (10, 1, 'Ann')");

        Schema::table($db, 'users', function (Blueprint $table): void {
            $table->integer('category_id')->nullable();
            $table->string('phone')->nullable();
            $table->foreign('category_id')->references('id')->on('roles');
            $table->check("phone IS NULL OR phone <> 'a,b'");
        });

        $columns = $pdo->query('PRAGMA table_info(users)')->fetchAll();
        self::assertSame(['id', 'role_id', 'name', 'category_id', 'phone'], array_column($columns, 'name'));
        self::assertSame('Ann', $pdo->query('SELECT name FROM users WHERE id = 10')->fetchColumn());
        self::assertCount(2, $pdo->query('PRAGMA foreign_key_list(users)')->fetchAll());
        $pdo->exec('INSERT INTO users (id) VALUES (11)');
        self::assertSame("it's,a,b", $pdo->query('SELECT name FROM users WHERE id = 11')->fetchColumn());
        $pdo->exec("UPDATE users SET category_id = 1, phone = '123' WHERE id = 10");
        try {
            $pdo->exec("UPDATE users SET phone = 'a,b' WHERE id = 10");
            self::fail('Expected the new check constraint to reject the value.');
        } catch (\PDOException $e) {
            self::assertStringContainsString('CHECK constraint failed', $e->getMessage());
        }
    }

    public function testSqliteReusesMatchingExistingIndex(): void
    {
        $db = $this->database();
        $pdo = $db->getConnection();
        $pdo->exec('CREATE TABLE users (id INTEGER PRIMARY KEY, name TEXT COLLATE NOCASE)');
        $pdo->exec('CREATE TRIGGER users_name_idx AFTER INSERT ON users BEGIN SELECT 1; END');
        $pdo->exec('CREATE INDEX users_name_idx ON users (name)');
        $alter = function (Blueprint $table): void {
            $table->index('name');
        };
        Schema::table($db, 'users', $alter);
        Schema::table($db, 'users', $alter);
        self::assertCount(1, $pdo->query('PRAGMA index_list(users)')->fetchAll());
    }

    public function testSqliteAlterSqlCanBeExecutedAgainForAnExistingIndex(): void
    {
        $pdo = $this->database()->getConnection();
        $pdo->exec('CREATE TABLE users (name TEXT)');
        $blueprint = new Blueprint('users');
        $blueprint->index('name');
        $blueprint->unique('name');

        foreach ($blueprint->toAlterAddSql() as $statement) {
            $pdo->exec($statement);
            $pdo->exec($statement);
        }
        self::assertCount(2, $pdo->query('PRAGMA index_list(users)')->fetchAll());
    }

    public function testSqliteReusesMatchingExistingUniqueIndex(): void
    {
        $db = $this->database();
        $pdo = $db->getConnection();
        $pdo->exec('CREATE TABLE users (id INTEGER PRIMARY KEY, name TEXT)');
        $pdo->exec('CREATE UNIQUE INDEX users_name_unique ON users (name)');
        $alter = function (Blueprint $table): void {
            $table->unique('name');
        };
        Schema::table($db, 'users', $alter);
        Schema::table($db, 'users', $alter);
        self::assertCount(1, $pdo->query('PRAGMA index_list(users)')->fetchAll());
    }

    public function testSqliteReusesLegacyUniqueIndexName(): void
    {
        $db = $this->database();
        $pdo = $db->getConnection();
        $pdo->exec('CREATE TABLE users (id INTEGER PRIMARY KEY, name TEXT)');
        $pdo->exec('CREATE UNIQUE INDEX users_name_idx ON users (name)');
        Schema::table($db, 'users', function (Blueprint $table): void {
            $table->unique('name');
        });
        self::assertCount(1, $pdo->query('PRAGMA index_list(users)')->fetchAll());
    }

    public function testSqliteRejectsNonUniqueIndexWithUniqueIndexName(): void
    {
        $db = $this->database();
        $pdo = $db->getConnection();
        $pdo->exec('CREATE TABLE users (id INTEGER PRIMARY KEY, name TEXT)');
        $pdo->exec('CREATE INDEX users_name_unique ON users (name)');
        try {
            Schema::table($db, 'users', function (Blueprint $table): void {
                $table->unique('name');
            });
            self::fail('Expected a conflicting index to be rejected.');
        } catch (\RuntimeException $e) {
            self::assertStringContainsString('conflicts', $e->getMessage());
        }
        self::assertCount(1, $pdo->query('PRAGMA index_list(users)')->fetchAll());
    }

    public function testSqliteRejectsConflictingLegacyUniqueIndex(): void
    {
        $db = $this->database();
        $pdo = $db->getConnection();
        $pdo->exec('CREATE TABLE users (id INTEGER PRIMARY KEY, name TEXT, other TEXT)');
        $pdo->exec('CREATE UNIQUE INDEX users_name_idx ON users (other)');
        try {
            Schema::table($db, 'users', function (Blueprint $table): void {
                $table->unique('name');
            });
            self::fail('Expected a conflicting legacy index to be rejected.');
        } catch (\RuntimeException $e) {
            self::assertStringContainsString('conflicts', $e->getMessage());
        }
        self::assertCount(1, $pdo->query('PRAGMA index_list(users)')->fetchAll());
    }

    public function testSqliteUniqueIndexFailureRollsBackAlteration(): void
    {
        $db = $this->database();
        $pdo = $db->getConnection();
        $pdo->exec("CREATE TABLE users (id INTEGER PRIMARY KEY, name TEXT); INSERT INTO users VALUES (1, 'same'), (2, 'same')");
        try {
            Schema::table($db, 'users', function (Blueprint $table): void {
                $table->string('added')->nullable();
                $table->unique('name');
            });
            self::fail('Expected duplicate data to reject the unique index.');
        } catch (\PDOException $e) {
            self::assertStringContainsString('UNIQUE constraint failed', $e->getMessage());
        }
        self::assertSame(['id', 'name'], array_column($pdo->query('PRAGMA table_info(users)')->fetchAll(), 'name'));
        self::assertSame(2, (int) $pdo->query('SELECT count(*) FROM users')->fetchColumn());
        self::assertSame(1, (int) $pdo->query('PRAGMA foreign_keys')->fetchColumn());
    }

    /**
     * @dataProvider conflictingSqliteIndexes
     */
    public function testSqliteRejectsConflictingIndexAndRollsBack(string $indexSql): void
    {
        $db = $this->database();
        $pdo = $db->getConnection();
        $pdo->exec('CREATE TABLE users (id INTEGER PRIMARY KEY, name TEXT, other TEXT)');
        $pdo->exec('CREATE TABLE other_table (name TEXT)');
        $pdo->exec($indexSql);

        try {
            Schema::table($db, 'users', function (Blueprint $table): void {
                $table->string('added')->nullable();
                $table->index('name');
            });
            self::fail('Expected a conflicting index to be rejected.');
        } catch (\RuntimeException $e) {
            self::assertStringContainsString('conflicts', $e->getMessage());
        }
        self::assertSame(['id', 'name', 'other'], array_column($pdo->query('PRAGMA table_info(users)')->fetchAll(), 'name'));
        self::assertSame(1, (int) $pdo->query('PRAGMA foreign_keys')->fetchColumn());
    }

    public static function conflictingSqliteIndexes(): array
    {
        return [
            'different column' => ['CREATE INDEX users_name_idx ON users (other)'],
            'unique' => ['CREATE UNIQUE INDEX users_name_idx ON users (name)'],
            'partial' => ['CREATE INDEX users_name_idx ON users (name) WHERE name IS NOT NULL'],
            'descending' => ['CREATE INDEX users_name_idx ON users (name DESC)'],
            'collation' => ['CREATE INDEX users_name_idx ON users (name COLLATE NOCASE)'],
            'expression' => ['CREATE INDEX users_name_idx ON users (lower(name))'],
            'other table' => ['CREATE INDEX users_name_idx ON other_table (name)'],
        ];
    }

    public function testSqlitePreservesRowidAndEmptyAutoincrementSequence(): void
    {
        $db = $this->database();
        $pdo = $db->getConnection();
        $pdo->exec('CREATE TABLE items (id INTEGER PRIMARY KEY AUTOINCREMENT, value TEXT)');
        $pdo->exec("INSERT INTO items (id, value) VALUES (50, 'old'); DELETE FROM items");
        Schema::table($db, 'items', function (Blueprint $table): void {
            $table->string('rowid')->nullable();
        });
        $pdo->exec("INSERT INTO items (value) VALUES ('new')");
        self::assertSame('51', $pdo->lastInsertId());

        $pdo->exec('CREATE TABLE plain (value TEXT)');
        $pdo->exec("INSERT INTO plain (rowid, value) VALUES (42, 'data')");
        Schema::table($db, 'plain', function (Blueprint $table): void {
            $table->string('rowid')->nullable();
        });
        self::assertSame(42, (int) $pdo->query('SELECT _rowid_ FROM plain')->fetchColumn());
    }

    public function testSqliteAlterRejectsExistingTransaction(): void
    {
        $db = $this->database();
        $db->beginTransaction();
        try {
            Schema::table($db, 'users', function (Blueprint $table): void {
                $table->string('email');
            });
            self::fail('Expected an existing transaction to be rejected.');
        } catch (\RuntimeException $e) {
            self::assertStringContainsString('existing transaction', $e->getMessage());
            self::assertTrue($db->inTransaction());
        } finally {
            $db->rollBack();
        }
    }

    public function testMysqlAlterIncludesColumnIndexesAndConstraintsInOneStatement(): void
    {
        putenv('DB_CONNECTION=mysql');
        $_ENV['DB_CONNECTION'] = 'mysql';
        $_SERVER['DB_CONNECTION'] = 'mysql';
        Config::set('database.connection', 'mysql');
        $table = new Blueprint('users');
        $table->integer('role_id')->nullable()->index();
        $table->string('email')->nullable()->unique();
        $table->foreign('role_id')->references('id')->on('roles');
        $table->check('role_id > 0', 'positive_role');
        $sql = $table->toAlterAddSql();

        self::assertCount(1, $sql);
        self::assertStringContainsString('ADD INDEX (`role_id`)', $sql[0]);
        self::assertStringContainsString('ADD UNIQUE (`email`)', $sql[0]);
        self::assertStringContainsString('ADD CONSTRAINT `fk_users_role_id` FOREIGN KEY', $sql[0]);
        self::assertStringContainsString('ADD CONSTRAINT `positive_role` CHECK (role_id > 0)', $sql[0]);
    }
}
