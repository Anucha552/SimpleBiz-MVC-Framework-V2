<?php

use App\Core\Migration;
use App\Core\Blueprint;
use App\Core\Schema;

class AddForeignTable extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $this->table('users', function (Blueprint $table) {
            $table->foreign('role_id')->references('id')->on('roles')->onDelete('SET NULL');
        });

        $this->table('user_roles', function (Blueprint $table) {
            $table->foreign('user_id')->references('id')->on('users')->onDelete('CASCADE');
            $table->foreign('role_id')->references('id')->on('roles')->onDelete('CASCADE');
        });

        $this->table('role_permissions', function (Blueprint $table) {
            $table->foreign('role_id')->references('id')->on('roles')->onDelete('CASCADE');
        });

        $this->table('user_permissions', function (Blueprint $table) {
            $table->foreign('user_id')->references('id')->on('users')->onDelete('CASCADE');
        });
    }

    /**
     * ลบเฉพาะ foreign key ที่ migration นี้เพิ่ม
     */
    public function down(): void
    {
        Schema::dropForeignKeys($this->db, 'user_permissions', ['fk_user_permissions_user_id']);
        Schema::dropForeignKeys($this->db, 'role_permissions', ['fk_role_permissions_role_id']);
        Schema::dropForeignKeys($this->db, 'user_roles', ['fk_user_roles_user_id', 'fk_user_roles_role_id']);
        Schema::dropForeignKeys($this->db, 'users', ['fk_users_role_id']);
    }
}
