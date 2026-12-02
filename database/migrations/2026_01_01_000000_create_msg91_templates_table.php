<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('msg91_channels', function (Blueprint $table) {
            $table->id();
            $table->string('channel')->unique(); // 'sms', 'whatsapp', 'email'
            $table->string('label');
            $table->json('settings')->nullable(); // sender_id, integrated_number, from_email, from_name, domain
            $table->boolean('is_enabled')->default(false);
            $table->timestamps();
        });

        DB::table('msg91_channels')->insertOrIgnore([
            [
                'channel' => 'sms',
                'label' => 'MSG91 SMS',
                'settings' => json_encode(['sender_id' => '']),
                'is_enabled' => false,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'channel' => 'whatsapp',
                'label' => 'MSG91 WhatsApp',
                'settings' => json_encode([
                    'integrated_number' => '',
                    'language_code' => 'en',
                    'namespace' => '',
                ]),
                'is_enabled' => false,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'channel' => 'email',
                'label' => 'MSG91 Email',
                'settings' => json_encode([
                    'from_email' => '',
                    'from_name' => '',
                    'domain' => '',
                ]),
                'is_enabled' => false,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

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
        Schema::dropIfExists('msg91_channels');
    }
};