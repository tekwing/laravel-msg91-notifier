<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('msg91_notification_templates', function (Blueprint $table) {
            $table->id();
            $table->string('event_key')->index(); // e.g., 'user_registered', 'order_confirmed'
            $table->enum('channel', ['sms', 'whatsapp', 'email']);
            $table->string('name'); // Friendly name for Admin Panel
            $table->string('msg91_template_id'); // DLT/Flow ID, WhatsApp Template Name, or Email Template ID
            $table->string('subject')->nullable(); // Used for Email
            $table->json('variable_mapping')->nullable(); // Maps app variables to MSG91 variables e.g. {"VAR1": "user_name"}
            $table->boolean('is_enabled')->default(false); // The Enable/Disable switch
            $table->timestamps();

            $table->unique(['event_key', 'channel']); // One active config per channel per event
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('msg91_notification_templates');
    }
};