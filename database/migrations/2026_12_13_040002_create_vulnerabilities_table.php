<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vulnerabilities', function (Blueprint $table) {
            $table->increments('id');
            $table->string('title', 150);
            $table->text('description');
            $table->unsignedInteger('asset_id')->index('idx_vuln_asset');
            $table->unsignedInteger('reporter_id');
            $table->unsignedInteger('assignee_id')->nullable()->index('idx_vuln_assignee');
            $table->string('cvss_vector', 64);
            $table->decimal('cvss_score', 3, 1);
            $table->enum('severity', ['Critical', 'High', 'Medium', 'Low', 'None'])->index('idx_vuln_severity');
            $table->enum('status', ['Open', 'Triaged', 'In Remediation', 'Re-test', 'Closed'])->default('Open')->index('idx_vuln_status');
            $table->string('poc_file', 255)->nullable();
            $table->string('poc_original', 255)->nullable();
            $table->dateTime('sla_deadline')->index('idx_vuln_sla');
            $table->dateTime('created_at')->useCurrent();
            $table->dateTime('updated_at')->useCurrent();
            $table->dateTime('closed_at')->nullable();

            $table->foreign('asset_id', 'fk_vuln_asset')
                ->references('id')->on('assets')
                ->cascadeOnUpdate()->restrictOnDelete();

            $table->foreign('reporter_id', 'fk_vuln_reporter')
                ->references('id')->on('users')
                ->cascadeOnUpdate()->restrictOnDelete();

            $table->foreign('assignee_id', 'fk_vuln_assignee')
                ->references('id')->on('users')
                ->cascadeOnUpdate()->nullOnDelete();
        });

        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement('ALTER TABLE vulnerabilities ADD CONSTRAINT chk_vuln_score CHECK (cvss_score BETWEEN 0.0 AND 10.0)');
            DB::statement("ALTER TABLE vulnerabilities ADD CONSTRAINT chk_vuln_closed CHECK ((status = 'Closed') = (closed_at IS NOT NULL))");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('vulnerabilities');
    }
};
