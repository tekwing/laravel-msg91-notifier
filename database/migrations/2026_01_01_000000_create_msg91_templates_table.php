<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('msg91_notification_templates', function (Blueprint $table) {
            $table->id();
            $table->string('event_key')->index();
            $table->enum('channel', ['sms', 'whatsapp', 'email']);
            $table->string('name');
            $table->string('msg91_template_id');
            $table->string('subject')->nullable();
            $table->json('variable_mapping')->nullable();
            $table->boolean('is_enabled')->default(false);
            $table->timestamps();

            $table->unique(['event_key', 'channel']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('msg91_notification_templates');
    }
};