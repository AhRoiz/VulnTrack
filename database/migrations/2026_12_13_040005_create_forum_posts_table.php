<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('forum_posts', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('parent_id')->nullable()->index('idx_forum_parent');
            $table->unsignedInteger('user_id');
            $table->enum('category', ['general-updates', 'patching-coordination', 'sla-warnings'])->nullable();
            $table->string('subject', 150)->nullable();
            $table->text('message');
            $table->dateTime('created_at')->useCurrent();
            $table->dateTime('updated_at')->useCurrent();

            $table->index(['category', 'updated_at'], 'idx_forum_category_activity');

            $table->foreign('parent_id', 'fk_forum_parent')
                ->references('id')->on('forum_posts')
                ->cascadeOnUpdate()->cascadeOnDelete();

            $table->foreign('user_id', 'fk_forum_user')
                ->references('id')->on('users')
                ->cascadeOnUpdate()->restrictOnDelete();
        });

        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement('ALTER TABLE forum_posts ADD CONSTRAINT chk_forum_shape CHECK ((category IS NULL) = (subject IS NULL))');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('forum_posts');
    }
};
