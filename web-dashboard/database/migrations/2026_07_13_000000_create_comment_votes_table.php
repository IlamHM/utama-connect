<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Per-comment (per-reply) up/down votes.
 *
 * Mirrors the existing `votes` table (which votes on content) but targets a
 * single comment, so the up/down arrows on each forum reply can work.
 */
return new class extends Migration
{
    public function up()
    {
        Schema::create('comment_votes', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('comment_id');
            $table->unsignedBigInteger('user_id');
            $table->tinyInteger('vote'); // 1 = up, -1 = down
            $table->timestamps();

            // A user may only have one vote per comment.
            $table->unique(['comment_id', 'user_id']);
            $table->index('comment_id');
        });
    }

    public function down()
    {
        Schema::dropIfExists('comment_votes');
    }
};
