<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

/**
 * Facture émise pour une commande. Montants sans TVA : total = produits + livraison.
 * Les informations client et les lignes sont copiées à l'émission (document figé).
 */
class Invoice extends Model
{
    protected $fillable = [
        'number',
        'order_id',
        'issued_at',
        'customer_name',
        'customer_phone',
        'customer_email',
        'customer_address',
        'customer_city',
        'lines',
        'subtotal',
        'shipping_cost',
        'total',
        'notes',
    ];

    protected $casts = [
        'issued_at' => 'datetime',
        'lines' => 'array',
        'subtotal' => 'decimal:3',
        'shipping_cost' => 'decimal:3',
        'total' => 'decimal:3',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class)->withTrashed();
    }

    /** Statut « Annulé » : une commande annulée ne peut pas être facturée. */
    public static function isInvoiceable(Order $order): bool
    {
        $status = mb_strtolower((string) optional($order->statut)->name);

        return ! str_contains($status, 'annul');
    }

    /**
     * Émet la facture d'une commande, ou retourne celle déjà émise.
     * Le numéro suit la dernière facture de l'année, sous verrou : deux
     * émissions simultanées ne peuvent pas obtenir le même numéro.
     */
    public static function issueFor(Order $order): self
    {
        if ($existing = static::where('order_id', $order->id)->first()) {
            return $existing;
        }

        return DB::transaction(function () use ($order) {
            $order->loadMissing(['client', 'items.product']);

            $year = now()->format('Y');
            $prefix = "FAC-{$year}-";

            $last = static::where('number', 'like', $prefix . '%')
                ->lockForUpdate()
                ->orderByDesc('number')
                ->value('number');

            $sequence = $last ? ((int) substr($last, strlen($prefix))) + 1 : 1;

            $lines = $order->items->map(fn (OrderItem $item) => [
                'name' => $item->product->name ?? 'Produit supprimé',
                'variant' => $item->variant_label,
                'quantity' => (int) $item->quantity,
                'unit_price' => (float) $item->unit_price,
                'total' => (float) $item->unit_price * (int) $item->quantity,
            ])->values()->all();

            $subtotal = collect($lines)->sum('total');
            $shipping = (float) $order->shipping_cost;

            return static::create([
                'number' => $prefix . str_pad((string) $sequence, 4, '0', STR_PAD_LEFT),
                'order_id' => $order->id,
                'issued_at' => now(),
                'customer_name' => $order->client->name ?? 'Client',
                'customer_phone' => $order->client->phone ?? null,
                'customer_email' => $order->client->email ?? null,
                'customer_address' => $order->address ?? $order->client->adresse ?? null,
                'customer_city' => $order->city ?? $order->client->city ?? null,
                'lines' => $lines,
                'subtotal' => $subtotal,
                'shipping_cost' => $shipping,
                'total' => $subtotal + $shipping,
            ]);
        });
    }
}
