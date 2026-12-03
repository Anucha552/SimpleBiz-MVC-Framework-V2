<?php

use App\Core\Migration;
use App\Core\Blueprint;

class CreateUserRolesTable extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $this->createTable('user_roles', function (Blueprint $table) {
            $table->increments('id')->comment('รหัสรายการ');
            $table->integer('user_id')->comment('รหัสผู้ใช้');
            $table->integer('role_id')->comment('รหัสบทบาท');
            $table->timestamps();
            $table->timestamp('deleted_at')->nullable()->comment('วันที่ลบ (Soft Delete)');

            $table->index('user_id');
            $table->index('role_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $this->execute("DROP TABLE IF EXISTS user_roles");
    }
}
