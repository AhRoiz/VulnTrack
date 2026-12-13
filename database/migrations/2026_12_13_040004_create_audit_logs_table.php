<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedInteger('vulnerability_id')->index('idx_audit_vuln');
            $table->unsignedInteger('user_id');
            $table->string('action', 255);
            $table->enum('old_status', ['Open', 'Triaged', 'In Remediation', 'Re-test', 'Closed'])->nullable();
            $table->enum('new_status', ['Open', 'Triaged', 'In Remediation', 'Re-test', 'Closed']);
            $table->dateTime('timestamp')->useCurrent()->index('idx_audit_time');

            $table->foreign('vulnerability_id', 'fk_audit_vuln')
                ->references('id')->on('vulnerabilities')
                ->restrictOnUpdate()->restrictOnDelete();

            $table->foreign('user_id', 'fk_audit_user')
                ->references('id')->on('users')
                ->restrictOnUpdate()->restrictOnDelete();
        });

        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::unprepared("
                CREATE TRIGGER trg_audit_logs_no_update BEFORE UPDATE ON audit_logs FOR EACH ROW
                SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'audit_logs bersifat immutable: UPDATE tidak diizinkan.'
            ");

            DB::unprepared("
                CREATE TRIGGER trg_audit_logs_no_delete BEFORE DELETE ON audit_logs FOR EACH ROW
                SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'audit_logs bersifat immutable: DELETE tidak diizinkan.'
            ");
        }
    }

    public function down(): void
    {
        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::unprepared('DROP TRIGGER IF EXISTS trg_audit_logs_no_update');
            DB::unprepared('DROP TRIGGER IF EXISTS trg_audit_logs_no_delete');
        }

        Schema::dropIfExists('audit_logs');
    }
};
