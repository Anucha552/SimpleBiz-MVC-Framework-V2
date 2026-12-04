<?php
/** คลาสฐานของโมเดลสำหรับใช้งาน query chain, mass assignment, timestamps และ soft delete */

declare(strict_types=1);

namespace App\Core;

use App\Core\Database;
use App\Core\ModelQueryBuilder;

/**
 * Class Model
 *
 * IDE helper annotations for fluent chaining on model subclasses.
 *
 * @method static \App\Core\ModelQueryBuilder query()
 * @method static \App\Core\ModelQueryBuilder select(array|string $columns = '*')
 * @method static \App\Core\ModelQueryBuilder where(callable|string $column, ?string $operator = null, mixed $value = null)
 * @method static \App\Core\ModelQueryBuilder orWhere(string $column, string $operator, mixed $value)
 * @method static \App\Core\ModelQueryBuilder whereIn(string $column, array $values)
 * @method static \App\Core\ModelQueryBuilder whereNull(string $column)
 * @method static \App\Core\ModelQueryBuilder whereNotNull(string $column)
 * @method static \App\Core\ModelQueryBuilder whereRaw(string $sql, array $bindings = [])
 * @method static \App\Core\ModelQueryBuilder distinct(bool $distinct = true)
 * @method static \App\Core\ModelQueryBuilder join(string $table, string $first, string $operator, string $second)
 * @method static \App\Core\ModelQueryBuilder leftJoin(string $table, string $first, string $operator, string $second)
 * @method static \App\Core\ModelQueryBuilder rightJoin(string $table, string $first, string $operator, string $second)
 * @method static \App\Core\ModelQueryBuilder groupBy(array|string $columns)
 * @method static \App\Core\ModelQueryBuilder having(string $column, string $operator, mixed $value)
 * @method static \App\Core\ModelQueryBuilder orderBy(string $column, string $direction = 'ASC')
 * @method static \App\Core\ModelQueryBuilder limit(int $limit)
 * @method static \App\Core\ModelQueryBuilder offset(int $offset)
 * @method static \App\Core\ModelQueryBuilder withTrashed()
 * @method static \App\Core\ModelQueryBuilder onlyTrashed()
 * @method static int create(array $data)
 * @method static int count(string|\App\Core\RawExpression $column = '*')
 * @method static int|float|null sum(string|\App\Core\RawExpression $column)
 * @method static int|float|null avg(string|\App\Core\RawExpression $column)
 * @method static int|float|string|null min(string|\App\Core\RawExpression $column)
 * @method static int|float|string|null max(string|\App\Core\RawExpression $column)
 * @method static array paginate(int $perPage = 15, int $page = 1)
 * @method static ?array find(mixed $id)
 */
abstract class Model
{
    /** Backing table name. Must be set by subclasses. */
    protected static string $table;

    /** Shared database connection for all models. */
    protected static Database $db;

    /** Primary key column name. */
    protected static string $primaryKey = 'id';

    /** Whitelist for mass-assignment fields. */
    protected static array $fillable = [];

    /** Blacklist for mass-assignment fields when fillable is empty. */
    protected static array $guarded = ['id'];

    /** Automatically manage created_at and updated_at fields. */
    protected static bool $timestamps = true;

    /** Enable soft-delete behavior via deleted_at. */
    protected static bool $softDeletes = false;

    /**
     * กำหนดการเชื่อมต่อฐานข้อมูลกลางให้กับโมเดลทั้งหมด
     * จุดประสงค์: เพื่อให้เมธอด static ของโมเดลสามารถเรียก query ได้โดยไม่ต้องส่ง connection ซ้ำทุกครั้ง
     * ตัวอย่างการใช้งาน:
     * ```php
     * Model::setConnection(Database::getInstance());
     * ```
     *
     * @param Database $db instance ของฐานข้อมูลที่ต้องการใช้ร่วมกันทั้งระบบโมเดล
     * @return void ไม่มีค่าที่ส่งกลับ
     */
    public static function setConnection(Database $db): void
    {
        static::$db = $db;
    }

    /**
     * สร้าง query builder แบบ chain โดยผูกกับตารางของโมเดลปัจจุบัน
     * จุดประสงค์: เพื่อเป็นจุดเริ่มต้นมาตรฐานสำหรับการเขียน query ของโมเดล เช่น where, join, aggregate และ paginate
     * ตัวอย่างการใช้งาน:
     * ```php
     * $rows = User::query()->where('status', '=', 'active')->get();
     * ```
     *
     * @return ModelQueryBuilder คืนค่า builder ที่พร้อม chain ต่อทันที
     */
    public static function query(): ModelQueryBuilder
    {
        if (!isset(static::$db)) {
            throw new \RuntimeException('Database connection not configured. Call Model::setConnection($db) first.');
        }

        if (!isset(static::$table) || static::$table === '') {
            throw new \RuntimeException('Model::$table not set on ' . static::class);
        }

        return new ModelQueryBuilder(static::$db, static::$table, static::class, true);
    }

    /**
     * shortcut ของ query()->select()
     * จุดประสงค์: เพื่อเลือกคอลัมน์ที่ต้องการอ่านข้อมูลแบบรวดเร็วจาก static model call
     *
     * @param array|string $columns รายชื่อคอลัมน์ที่ต้องการ select
     * @return ModelQueryBuilder
     */
    public static function select(array|string $columns = '*'): ModelQueryBuilder
    {
        return static::query()->select($columns);
    }

    /**
     * shortcut ของ query()->where()
     * จุดประสงค์: เพื่อเพิ่มเงื่อนไขกรองข้อมูลในรูปแบบ chain
     * หมายเหตุ: การส่ง callback สำหรับ nested where บน Model ยังมีข้อจำกัดจาก ModelQueryBuilder constructor
     * และอาจเกิด TypeError ได้ในเวอร์ชันปัจจุบัน
     *
     * @param callable|string $column ชื่อคอลัมน์ หรือ callback (กรณี callback ยังไม่แนะนำให้ใช้กับ Model)
     * @param string|null $operator ตัวดำเนินการเปรียบเทียบ เช่น =, >, <, LIKE
     * @param mixed $value ค่าที่ใช้เปรียบเทียบ
     * @return ModelQueryBuilder
     */
    public static function where(callable|string $column, ?string $operator = null, mixed $value = null): ModelQueryBuilder
    {
        return static::query()->where($column, $operator, $value);
    }

    /**
     * shortcut ของ query()->orWhere()
     * จุดประสงค์: เพื่อเพิ่มเงื่อนไข OR ต่อจาก where ก่อนหน้า
     *
     * @param string $column ชื่อคอลัมน์
     * @param string $operator ตัวดำเนินการเปรียบเทียบ
     * @param mixed $value ค่าที่ใช้เปรียบเทียบ
     * @return ModelQueryBuilder
     */
    public static function orWhere(string $column, string $operator, mixed $value): ModelQueryBuilder
    {
        return static::query()->orWhere($column, $operator, $value);
    }

    /**
     * shortcut ของ query()->whereIn()
     * จุดประสงค์: เพื่อกรองข้อมูลจากหลายค่าในคอลัมน์เดียว
     *
     * @param string $column ชื่อคอลัมน์
     * @param array $values รายการค่าที่ต้องการค้นหา
     * @return ModelQueryBuilder
     */
    public static function whereIn(string $column, array $values): ModelQueryBuilder
    {
        return static::query()->whereIn($column, $values);
    }

    /**
     * shortcut ของ query()->whereNull()
     * จุดประสงค์: เพื่อกรองเฉพาะแถวที่คอลัมน์เป็น NULL
     *
     * @param string $column ชื่อคอลัมน์
     * @return ModelQueryBuilder
     */
    public static function whereNull(string $column): ModelQueryBuilder
    {
        return static::query()->whereNull($column);
    }

    /**
     * shortcut ของ query()->whereNotNull()
     * จุดประสงค์: เพื่อกรองเฉพาะแถวที่คอลัมน์ไม่เป็น NULL
     *
     * @param string $column ชื่อคอลัมน์
     * @return ModelQueryBuilder
     */
    public static function whereNotNull(string $column): ModelQueryBuilder
    {
        return static::query()->whereNotNull($column);
    }

    /**
     * shortcut ของ query()->whereRaw()
     * จุดประสงค์: เพื่อใช้เงื่อนไข SQL ที่ซับซ้อนกว่ารูปแบบ where มาตรฐาน โดยยังส่ง bindings แยกเพื่อความปลอดภัย
     * หมายเหตุ: whereRaw เป็น SQL ดิบ จึงต้องเขียน syntax ให้เข้ากับฐานข้อมูลที่ใช้งาน (MySQL/SQLite)
     *
     * @param string $sql SQL เงื่อนไขดิบ
     * @param array $bindings ค่าที่ใช้ bind ใน SQL
     * @return ModelQueryBuilder
     */
    public static function whereRaw(string $sql, array $bindings = []): ModelQueryBuilder
    {
        return static::query()->whereRaw($sql, $bindings);
    }

    /**
     * shortcut ของ query()->distinct()
     * จุดประสงค์: เพื่อเลือกข้อมูลแบบไม่ซ้ำ
     *
     * @param bool $distinct true เพื่อเปิด DISTINCT, false เพื่อปิด
     * @return ModelQueryBuilder
     */
    public static function distinct(bool $distinct = true): ModelQueryBuilder
    {
        return static::query()->distinct($distinct);
    }

    /**
     * shortcut ของ query()->join()
     * จุดประสงค์: เพื่อ join ตารางแบบ INNER JOIN
     *
     * @param string $table ตารางที่ต้องการ join
     * @param string $first คอลัมน์ซ้าย
     * @param string $operator ตัวดำเนินการเปรียบเทียบ
     * @param string $second คอลัมน์ขวา
     * @return ModelQueryBuilder
     */
    public static function join(string $table, string $first, string $operator, string $second): ModelQueryBuilder
    {
        return static::query()->join($table, $first, $operator, $second);
    }

    /**
     * shortcut ของ query()->leftJoin()
     * จุดประสงค์: เพื่อ join ตารางแบบ LEFT JOIN
     *
     * @param string $table ตารางที่ต้องการ join
     * @param string $first คอลัมน์ซ้าย
     * @param string $operator ตัวดำเนินการเปรียบเทียบ
     * @param string $second คอลัมน์ขวา
     * @return ModelQueryBuilder
     */
    public static function leftJoin(string $table, string $first, string $operator, string $second): ModelQueryBuilder
    {
        return static::query()->leftJoin($table, $first, $operator, $second);
    }

    /**
     * shortcut ของ query()->rightJoin()
     * จุดประสงค์: เพื่อ join ตารางแบบ RIGHT JOIN
     *
     * @param string $table ตารางที่ต้องการ join
     * @param string $first คอลัมน์ซ้าย
     * @param string $operator ตัวดำเนินการเปรียบเทียบ
     * @param string $second คอลัมน์ขวา
     * @return ModelQueryBuilder
     */
    public static function rightJoin(string $table, string $first, string $operator, string $second): ModelQueryBuilder
    {
        return static::query()->rightJoin($table, $first, $operator, $second);
    }

    /**
     * shortcut ของ query()->groupBy()
     * จุดประสงค์: เพื่อจัดกลุ่มข้อมูลก่อนใช้ aggregate หรือสรุปผล
     *
     * @param array|string $columns คอลัมน์ที่ใช้จัดกลุ่ม
     * @return ModelQueryBuilder
     */
    public static function groupBy(array|string $columns): ModelQueryBuilder
    {
        return static::query()->groupBy($columns);
    }

    /**
     * shortcut ของ query()->having()
     * จุดประสงค์: เพื่อกรองผลลัพธ์หลัง group by
     *
     * @param string $column คอลัมน์หรือ alias ที่ใช้ในเงื่อนไข HAVING
     * @param string $operator ตัวดำเนินการเปรียบเทียบ
     * @param mixed $value ค่าที่ใช้เปรียบเทียบ
     * @return ModelQueryBuilder
     */
    public static function having(string $column, string $operator, mixed $value): ModelQueryBuilder
    {
        return static::query()->having($column, $operator, $value);
    }

    /**
     * shortcut ของ query()->orderBy()
     * จุดประสงค์: เพื่อเรียงลำดับผลลัพธ์
     *
     * @param string $column คอลัมน์ที่ใช้เรียงลำดับ
     * @param string $direction ทิศทางการเรียง ASC หรือ DESC
     * @return ModelQueryBuilder
     */
    public static function orderBy(string $column, string $direction = 'ASC'): ModelQueryBuilder
    {
        return static::query()->orderBy($column, $direction);
    }

    /**
     * shortcut ของ query()->limit()
     * จุดประสงค์: เพื่อจำกัดจำนวนแถวผลลัพธ์
     *
     * @param int $limit จำนวนแถวสูงสุดที่ต้องการ
     * @return ModelQueryBuilder
     */
    public static function limit(int $limit): ModelQueryBuilder
    {
        return static::query()->limit($limit);
    }

    /**
     * shortcut ของ query()->offset()
     * จุดประสงค์: เพื่อข้ามแถวช่วงต้นของผลลัพธ์
     *
     * @param int $offset จำนวนแถวที่ต้องข้าม
     * @return ModelQueryBuilder
     */
    public static function offset(int $offset): ModelQueryBuilder
    {
        return static::query()->offset($offset);
    }

    /**
     * shortcut ของ query()->count()
     * จุดประสงค์: เพื่อคำนวณจำนวนแถวตามเงื่อนไขปัจจุบัน
     *
     * @param string|RawExpression $column คอลัมน์ที่ใช้นับ ค่าเริ่มต้นเป็น *
     * @return int
     */
    public static function count(string|RawExpression $column = '*'): int
    {
        return static::query()->count($column);
    }

    /**
     * shortcut ของ query()->sum()
     * จุดประสงค์: เพื่อหาผลรวมของคอลัมน์ตามเงื่อนไขปัจจุบัน
     *
     * @param string|RawExpression $column คอลัมน์ที่ต้องการรวมค่า
     * @return int|float|null
     */
    public static function sum(string|RawExpression $column): int|float|null
    {
        return static::query()->sum($column);
    }

    /**
     * shortcut ของ query()->avg()
     * จุดประสงค์: เพื่อหาค่าเฉลี่ยของคอลัมน์ตามเงื่อนไขปัจจุบัน
     *
     * @param string|RawExpression $column คอลัมน์ที่ต้องการหาเฉลี่ย
     * @return int|float|null
     */
    public static function avg(string|RawExpression $column): int|float|null
    {
        return static::query()->avg($column);
    }

    /**
     * shortcut ของ query()->min()
     * จุดประสงค์: เพื่อหาค่าต่ำสุดของคอลัมน์ตามเงื่อนไขปัจจุบัน
     *
     * @param string|RawExpression $column คอลัมน์ที่ต้องการหาค่าต่ำสุด
     * @return int|float|string|null
     */
    public static function min(string|RawExpression $column): int|float|string|null
    {
        return static::query()->min($column);
    }

    /**
     * shortcut ของ query()->max()
     * จุดประสงค์: เพื่อหาค่าสูงสุดของคอลัมน์ตามเงื่อนไขปัจจุบัน
     *
     * @param string|RawExpression $column คอลัมน์ที่ต้องการหาค่าสูงสุด
     * @return int|float|string|null
     */
    public static function max(string|RawExpression $column): int|float|string|null
    {
        return static::query()->max($column);
    }

    /**
     * shortcut ของ query()->paginate()
     * จุดประสงค์: เพื่อแบ่งผลลัพธ์เป็นหน้า พร้อมข้อมูล meta สำหรับ UI
     *
     * @param int $perPage จำนวนรายการต่อหน้า
     * @param int $page หน้าปัจจุบัน
     * @return array โครงสร้างข้อมูลที่มี data และ meta
     */
    public static function paginate(int $perPage = 15, int $page = 1): array
    {
        return static::query()->paginate($perPage, $page);
    }

    /**
     * สร้างข้อมูลใหม่ผ่านกฎของโมเดล (fillable/guarded/timestamps)
     * จุดประสงค์: เพื่อให้การ insert สอดคล้องกับนโยบาย mass assignment ของแต่ละโมเดล
     *
     * @param array $data ข้อมูลที่ต้องการบันทึก
     * @return int คืนค่า id ของแถวที่สร้าง
     * @throws \Throwable เมื่อฐานข้อมูลไม่สามารถแทรกข้อมูลได้
     */
    public static function create(array $data): int
    {
        if (!isset(static::$db)) {
            throw new \RuntimeException(
                'Database connection not configured. Call Model::setConnection($db) before creating records. For CLI/tests you can call: Model::setConnection(App\\Core\\Database::getInstance())'
            );
        }

        $data = static::prepareInsertData($data);
        return static::query()->insertGetId($data);
    }

    /**
     * ค้นหาแถวเดียวตาม primary key ของโมเดล
     * จุดประสงค์: เพื่อใช้งานค้นหา record เดี่ยวแบบมาตรฐานโดยไม่ต้องเขียน where เอง
     *
     * @param mixed $id ค่า primary key ที่ต้องการค้นหา
     * @return array|null
     */
    public static function find(mixed $id): ?array
    {
        return static::query()->where(static::$primaryKey, '=', $id)->first();
    }

    /**
     * เริ่ม query โดย "รวม" แถวที่ถูก soft delete
     * จุดประสงค์: เพื่อใช้ดูข้อมูลทั้งหมดรวมถึงแถวที่มี deleted_at แล้ว
     *
     * @return ModelQueryBuilder
     */
    public static function withTrashed(): ModelQueryBuilder
    {
        if (!isset(static::$db)) {
            throw new \RuntimeException('Database connection not configured. Call Model::setConnection($db) first.');
        }
        if (!isset(static::$table) || static::$table === '') {
            throw new \RuntimeException('Model::$table not set on ' . static::class);
        }

        return new ModelQueryBuilder(static::$db, static::$table, static::class, false);
    }

    /**
     * เริ่ม query เฉพาะแถวที่ถูก soft delete เท่านั้น
     * จุดประสงค์: เพื่อใช้กับหน้าจัดการถังขยะหรือหน้ากู้คืนข้อมูล
     *
     * @return ModelQueryBuilder
     */
    public static function onlyTrashed(): ModelQueryBuilder
    {
        $qb = static::withTrashed();
        return $qb->whereNotNull('deleted_at');
    }

    /* ---------- Mass assignment & timestamps helpers ---------- */
    /**
     * กรองข้อมูลตามกฎ fillable/guarded ของโมเดล
     * จุดประสงค์: เพื่อป้องกันการเขียนคอลัมน์ที่ไม่อนุญาตจาก input ภายนอก
     *
     * @param array $data ข้อมูล input ดิบ
     * @return array ข้อมูลที่ผ่านการกรองแล้ว
     */
    protected static function filterFillable(array $data): array
    {
        if (!empty(static::$fillable)) {
            return array_intersect_key($data, array_flip(static::$fillable));
        }

        // allow all except guarded
        if (!empty(static::$guarded)) {
            return array_diff_key($data, array_flip(static::$guarded));
        }

        return $data;
    }

    /**
     * เตรียมข้อมูลก่อน insert โดยใช้กฎ mass assignment และ timestamps
     * จุดประสงค์: เพื่อให้ create/insert ทำงานตรงมาตรฐานเดียวกันทุกโมเดล
     *
     * @param array $data ข้อมูลที่ต้องการบันทึก
     * @return array ข้อมูลพร้อม insert
     */
    public static function prepareInsertData(array $data): array
    {
        $data = static::filterFillable($data);
        if (static::$timestamps) {
            $now = date('Y-m-d H:i:s');
            if (!array_key_exists('created_at', $data)) {
                $data['created_at'] = $now;
            }
            if (!array_key_exists('updated_at', $data)) {
                $data['updated_at'] = $now;
            }
        }
        return $data;
    }

    /**
     * เตรียมข้อมูลก่อน update โดยใช้กฎ mass assignment และ timestamps
     * จุดประสงค์: เพื่ออัปเดตข้อมูลอย่างปลอดภัยและเติม updated_at อัตโนมัติเมื่อเปิด timestamps
     *
     * @param array $data ข้อมูลที่ต้องการอัปเดต
     * @return array ข้อมูลพร้อม update
     */
    public static function prepareUpdateData(array $data): array
    {
        $data = static::filterFillable($data);
        if (static::$timestamps) {
            $now = date('Y-m-d H:i:s');
            if (!array_key_exists('updated_at', $data)) {
                $data['updated_at'] = $now;
            }
        }
        return $data;
    }

    /**
     * ตรวจสอบว่าโมเดลเปิดใช้ soft delete หรือไม่
     * จุดประสงค์: เพื่อให้ ModelQueryBuilder ตัดสินใจใช้ delete แบบ soft/hard ได้ถูกต้อง
     *
     * @return bool
     */
    public static function usesSoftDeletes(): bool
    {
        $class = static::class;
        if (property_exists($class, 'softDeletes')) {
            $defaults = (new \ReflectionClass($class))->getDefaultProperties();
            return isset($defaults['softDeletes']) ? (bool)$defaults['softDeletes'] : false;
        }

        return false;
    }
}
