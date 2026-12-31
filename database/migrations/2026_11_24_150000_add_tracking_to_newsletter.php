<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Statistik je Versand: Öffnungen, Klicks und Bestellungen nach einem Klick.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('newsletter_sends', function (Blueprint $table): void {
            $table->string('token', 40)->nullable()->unique()->after('newsletter_subscriber_id');
            $table->timestamp('opened_at')->nullable()->after('error');
            $table->unsignedInteger('open_count')->default(0)->after('opened_at');
            $table->timestamp('clicked_at')->nullable()->after('open_count');
            $table->unsignedInteger('click_count')->default(0)->after('clicked_at');
        });

        Schema::create('newsletter_clicks', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('newsletter_send_id')->constrained('newsletter_sends')->cascadeOnDelete();
            $table->string('url', 2048);
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('newsletter_conversions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('newsletter_send_id')->constrained('newsletter_sends')->cascadeOnDelete();
            $table->unsignedBigInteger('order_id')->unique();
            $table->string('order_number')->nullable();
            $table->integer('total');
            $table->string('currency', 3)->default('EUR');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('newsletter_conversions');
        Schema::dropIfExists('newsletter_clicks');

        Schema::table('newsletter_sends', function (Blueprint $table): void {
            $table->dropUnique(['token']);
            $table->dropColumn(['token', 'opened_at', 'open_count', 'clicked_at', 'click_count']);
        });
    }
};
