<?php

return [
    'menu' => [
        'label' => 'Menu d\'administration',
        'admin' => 'ADMIN',
        'badge' => ':count commandes à traiter',
        'view-store' => 'Voir la boutique',
        'sign-out' => 'Se déconnecter',

        'items' => [
            'today' => 'Aujourd\'hui',
            'orders' => 'Commandes',
            'sales' => 'Chiffres de vente',
            'products' => 'Produits',
            'customers' => 'Clients',
            'promotions' => 'Promotions',
            'finance' => 'Finances',
            'settings' => 'Paramètres',
        ],

        'links' => [
            'today' => 'Aujourd\'hui',
            'all-orders' => 'Toutes les commandes',
            'verify-payments' => 'Vérifier les paiements',
            'to-ship' => 'À expédier (J&T)',
            'shipping' => 'Expéditions',
            'returns' => 'Retours',
            'sales-figures' => 'Chiffres de vente',
            'all-products' => 'Tous les produits',
            'add-product' => 'Ajouter un produit',
            'tags' => 'Étiquettes produit',
            'all-customers' => 'Tous les clients',
            'reviews' => 'Avis',
            'vouchers' => 'Bons de réduction',
            'sale-prices' => 'Prix soldés',
            'income' => 'Revenus',
            'refunds' => 'Remboursements',
            'fees' => 'Frais de port',
            'store-settings' => 'Paramètres de la boutique',
            'team' => 'Équipe',
            'roles' => 'Rôles',
        ],
    ],

    'today' => [
        'greeting' => [
            'morning' => 'Bonjour. Voici ce qui vous attend aujourd\'hui.',
            'afternoon' => 'Bon après-midi. Voici ce qui vous attend aujourd\'hui.',
            'evening' => 'Bonsoir. Voici ce qui vous attend aujourd\'hui.',
        ],

        'add-product' => '+ Ajouter un produit',
        'new-voucher' => '+ Nouveau bon',
        'attention' => 'À traiter',
        'all-clear' => 'Tout est à jour',

        'tasks' => [
            'verify' => [
                'label' => 'Vérifier les paiements',
                'sub' => 'DuitNow · TnG · virement bancaire',
                'action' => 'Vérifier',
            ],
            'ship' => [
                'label' => 'Prêt à expédier',
                'sub' => 'Payé, en attente de l\'AWB J&T',
                'action' => 'Expédier',
            ],
            'stock' => [
                'label' => 'Stock faible',
                'sub' => 'Au seuil d\'alerte ou en dessous',
                'action' => 'Réapprovisionner',
            ],
            'returns' => [
                'label' => 'Demandes de retour',
                'sub' => 'En attente de votre décision',
                'action' => 'Examiner',
            ],
            'reviews' => [
                'label' => 'Avis à approuver',
                'sub' => 'Pas encore affichés en boutique',
                'action' => 'Approuver',
            ],
        ],

        'sales' => 'Ventes',
        'period' => 'Période',

        'ranges' => [
            'today' => 'Aujourd\'hui',
            '7d' => '7 jours',
            '30d' => '30 jours',
        ],

        'range-words' => [
            'today' => 'aujourd\'hui',
            '7d' => 'sur 7 jours',
            '30d' => 'sur 30 jours',
        ],

        'figures' => [
            'sales' => 'Ventes :period',
            'orders' => 'Commandes payées',
            'average' => 'Panier moyen',
            'customers' => 'Nouveaux clients',
        ],

        'paid-only' => 'Seules les commandes payées sont comptées. Les impayées sont dans Vérifier les paiements.',
        'latest' => 'Dernières commandes',
        'all-orders' => 'Toutes les commandes',
        'no-orders' => 'Aucune commande pour l\'instant.',
    ],
];
