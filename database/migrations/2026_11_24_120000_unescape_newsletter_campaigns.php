<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Bisher hat das Admin-Formular Betreff, Vorschautext und Inhalt beim Speichern
 * HTML-escaped (`<a …>` wurde zu `&lt;a …&gt;` und erschien als Text in der Mail).
 * Gespeicherte Kampagnen einmalig zurückwandeln.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('newsletter_campaigns')->orderBy('id')->each(static function (object $campaign): void {
            $decode = static fn (?string $value): ?string => $value === null ? null : htmlspecialchars_decode($value, ENT_QUOTES);

            DB::table('newsletter_campaigns')->where('id', $campaign->id)->update([
                'subject' => $decode($campaign->subject),
                'preheader' => $decode($campaign->preheader),
                'content' => $decode($campaign->content),
            ]);
        });
    }

    public function down(): void {}
};
