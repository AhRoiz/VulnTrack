<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('remediation_notes', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('vulnerability_id')->index('idx_notes_vuln');
            $table->unsignedInteger('user_id');
            $table->text('patch_summary');
            $table->string('commit_url', 500);
            $table->dateTime('created_at')->useCurrent();

            $table->foreign('vulnerability_id', 'fk_notes_vuln')
                ->references('id')->on('vulnerabilities')
                ->cascadeOnUpdate()->cascadeOnDelete();

            $table->foreign('user_id', 'fk_notes_user')
                ->references('id')->on('users')
                ->cascadeOnUpdate()->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('remediation_notes');
    }
};
