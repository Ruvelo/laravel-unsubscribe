<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Ruvelo\Unsubscribe\Models\Suppression;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create(Suppression::tableName(), function (Blueprint $table) {
            $table->id();
            $table->string('topic', 64);
            $table->char('email_hash', 64)->nullable();
            $table->string('notifiable_type')->nullable();
            $table->string('notifiable_id', 36)->nullable();
            $table->string('source', 32);
            $table->timestamps();

            $table->index(['email_hash', 'topic'], Suppression::tableName().'_email_topic');
            $table->index(['notifiable_type', 'notifiable_id', 'topic'], Suppression::tableName().'_notifiable_topic');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists(Suppression::tableName());
    }
};
