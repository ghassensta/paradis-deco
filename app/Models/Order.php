<?php
// app/Models/Order.php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Order extends Model
{
    use SoftDeletes;

    protected $table = "orders";

    protected $fillable = [
        'numero_commande',
        'checkout_key',
        'address',
        'city',
        'source',
        'utm_source',
        'utm_medium',
        'utm_campaign',
        'referrer',
        'landing_page',
        'client_id',
        'statut_id',
        'subtotal_ht',
        'shipping_cost',
        'tax_rate',
        'tax_tva',
        'total_ttc',
        'shipped_at',
        'paid_at',
        'notes',
    ];

    protected $casts = [
        'subtotal_ht' => 'decimal:3',
        'shipping_cost' => 'decimal:3',
        'tax_rate' => 'decimal:2',
        'tax_tva' => 'decimal:3',
        'total_ttc' => 'decimal:3',
        'shipped_at' => 'datetime',
        'paid_at' => 'datetime',
    ];

    /**
     * Boot method pour générer automatiquement le numéro de commande
     */
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($order) {
            if (empty($order->numero_commande)) {
                $order->numero_commande = 'CMD-' . date('Ymd') . '-' . str_pad(static::max('id') + 1, 4, '0', STR_PAD_LEFT);
            }
        });
    }

    /**
     * Le client qui a passé la commande
     */
    public function client()
    {
        return $this->belongsTo(Client::class, 'client_id');
    }

    /**
     * Le statut actuel de la commande
     */
    public function statut()
    {
        return $this->belongsTo(Statut::class, 'statut_id');
    }

    /** Facture émise pour cette commande (au plus une). */
    public function invoice()
    {
        return $this->hasOne(Invoice::class);
    }

    /**
     * Les articles rattachés à cette commande
     */
    public function items()
    {
        return $this->hasMany(OrderItem::class, 'order_id', 'id');
    }

    /**
     * Scope pour filtrer par statut
     */
    public function scopeByStatus($query, $statusId)
    {
        return $query->where('statut_id', $statusId);
    }

    /**
     * Scope pour les commandes récentes
     */
    public function scopeRecent($query, $days = 30)
    {
        return $query->where('created_at', '>=', now()->subDays($days));
    }

    /**
     * Accessor pour le total formaté
     */
    public function getFormattedTotalAttribute()
    {
        return number_format($this->total_ttc, 3, ',', ' ') . ' DT';
    }

    /**
     * Méthode pour calculer et mettre à jour les totaux de la commande
     */
    public function calculateTotals()
    {
        // Aucune TVA : total = produits + livraison.
        $subtotal = $this->items()->sum('subtotal');

        $this->subtotal_ht = $subtotal;
        $this->tax_rate = 0;
        $this->tax_tva = 0;
        $this->total_ttc = $subtotal + $this->shipping_cost;

        // Mise à jour silencieuse pour éviter les boucles infinies
        $this->saveQuietly();
    }
}
