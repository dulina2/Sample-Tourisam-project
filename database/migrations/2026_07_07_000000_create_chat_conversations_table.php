<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('chat_conversations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->onDelete('cascade');
            $table->string('session_id')->nullable(); // For guest users
            $table->enum('status', ['active', 'handed_off', 'closed'])->default('active');
            $table->string('language', 10)->default('en'); // Detected language
            $table->foreignId('handed_off_to')->nullable()->constrained('users')->onDelete('set null'); // Admin/Vendor who took over
            $table->timestamp('last_activity_at')->nullable();
            $table->timestamps();

            $table->index('user_id');
            $table->index('session_id');
            $table->index('status');
            $table->index('last_activity_at');
        });

        Schema::create('chat_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('conversation_id')->constrained('chat_conversations')->onDelete('cascade');
            $table->enum('sender', ['user', 'ai', 'human_agent']);
            $table->text('message');
            $table->json('metadata')->nullable(); // Store context, package references, etc.
            $table->boolean('is_read')->default(false);
            $table->timestamp('read_at')->nullable();
            $table->timestamps();

            $table->index('conversation_id');
            $table->index('sender');
            $table->index('created_at');
        });

        Schema::create('chat_rate_limits', function (Blueprint $table) {
            $table->id();
            $table->string('identifier'); // user_id or session_id
            $table->integer('message_count')->default(0);
            $table->timestamp('window_start');
            $table->timestamps();

            $table->unique('identifier');
            $table->index('window_start');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('chat_rate_limits');
        Schema::dropIfExists('chat_messages');
        Schema::dropIfExists('chat_conversations');
    }
};
