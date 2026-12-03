<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Factures : numérotation continue par année (FAC-2026-0001) et copie figée
 * des informations au moment de l'émission. Une facture émise ne change plus,
 * même si la commande, le client ou le produit sont modifiés ensuite.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->string('number', 30)->unique();
            $table->foreignId('order_id')->unique()->constrained('orders')->restrictOnDelete();
            $table->dateTime('issued_at');

            // Client au moment de l'émission
            $table->string('customer_name', 150);
            $table->string('customer_phone', 30)->nullable();
            $table->string('customer_email', 150)->nullable();
            $table->string('customer_address', 255)->nullable();
            $table->string('customer_city', 100)->nullable();

            // Lignes : désignation, option, quantité, prix unitaire, total
            $table->json('lines');
            $table->decimal('subtotal', 12, 3);
            $table->decimal('shipping_cost', 12, 3)->default(0);
            $table->decimal('total', 12, 3);

            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoices');
    }
};
