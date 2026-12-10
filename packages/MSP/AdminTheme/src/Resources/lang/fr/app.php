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

    'orders' => [
        'title' => 'Commandes',
        'subtitle' => 'Travaillez de gauche à droite : vérifier le paiement, expédier, terminé.',
        'tabs-label' => 'Statut de commande',

        'tabs' => [
            'to_verify' => 'Vérifier le paiement',
            'to_ship' => 'À expédier',
            'shipping' => 'Expédiées',
            'delivered' => 'Livrées',
            'returns' => 'Retours',
            'awaiting_payment' => 'Impayées',
            'failed_delivery' => 'Échec de livraison',
            'all' => 'Toutes',
        ],

        'search-label' => 'Rechercher des commandes',
        'search-placeholder' => 'N° de commande, nom, téléphone ou AWB',
        'payment-label' => 'Moyen de paiement',
        'payment-all' => 'Tous les moyens de paiement',
        'period-label' => 'Date',

        'periods' => [
            'all' => 'Toute la période',
            'today' => 'Aujourd\'hui',
            '7d' => '7 derniers jours',
            '30d' => '30 derniers jours',
        ],

        'filter' => 'Filtrer',
        'clear-filters' => 'Effacer les filtres',

        'columns' => [
            'order' => 'Commande',
            'customer' => 'Client',
            'total' => 'Total',
            'payment' => 'Paiement',
            'status' => 'Statut',
            'action' => 'Action',
        ],

        'select-all' => 'Sélectionner toutes les commandes de cette page',
        'select-order' => 'Sélectionner la commande :order',
        'items' => ':count articles',
        'selected' => ':count sélectionnées',
        'generate' => 'Générer l\'AWB J&T',
        'generate-confirm' => 'Générer les AWB J&T des commandes sélectionnées ? Chaque AWB est facturé au compte transporteur.',
        'print' => 'Imprimer des étiquettes simples',
        'clear' => 'Effacer',

        'actions' => [
            'verify' => 'Vérifier',
            'ship' => 'Expédier',
            'review' => 'Examiner',
            'view' => 'Voir',
        ],

        'showing' => ':from–:to sur :total',
        'empty' => 'Aucune commande ne correspond.',
        'previous' => 'Page précédente',
        'next' => 'Page suivante',

        'labels' => [
            'title' => 'Étiquettes simples (:count)',
            'print' => 'Imprimer',
            'to' => 'Livrer à',
            'from' => 'De',
            'phone' => 'Téléphone',
            'order' => 'Commande',
            'contents' => 'Contenu',
            'no-address' => 'Cette commande n\'a pas d\'adresse de livraison.',
        ],
    ],
];
