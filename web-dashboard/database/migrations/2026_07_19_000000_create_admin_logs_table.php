<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Audit log tindakan admin (G21).
     *
     * Setiap aksi administratif (approve/suspend user, hide/restore/delete
     * konten, CRUD feeds/forum dari panel admin) tercatat di sini -
     * bahan bukti accountability saat sidang.
     */
    public function up()
    {
        Schema::create('admin_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('admin_id')->nullable();
            $table->string('action');                          // mis. user.approve, moderation.hide
            $table->string('target_type')->nullable();           // User / Content
            $table->string('target_id')->nullable();             // id target (string - content pakai uniqid)
            $table->string('detail')->nullable();               // ringkasan human-readable
            $table->string('ip', 45)->nullable();               // IPv6 max 45
            $table->timestamps();

            $table->foreign('admin_id')->references('id')->on('users')->onDelete('set null');
            $table->index(['action', 'created_at']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('admin_logs');
    }
};
