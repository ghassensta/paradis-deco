<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\ModelNotFoundException;

/**
 * Bon de commande PDF (document interne de préparation, sans numéro de
 * facture). La facture officielle se trouve dans Administration › Factures.
 */
class PdfController extends Controller
{
    public function generatePDF(int $id)
    {
        try {
            $order = Order::with([
                'client:id,name,adresse,phone,email',
                'items.product:id,name',
            ])->findOrFail($id);
        } catch (ModelNotFoundException $e) {
            abort(404);
        }

        $lines = $order->items->map(fn ($item) => [
            'name' => $item->product->name ?? 'Produit supprimé',
            'variant' => $item->variant_label,
            'quantity' => (int) $item->quantity,
            'unit_price' => (float) $item->unit_price,
            'total' => (float) $item->unit_price * (int) $item->quantity,
        ])->all();

        $subtotal = collect($lines)->sum('total');
        $shipping = (float) $order->shipping_cost;

        $doc = [
            'type' => 'Bon de commande',
            'number' => $order->numero_commande,
            'date' => optional($order->created_at)->format('d/m/Y'),
            'order_number' => null,
            'customer' => [
                'name' => $order->client->name ?? 'Client',
                'phone' => $order->client->phone ?? null,
                'email' => $order->client->email ?? null,
                'address' => collect([$order->address ?? $order->client->adresse ?? null, $order->city])->filter()->implode(', '),
            ],
            'lines' => $lines,
            'subtotal' => $subtotal,
            'shipping' => $shipping,
            'total' => $subtotal + $shipping,
            'company' => InvoiceController::company(),
        ];

        return Pdf::loadView('pdf.facture', ['doc' => $doc])
            ->stream("bon-de-commande-{$order->numero_commande}.pdf");
    }
}
