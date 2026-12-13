<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('forum_subscriptions', function (Blueprint $table) {
            $table->unsignedInteger('post_id');
            $table->unsignedInteger('user_id')->index('idx_forum_sub_user');
            $table->dateTime('created_at')->useCurrent();

            $table->primary(['post_id', 'user_id']);

            $table->foreign('post_id', 'fk_forum_sub_post')
                ->references('id')->on('forum_posts')
                ->cascadeOnUpdate()->cascadeOnDelete();

            $table->foreign('user_id', 'fk_forum_sub_user')
                ->references('id')->on('users')
                ->cascadeOnUpdate()->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('forum_subscriptions');
    }
};
