<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Source de la commande : canal (facebook, instagram, google…), paramètres
 * UTM, site référent et page d'arrivée, capturés pendant la visite.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('source', 30)->nullable()->after('city')->index();
            $table->string('utm_source', 100)->nullable()->after('source');
            $table->string('utm_medium', 100)->nullable()->after('utm_source');
            $table->string('utm_campaign', 150)->nullable()->after('utm_medium');
            $table->string('referrer', 255)->nullable()->after('utm_campaign');
            $table->string('landing_page', 255)->nullable()->after('referrer');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex(['source']);
            $table->dropColumn(['source', 'utm_source', 'utm_medium', 'utm_campaign', 'referrer', 'landing_page']);
        });
    }
};
