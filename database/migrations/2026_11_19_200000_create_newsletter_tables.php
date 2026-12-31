<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('newsletter_lists', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->text('description')->nullable();
            // Bei der Anmeldung automatisch zugeordnet.
            $table->boolean('is_default')->default(false);
            $table->unsignedBigInteger('acy_id')->nullable()->unique();
            $table->timestamps();
        });

        Schema::create('newsletter_subscribers', function (Blueprint $table): void {
            $table->id();
            $table->string('email')->unique();
            $table->string('name')->nullable();
            $table->string('status', 20)->default('pending')->index();
            // Für Bestätigungs- und Abmeldelinks.
            $table->string('token', 40)->unique();
            $table->string('locale', 10)->nullable();
            $table->unsignedBigInteger('user_id')->nullable()->index();
            $table->string('source', 20)->default('form');
            // Nachweis Double-Opt-in: Wortlaut, Zeitpunkte, gekürzte IPs.
            $table->text('consent_text')->nullable();
            $table->timestamp('requested_at')->nullable();
            $table->string('request_ip', 64)->nullable();
            $table->timestamp('confirmed_at')->nullable();
            $table->string('confirm_ip', 64)->nullable();
            $table->timestamp('unsubscribed_at')->nullable();
            $table->unsignedBigInteger('acy_id')->nullable()->unique();
            $table->timestamps();
        });

        Schema::create('newsletter_list_subscriber', function (Blueprint $table): void {
            $table->foreignId('newsletter_list_id')->constrained('newsletter_lists')->cascadeOnDelete();
            $table->foreignId('newsletter_subscriber_id')->constrained('newsletter_subscribers')->cascadeOnDelete();
            $table->timestamps();

            $table->primary(['newsletter_list_id', 'newsletter_subscriber_id'], 'newsletter_list_subscriber_primary');
        });

        Schema::create('newsletter_campaigns', function (Blueprint $table): void {
            $table->id();
            $table->string('subject');
            $table->string('preheader')->nullable();
            $table->longText('content');
            $table->string('status', 20)->default('draft')->index();
            $table->timestamp('scheduled_at')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->unsignedInteger('recipients_count')->default(0);
            $table->timestamps();
        });

        Schema::create('newsletter_campaign_list', function (Blueprint $table): void {
            $table->foreignId('newsletter_campaign_id')->constrained('newsletter_campaigns')->cascadeOnDelete();
            $table->foreignId('newsletter_list_id')->constrained('newsletter_lists')->cascadeOnDelete();

            $table->primary(['newsletter_campaign_id', 'newsletter_list_id'], 'newsletter_campaign_list_primary');
        });

        // Ein Eintrag je Empfänger; verhindert doppelten Versand bei Wiederholungen.
        Schema::create('newsletter_sends', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('newsletter_campaign_id')->constrained('newsletter_campaigns')->cascadeOnDelete();
            $table->foreignId('newsletter_subscriber_id')->constrained('newsletter_subscribers')->cascadeOnDelete();
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('failed_at')->nullable();
            $table->string('error')->nullable();
            $table->timestamps();

            $table->unique(['newsletter_campaign_id', 'newsletter_subscriber_id'], 'newsletter_sends_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('newsletter_sends');
        Schema::dropIfExists('newsletter_campaign_list');
        Schema::dropIfExists('newsletter_campaigns');
        Schema::dropIfExists('newsletter_list_subscriber');
        Schema::dropIfExists('newsletter_subscribers');
        Schema::dropIfExists('newsletter_lists');
    }
};
