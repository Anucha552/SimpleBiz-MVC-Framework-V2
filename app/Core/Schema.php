<?php
/**
 * คลาสจัดการโครงสร้างฐานข้อมูล
 * 
 * จุดประสงค์: ให้ฟังก์ชันสำหรับสร้าง แก้ไข หรือลบตารางและคอลัมน์ในฐานข้อมูล
 * Schema() ควรใช้กับอะไร: การเชื่อมต่อฐานข้อมูลเพื่อจัดการโครงสร้างตาราง
 * 
 * ฟีเจอร์หลัก:
 * - สร้างตารางใหม่
 * - แก้ไขตารางที่มีอยู่
 * - ลบตาราง
 * - ลบคอลัมน์จากตาราง
 * - เปลี่ยนชื่อตาราง
 * 
 * ตัวอย่างการใช้งานโดยรวม:
 * ```php
 * // สร้างตารางใหม่
 * Schema::create($db, 'users', function($table) {
 *     $table->increments('id');
 *    $table->string('name');
 * });
 */

namespace App\Core;

use Throwable;
use RuntimeException;

class Schema
{
    /**
     * สร้างตารางโดยไม่ต้องเขียน SQL ด้วยตนเอง
     * จุดประสงค์: ให้วิธีง่ายๆ ในการสร้างตารางในฐานข้อมูลโดยใช้โครงสร้างที่กำหนดผ่าน callback
     * create() ควรใช้กับอะไร: การเชื่อมต่อฐานข้อมูล, ชื่อตาราง, และ callback สำหรับกำหนดโครงสร้างตาราง
     * ตัวอย่างการใช้งาน:
     * ```php
     * Schema::create($db, 'users', function($table) {
     *     $table->increments('id');
     *     $table->string('name');
     *     $table->string('email')->nullable();
     *     $table->timestamps();
     * });
     * ```
     * 
     * @param Database $db การเชื่อมต่อฐานข้อมูล
     * @param string $table ชื่อตารางที่จะสร้าง
     * @param callable $callback ฟังก์ชันสำหรับกำหนดโครงสร้างตาราง
     * @return void ไม่มีค่าที่ส่งกลับ
     */
    public static function create(Database $db, string $table, callable $callback): void
    {
        $blueprint = new Blueprint($table);
        $callback($blueprint);

        $db->beginTransaction();
        try {
            $sql = $blueprint->toCreateSql();
            if (is_array($sql)) {
                foreach ($sql as $stmt) {
                    $db->execRaw($stmt);
                }
            } else {
                $db->execRaw($sql);
            }
            if ($db->inTransaction()) $db->commit();
        } catch (Throwable $e) {
            if ($db->inTransaction()) $db->rollBack();
            throw $e;
        }
    }

    /**
     * เพิ่มคอลัมน์ ดัชนี หรือ constraint ให้ตารางโดยไม่ต้องเขียน SQL ด้วยตนเอง
     * จุดประสงค์: แก้ไขโครงสร้างตารางตามที่กำหนดผ่าน callback
     * table() ควรใช้กับอะไร: การเชื่อมต่อฐานข้อมูล, ชื่อตาราง, และ callback สำหรับกำหนดการแก้ไขตาราง
     * สำหรับ SQLite ระบบจะสร้างตารางใหม่และไม่สามารถเรียกเมธอดนี้ภายใน transaction ที่เปิดอยู่แล้ว
     * ตัวอย่างการใช้งาน:
     * ```php
     * Schema::table($db, 'users', function($table) {
     *     $table->string('phone')->nullable();
     * });
     * ```
     * 
     * @param Database $db การเชื่อมต่อฐานข้อมูล
     * @param string $table ชื่อตารางที่จะทำการแก้ไข
     * @param callable $callback ฟังก์ชันสำหรับกำหนดการแก้ไขตาราง
     * @return void ไม่มีค่าที่ส่งกลับ
     * @throws Throwable เมื่อไม่สามารถแก้ไขตารางหรือข้อมูลเดิมขัดกับ constraint
     */
    public static function table(Database $db, string $table, callable $callback): void
    {
        $blueprint = new Blueprint($table);
        $callback($blueprint);
        if ($db->getDriverName() === 'sqlite') {
            self::alterSqliteTable($db, $table, $blueprint);
            return;
        }
        $stmts = $blueprint->toAlterAddSql();

        $db->beginTransaction();
        try {
            foreach ($stmts as $sql) {
                $db->execRaw($sql);
            }
            if ($db->inTransaction()) $db->commit();
        } catch (Throwable $e) {
            if ($db->inTransaction()) $db->rollBack();
            throw $e;
        }
    }

    /**
     * แก้ไขตาราง SQLite โดยสร้างตารางใหม่และคัดลอกข้อมูลเดิม
     * รักษา rowid, ลำดับ autoincrement, ดัชนี และ trigger ก่อนตรวจสอบ foreign key
     * การเปลี่ยนแปลงอยู่ใน transaction และคืนค่าการตั้งค่า PRAGMA หลังดำเนินการ
     *
     * @param Database $db การเชื่อมต่อฐานข้อมูล SQLite
     * @param string $table ชื่อตารางที่ต้องการแก้ไข
     * @param Blueprint $blueprint โครงสร้างที่ต้องการเพิ่ม
     * @param string[] $dropForeignKeys ชื่อ foreign key ที่ต้องการลบ
     * @return void ไม่มีค่าที่ส่งกลับ
     * @throws RuntimeException เมื่อมี transaction เปิดอยู่ โครงสร้างไม่รองรับ หรือข้อมูลขัดกับ foreign key
     * @throws Throwable เมื่อไม่สามารถแก้ไขตารางได้
     */
    private static function alterSqliteTable(Database $db, string $table, Blueprint $blueprint, array $dropForeignKeys = []): void
    {
        if ($db->inTransaction()) {
            throw new RuntimeException('SQLite table alterations cannot run inside an existing transaction.');
        }

        $definition = $blueprint->toCreateSql(true);
        $statements = is_array($definition) ? $definition : [$definition];
        $additions = $statements[0];
        $prefix = 'CREATE TABLE IF NOT EXISTS `' . str_replace('`', '\\`', $table) . '` (';
        $start = strlen($prefix) - 1;
        $end = strrpos($additions, ')');
        if (strncmp($additions, $prefix, strlen($prefix)) !== 0 || $end === false) {
            throw new RuntimeException('Cannot compile SQLite table alterations.');
        }
        $additions = substr($additions, $start + 1, $end - $start - 1);
        if ($additions === '' && count($statements) === 1 && !$dropForeignKeys) {
            return;
        }

        $pdo = $db->getConnection();
        $foreignKeys = (int) $pdo->query('PRAGMA foreign_keys')->fetchColumn();
        $legacyAlter = (int) $pdo->query('PRAGMA legacy_alter_table')->fetchColumn();
        $quote = static function (string $name): string {
            return '"' . str_replace('"', '""', $name) . '"';
        };
        $temporary = '__simplebiz_alter_' . bin2hex(random_bytes(12));
        try {
            $pdo->exec('PRAGMA foreign_keys = OFF');
            $pdo->exec('PRAGMA legacy_alter_table = ON');
            $db->beginTransaction();
            $row = $db->fetch(
                "SELECT sql FROM sqlite_schema WHERE type = 'table' AND name = ?",
                [$table]
            );
            $sql = $row['sql'] ?? null;
            $pattern = '/^CREATE\s+TABLE\s+(?:IF\s+NOT\s+EXISTS\s+)?(?:`(?:``|[^`])*`|"(?:[^"]|"")*"|\[[^\]]*\]|[^\s(]+)\s*\(/i';
            if (!is_string($sql) || !preg_match($pattern, $sql, $match)) {
                throw new RuntimeException("Cannot rebuild SQLite table: {$table}");
            }
            $start = strlen($match[0]) - 1;
            $end = strrpos($sql, ')');
            $suffix = $end === false ? '' : substr($sql, $end + 1);
            if ($end === false || !preg_match('/^\s*(?:(?:WITHOUT\s+ROWID|STRICT)\s*,?\s*)*;?\s*$/i', $suffix)) {
                throw new RuntimeException("Unsupported SQLite table definition: {$table}");
            }

            $objects = $db->fetchAll(
                "SELECT sql FROM sqlite_schema WHERE tbl_name = ? AND type IN ('index', 'trigger') AND sql IS NOT NULL ORDER BY type, name",
                [$table]
            );
            $columns = $pdo->query('PRAGMA table_xinfo(' . $quote($table) . ')')->fetchAll();
            $names = [];
            $allNames = [];
            foreach ($columns as $column) {
                $allNames[] = strtolower($column['name']);
                if ((int) $column['hidden'] === 0) {
                    $names[] = $quote($column['name']);
                }
            }
            $sequence = null;
            if ($db->fetchColumn("SELECT name FROM sqlite_schema WHERE type = 'table' AND name = 'sqlite_sequence'")) {
                $sequence = $db->fetchColumn('SELECT seq FROM sqlite_sequence WHERE name = ?', [$table]);
            }
            $body = substr($sql, $start + 1, $end - $start - 1);
            [$oldColumns, $oldConstraints] = self::splitSqliteDefinitions($body);
            foreach ($dropForeignKeys as $name) {
                $quotedName = preg_quote('`' . str_replace('`', '\\`', $name) . '`', '/');
                $matches = [];
                foreach ($oldConstraints as $index => $constraint) {
                    if (preg_match('/^\s*CONSTRAINT\s+' . $quotedName . '\s+FOREIGN\s+KEY\s*\(/i', $constraint)) {
                        $matches[] = $index;
                    }
                }
                if (count($matches) !== 1) {
                    throw new RuntimeException("SQLite foreign key not found or ambiguous: {$name}");
                }
                unset($oldConstraints[$matches[0]]);
            }
            [$newColumns, $newConstraints] = self::splitSqliteDefinitions($additions);
            $definitions = array_merge($oldColumns, $newColumns, $oldConstraints, $newConstraints);
            $newSql = 'CREATE TABLE ' . $quote($temporary) . ' (' .
                implode("\n, ", $definitions) . "\n)" . $suffix;
            $db->execRaw($newSql);
            if (!preg_match('/\bWITHOUT\s+ROWID\b/i', $suffix)) {
                foreach ($pdo->query('PRAGMA table_xinfo(' . $quote($temporary) . ')')->fetchAll() as $column) {
                    $allNames[] = strtolower($column['name']);
                }
                $rowid = null;
                foreach (['rowid', '_rowid_', 'oid'] as $candidate) {
                    if (!in_array($candidate, $allNames, true)) {
                        $rowid = $candidate;
                        break;
                    }
                }
                if ($rowid === null) {
                    throw new RuntimeException("Cannot preserve the rowid of SQLite table: {$table}");
                }
                array_unshift($names, $quote($rowid));
            }

            $columnList = implode(', ', $names);
            $db->execRaw('INSERT INTO ' . $quote($temporary) . ' (' . $columnList . ') SELECT ' .
                $columnList . ' FROM ' . $quote($table));
            $db->execRaw('DROP TABLE ' . $quote($table));
            $db->execRaw('ALTER TABLE ' . $quote($temporary) . ' RENAME TO ' . $quote($table));
            if ($sequence !== null && $sequence !== false) {
                $current = $db->fetchColumn('SELECT seq FROM sqlite_sequence WHERE name = ?', [$table]);
                if ($current === false) {
                    $db->execute('INSERT INTO sqlite_sequence (name, seq) VALUES (?, ?)', [$table, $sequence]);
                } elseif ((int) $current < (int) $sequence) {
                    $db->execute('UPDATE sqlite_sequence SET seq = ? WHERE name = ?', [$sequence, $table]);
                }
            }
            foreach ($objects as $object) {
                $db->execRaw($object['sql']);
            }
            foreach (array_slice($statements, 1) as $statement) {
                self::createSqliteIndex($db, $table, $statement);
            }
            if ($db->fetchAll('PRAGMA foreign_key_check(' . $quote($table) . ')')) {
                throw new RuntimeException("Foreign key violations found in SQLite table: {$table}");
            }
            $db->commit();
        } catch (Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            throw $e;
        } finally {
            $pdo->exec('PRAGMA legacy_alter_table = ' . $legacyAlter);
            $pdo->exec('PRAGMA foreign_keys = ' . $foreignKeys);
        }
    }

    /**
     * ลบ foreign key ตามชื่อ โดย SQLite จะสร้างตารางใหม่และรักษาข้อมูลเดิม
     *
     * @param Database $db การเชื่อมต่อฐานข้อมูล
     * @param string $table ชื่อตารางเจ้าของ foreign key
     * @param string[] $names ชื่อ foreign key ที่ต้องการลบ
     * @return void ไม่มีค่าที่ส่งกลับ
     * @throws RuntimeException เมื่อไม่ได้ระบุชื่อหรือไม่พบ foreign key ใน SQLite
     */
    public static function dropForeignKeys(Database $db, string $table, array $names): void
    {
        foreach ($names as $name) {
            if (!is_string($name) || $name === '') {
                throw new RuntimeException('Foreign key names must be non-empty strings.');
            }
        }
        if (!$names || count(array_unique($names)) !== count($names)) {
            throw new RuntimeException('Foreign key names must be non-empty and unique.');
        }
        if ($db->getDriverName() === 'sqlite') {
            self::alterSqliteTable($db, $table, new Blueprint($table), $names);
            return;
        }
        $quote = static function (string $name): string {
            return '`' . str_replace('`', '``', $name) . '`';
        };
        $clauses = array_map(static function (string $name) use ($quote): string {
            return 'DROP FOREIGN KEY ' . $quote($name);
        }, $names);
        $db->execRaw('ALTER TABLE ' . $quote($table) . ' ' . implode(', ', $clauses));
    }

    /**
     * แยกนิยามคอลัมน์และ constraint จากส่วนประกอบภายใน CREATE TABLE ของ SQLite
     * ข้ามเครื่องหมายจุลภาคในข้อความ วงเล็บ และ comment เพื่อรักษานิยามแต่ละส่วน
     *
     * @param string $sql นิยามภายในวงเล็บของ CREATE TABLE
     * @return array{0: string[], 1: string[]} รายการคอลัมน์และรายการ constraint ตามลำดับ
     * @throws RuntimeException เมื่อพบ comment ที่ไม่ปิด
     */
    private static function splitSqliteDefinitions(string $sql): array
    {
        $parts = [];
        $start = 0;
        $depth = 0;
        $length = strlen($sql);
        for ($i = 0; $i < $length; $i++) {
            $char = $sql[$i];
            if ($char === "'" || $char === '"' || $char === '`' || $char === '[') {
                $end = $char === '[' ? ']' : $char;
                for ($j = $i + 1; $j < $length; $j++) {
                    if ($sql[$j] === $end) {
                        if ($char !== '[' && $j + 1 < $length && $sql[$j + 1] === $end) {
                            $j++;
                            continue;
                        }
                        break;
                    }
                }
                $i = $j;
            } elseif ($char === '-' && ($sql[$i + 1] ?? '') === '-') {
                $newline = strpos($sql, "\n", $i + 2);
                $i = $newline === false ? $length : $newline;
            } elseif ($char === '/' && ($sql[$i + 1] ?? '') === '*') {
                $end = strpos($sql, '*/', $i + 2);
                if ($end === false) {
                    throw new RuntimeException('Invalid SQLite table definition: unclosed comment.');
                }
                $i = $end + 1;
            } elseif ($char === '(') {
                $depth++;
            } elseif ($char === ')') {
                $depth--;
            } elseif ($char === ',' && $depth === 0) {
                $parts[] = trim(substr($sql, $start, $i - $start));
                $start = $i + 1;
            }
        }
        $last = trim(substr($sql, $start));
        if ($last !== '') {
            $parts[] = $last;
        }

        $columns = [];
        $constraints = [];
        foreach ($parts as $part) {
            $definition = preg_replace('/^(?:\s+|--[^\r\n]*(?:\r?\n|$)|\/\*.*?\*\/)*/s', '', $part);
            if (preg_match('/^(?:CONSTRAINT\b|PRIMARY\s+KEY\b|UNIQUE\s*\(|CHECK\s*\(|FOREIGN\s+KEY\b)/i', $definition)) {
                $constraints[] = $part;
            } else {
                $columns[] = $part;
            }
        }
        return [$columns, $constraints];
    }

    /**
     * สร้างดัชนี SQLite หรือใช้ดัชนีเดิมเมื่อชื่อและนิยามตรงกัน
     * ตรวจสอบชนิด คอลัมน์ ลำดับ และ collation รวมถึงชื่อดัชนี unique รูปแบบเดิม
     *
     * @param Database $db การเชื่อมต่อฐานข้อมูล SQLite
     * @param string $table ชื่อตารางเจ้าของดัชนี
     * @param string $statement คำสั่งสร้างดัชนีที่ Blueprint สร้างขึ้น
     * @return void ไม่มีค่าที่ส่งกลับ
     * @throws RuntimeException เมื่อคำสั่งไม่ถูกต้องหรือชื่อดัชนีขัดกับโครงสร้างเดิม
     */
    private static function createSqliteIndex(Database $db, string $table, string $statement): void
    {
        $unique = strncmp($statement, 'CREATE UNIQUE INDEX ', 20) === 0;
        $prefix = $unique ? 'CREATE UNIQUE INDEX IF NOT EXISTS `' : 'CREATE INDEX IF NOT EXISTS `';
        $tableSql = ' ON `' . str_replace('`', '\\`', $table) . '` (';
        $on = strrpos($statement, $tableSql);
        if (strncmp($statement, $prefix, strlen($prefix)) !== 0 || $on === false ||
            substr($statement, $on - 1, 1) !== '`') {
            throw new RuntimeException('Cannot compile SQLite index definition.');
        }
        $name = str_replace('\\`', '`', substr($statement, strlen($prefix), $on - strlen($prefix) - 1));
        $quote = static function (string $name): string {
            return '"' . str_replace('"', '""', $name) . '"';
        };
        $existing = $db->fetch(
            "SELECT type, tbl_name FROM sqlite_schema WHERE name = ? COLLATE NOCASE AND type IN ('table', 'view', 'index')",
            [$name]
        );
        $pdo = $db->getConnection();
        $indexes = $pdo->query('PRAGMA index_list(' . $quote($table) . ')')->fetchAll();
        if (!$existing && $unique) {
            $legacyName = substr($name, 0, -strlen('_unique')) . '_idx';
            foreach ($indexes as $candidate) {
                if (strcasecmp($candidate['name'], $legacyName) === 0 && (int) $candidate['unique'] === 1) {
                    $name = $candidate['name'];
                    $existing = ['type' => 'index', 'tbl_name' => $table];
                    break;
                }
            }
        }
        if (!$existing) {
            $db->execRaw($statement);
            return;
        }
        if ($existing['type'] !== 'index' || strcasecmp($existing['tbl_name'], $table) !== 0) {
            throw new RuntimeException("SQLite index name conflicts with another object: {$name}");
        }

        $index = null;
        foreach ($indexes as $candidate) {
            if (strcasecmp($candidate['name'], $name) === 0) {
                $index = $candidate;
                break;
            }
        }
        if ($index === null || (int) $index['unique'] !== (int) $unique || (int) $index['partial'] !== 0) {
            throw new RuntimeException("SQLite index definition conflicts with existing index: {$name}");
        }

        $temporary = '__simplebiz_index_' . bin2hex(random_bytes(12));
        $db->execRaw('CREATE INDEX ' . $quote($temporary) . substr($statement, $on));
        $keyColumns = static function (array $columns): array {
            $keys = [];
            foreach ($columns as $column) {
                if ((int) $column['key'] === 1) {
                    $keys[] = [(int) $column['cid'], (int) $column['desc'], strtoupper($column['coll'])];
                }
            }
            return $keys;
        };
        $actual = $pdo->query('PRAGMA index_xinfo(' . $quote($name) . ')')->fetchAll();
        $expected = $pdo->query('PRAGMA index_xinfo(' . $quote($temporary) . ')')->fetchAll();
        $db->execRaw('DROP INDEX ' . $quote($temporary));
        if ($keyColumns($actual) !== $keyColumns($expected)) {
            throw new RuntimeException("SQLite index definition conflicts with existing index: {$name}");
        }
    }

    /**
     * ลบตาราง
     * จุดประสงค์: ให้ฟังก์ชันง่ายๆ ในการลบตารางจากฐานข้อมูล
     * drop() ควรใช้กับอะไร: การเชื่อมต่อฐานข้อมูลและชื่อตารางที่ต้องการลบ
     * ตัวอย่างการใช้งาน:
     * ```php
     * Schema::drop($db, 'users');
     * ```
     * 
     * @param Database $db การเชื่อมต่อฐานข้อมูล
     * @param string $table ชื่อตารางที่จะลบ
     * @return void ไม่มีค่าที่ส่งกลับ
     */
    public static function drop(Database $db, string $table): void
    {
        $db->execRaw('DROP TABLE IF EXISTS `' . str_replace('`', '``', $table) . '`');
    }

    /**
     * ลบคอลัมน์จากตาราง
     * จุดประสงค์: ให้ฟังก์ชันง่ายๆ ในการลบคอลัมน์จากตารางในฐานข้อมูล
     * dropColumn() ควรใช้กับอะไร: การเชื่อมต่อฐานข้อมูล, ชื่อตาราง, และชื่อคอลัมน์ที่จะลบ
     * เมธอดนี้ยังไม่รองรับ SQLite
     * ตัวอย่างการใช้งาน:
     * ```php
     * Schema::dropColumn($db, 'users', 'phone');
     * ```
     * 
     * @param Database $db การเชื่อมต่อฐานข้อมูล
     * @param string $table ชื่อตารางที่มีคอลัมน์ที่จะลบ
     * @param string $column ชื่อคอลัมน์ที่จะลบ
     * @return void ไม่มีค่าที่ส่งกลับ
     * @throws RuntimeException เมื่อใช้กับ SQLite
     */
    public static function dropColumn(Database $db, string $table, string $column): void
    {
        $driver = Config::get('database.connection', 'mysql');
        if ($driver === 'sqlite') {
            throw new RuntimeException('SQLite does not support DROP COLUMN directly.');
        }

        $sql = 'ALTER TABLE `' . str_replace('`', '``', $table) . '` DROP COLUMN `' . str_replace('`', '``', $column) . '`';
        $db->execRaw($sql);
    }

    /**
     * เปลี่ยนชื่อตาราง
     * จุดประสงค์: ให้ฟังก์ชันง่ายๆ ในการเปลี่ยนชื่อตารางในฐานข้อมูล
     * renameTable() ควรใช้กับอะไร: การเชื่อมต่อฐานข้อมูล, ชื่อตารางเดิม, และชื่อตารางใหม่
     * ตัวอย่างการใช้งาน:
     * ```php
     * Schema::renameTable($db, 'old_table', 'new_table');
     * ```
     * 
     * @param Database $db การเชื่อมต่อฐานข้อมูล
     * @param string $from ชื่อตารางเดิม
     * @param string $to ชื่อตารางใหม่
     * @return void ไม่มีค่าที่ส่งกลับ
     */
    public static function renameTable(Database $db, string $from, string $to): void
    {
        $driver = Config::get('database.connection', 'mysql');
        if ($driver === 'sqlite') {
            $sql = 'ALTER TABLE `' . str_replace('`', '``', $from) . '` RENAME TO `' . str_replace('`', '``', $to) . '`';
        } else {
            $sql = 'RENAME TABLE `' . str_replace('`', '``', $from) . '` TO `' . str_replace('`', '``', $to) . '`';
        }
        $db->execRaw($sql);
    }
}
