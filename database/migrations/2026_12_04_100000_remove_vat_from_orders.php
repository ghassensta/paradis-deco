<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Suppression de la TVA : la boutique facture sans TVA. Les commandes
 * existantes sont recalculées pour que le total enregistré corresponde au
 * montant affiché au client (produits + livraison).
 *
 * Les colonnes tax_rate / tax_tva sont conservées (à 0) : le tableau de bord,
 * les exports et l'historique continuent de lire total_ttc sans changement.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('orders')->update([
            'tax_rate' => 0,
            'tax_tva' => 0,
            'total_ttc' => DB::raw('subtotal_ht + shipping_cost'),
        ]);
    }

    public function down(): void
    {
        // Irréversible : l'ancien montant de TVA n'est pas conservé.
    }
};
