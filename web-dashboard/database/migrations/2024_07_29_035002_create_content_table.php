<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Note: `categories` and `folder` must exist first (parent tables),
     * hence their migrations run before this one.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('content', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('categories_id');
            $table->string('title');
            $table->string('media')->nullable();
            $table->text('content');
            $table->string('content_type');
            $table->string('type')->nullable(); // kolom tambahan type
            $table->string('sentiment')->nullable();
            $table->text('tags')->nullable();
            // Status moderasi oleh admin: 'none' (default) | 'hidden'.
            $table->string('moderation_status')->default('none');
            $table->unsignedBigInteger('folder_id');
            $table->timestamps();

            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
            $table->foreign('categories_id')->references('id')->on('categories');
            $table->foreign('folder_id')->references('id')->on('folder');

            // Indexes untuk query hot path:
            // - (content_type, created_at) -> listing feeds/forum (filter + sort terbaru)
            // - (sentiment)                -> antrian moderasi (negativeSentiment)
            $table->index(['content_type', 'created_at']);
            $table->index('sentiment');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('content');
    }
};
