<?php

namespace App\Support;

use App\Models\Configuration;
use Illuminate\Support\Collection;

/**
 * FAQ générale du site, construite depuis la configuration : frais et délais
 * de livraison, contact et catalogue viennent de l'administration, jamais de
 * valeurs écrites en dur. Une information absente supprime sa question.
 *
 * Source unique de la page /faq, de son balisage FAQPage et de llms.txt.
 */
final class SiteFaq
{
    /**
     * @param  Collection<int, \App\Models\Category>  $categories  catégories principales actives
     * @return array<int, array{id: string, title: string, items: array<int, array{q: string, a: string}>}>
     */
    public static function groups(Configuration $config, Collection $categories): array
    {
        $shipping = (float) ($config->shipping_cost ?? 0);
        $freeFrom = (float) ($config->free_shipping_threshold ?? 0);
        $days = (int) ($config->delivery_estimate_days ?? 0);
        $phone = $config->support_phone;
        $email = $config->support_email;

        $contactWays = collect([
            $phone ? 'par téléphone au <a href="tel:' . e(preg_replace('/\s+/', '', $phone)) . '">' . e($phone) . '</a>' : null,
            $email ? 'par e-mail à <a href="mailto:' . e($email) . '">' . e($email) . '</a>' : null,
            'via le <a href="' . route('contact') . '">formulaire de contact</a>',
        ])->filter()->implode(', ');

        $groups = [
            [
                'id' => 'commande',
                'title' => 'Commande',
                'items' => [
                    [
                        'q' => 'Comment passer commande sur ' . self::name($config) . ' ?',
                        'a' => '<p>Ajoutez vos articles au panier, cliquez sur « Passer la commande », puis indiquez votre nom, '
                            . 'votre téléphone, votre adresse et votre gouvernorat. La commande est enregistrée dès la validation du formulaire.</p>',
                    ],
                    [
                        'q' => 'Faut-il créer un compte pour commander ?',
                        'a' => '<p>Non. Aucun compte n\'est nécessaire : le formulaire de commande suffit.</p>',
                    ],
                    [
                        'q' => 'Comment choisir la taille ou le modèle d\'un produit ?',
                        'a' => '<p>Quand un produit existe en plusieurs types ou tailles, les options sont proposées sur sa fiche. '
                            . 'Le prix, la photo et la disponibilité se mettent à jour selon votre choix. Une option barrée est en rupture de stock.</p>',
                    ],
                    [
                        'q' => 'Comment savoir si ma commande est bien enregistrée ?',
                        'a' => '<p>Une référence de commande (de la forme CMD-…) s\'affiche à l\'écran après la validation. '
                            . 'Si vous avez indiqué une adresse e-mail, vous recevez aussi un e-mail de confirmation.</p>',
                    ],
                    [
                        'q' => 'Puis-je modifier ou annuler ma commande ?',
                        'a' => '<p>Contactez-nous le plus vite possible, ' . $contactWays . ', en indiquant votre référence de commande.</p>',
                    ],
                ],
            ],
            [
                'id' => 'paiement',
                'title' => 'Paiement',
                'items' => [
                    [
                        'q' => 'Quels sont les moyens de paiement acceptés ?',
                        'a' => '<p>Le paiement se fait à la livraison : vous payez à la réception de votre commande. '
                            . 'Aucun paiement en ligne n\'est demandé sur le site.</p>',
                    ],
                    [
                        'q' => 'Dans quelle devise les prix sont-ils affichés ?',
                        'a' => '<p>Tous les prix sont affichés en dinars tunisiens (DT). Le prix affiché est le prix payé, sans frais cachés. Les frais de livraison s\'ajoutent au panier.</p>',
                    ],
                ],
            ],
            [
                'id' => 'livraison',
                'title' => 'Livraison',
                'items' => array_values(array_filter([
                    [
                        'q' => 'Où livrez-vous en Tunisie ?',
                        'a' => '<p>Nous livrons partout en Tunisie, dans les 24 gouvernorats. Le gouvernorat se choisit dans le formulaire de commande.</p>',
                    ],
                    [
                        'q' => 'Combien coûte la livraison ?',
                        'a' => '<p>' . ($shipping > 0
                            ? 'Les frais de livraison sont de ' . self::dt($shipping) . ' par commande.'
                                . ($freeFrom > 0 ? ' La livraison est offerte dès ' . self::dt($freeFrom) . ' d\'achat.' : '')
                            : 'La livraison est offerte.')
                            . ' Le montant exact est indiqué dans le panier avant la validation.</p>',
                    ],
                    $days > 0 ? [
                        'q' => 'Quel est le délai de livraison ?',
                        'a' => '<p>La livraison est estimée sous ' . $days . ' jour' . ($days > 1 ? 's' : '') . ' environ après la commande.</p>',
                    ] : null,
                ])),
            ],
            [
                'id' => 'produits',
                'title' => 'Produits',
                'items' => array_values(array_filter([
                    $categories->isNotEmpty() ? [
                        'q' => 'Quels produits de décoration proposez-vous ?',
                        'a' => '<p>Notre catalogue est organisé par collections : '
                            . $categories->map(fn ($c) => '<a href="' . e($c->url) . '">' . e($c->name) . '</a>')->implode(', ')
                            . '. Vous pouvez aussi parcourir <a href="' . route('allproduits') . '">tous les produits</a> '
                            . 'ou nos <a href="' . route('allinspirations') . '">inspirations déco</a>.</p>',
                    ] : null,
                    [
                        'q' => 'Que faire si un produit est en rupture de stock ?',
                        'a' => '<p>Un produit épuisé est signalé sur sa fiche et ne peut pas être ajouté au panier. '
                            . 'Contactez-nous ' . $contactWays . ' pour connaître sa prochaine disponibilité.</p>',
                    ],
                    [
                        'q' => 'Que faire si mon colis arrive endommagé ou ne correspond pas à ma commande ?',
                        'a' => '<p>Contactez-nous dès la réception, ' . $contactWays . ', avec votre référence de commande et des photos du produit.</p>',
                    ],
                ])),
            ],
            [
                'id' => 'contact',
                'title' => 'Contact',
                'items' => [
                    [
                        'q' => 'Comment contacter ' . self::name($config) . ' ?',
                        'a' => '<p>Vous pouvez nous joindre ' . $contactWays . '.'
                            . ($config->working_hours ? ' Horaires : ' . e($config->working_hours) . '.' : '')
                            . ($config->address ? ' Adresse : ' . e(collect([$config->address, $config->city])->filter()->implode(', ')) . '.' : '')
                            . '</p>',
                    ],
                ],
            ],
        ];

        return $groups;
    }

    /** Toutes les questions à plat, réponse en texte brut (JSON-LD, llms.txt). */
    public static function plain(array $groups): array
    {
        return collect($groups)->flatMap(fn ($group) => $group['items'])
            ->map(fn ($item) => ['q' => $item['q'], 'a' => trim(html_entity_decode(strip_tags($item['a']), ENT_QUOTES))])
            ->all();
    }

    private static function name(Configuration $config): string
    {
        return $config->site_name ?: config('app.name');
    }

    private static function dt(float $value): string
    {
        return number_format($value, fmod($value, 1) ? 2 : 0, ',', ' ') . ' DT';
    }
}
