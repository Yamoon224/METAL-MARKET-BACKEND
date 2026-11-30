<?php

$str = ['type' => 'string'];
$ok = ['200' => ['description' => 'Succès']];
$created = ['201' => ['description' => 'Créé'], '422' => ['description' => 'Erreur de validation']];
$admin = [['bearerAuth' => []]];

$json = fn (array $properties, array $required = []) => [
    'required' => true,
    'content' => ['application/json' => ['schema' => array_filter([
        'type' => 'object',
        'required' => $required,
        'properties' => $properties,
    ])]],
];

$statusBody = fn (array $values) => $json(['status' => ['type' => 'string', 'enum' => $values]], ['status']);

$op = fn (string $tag, string $summary, array $extra = []) => array_merge([
    'tags' => [$tag],
    'summary' => $summary,
    'responses' => $ok,
], $extra);

$id = fn (string $name) => ['name' => $name, 'in' => 'path', 'required' => true, 'schema' => ['type' => 'string', 'format' => 'uuid']];

/** CRUD admin standard : liste, création, modification, suppression. */
$crud = function (string $path, string $label, string $param) use ($op, $admin, $id, $created) {
    return [
        "/admin/{$path}" => [
            'get' => $op('Administration', "Lister : {$label}", ['security' => $admin]),
            'post' => $op('Administration', "Créer : {$label}", ['security' => $admin, 'responses' => $created]),
        ],
        "/admin/{$path}/{".$param.'}' => [
            'put' => $op('Administration', "Modifier : {$label}", ['security' => $admin, 'parameters' => [$id($param)]]),
            'delete' => $op('Administration', "Supprimer : {$label}", [
                'security' => $admin,
                'parameters' => [$id($param)],
                'responses' => ['204' => ['description' => 'Supprimé']],
            ]),
        ],
    ];
};

return [
    'openapi' => '3.0.3',
    'info' => [
        'title' => 'Metal Market API',
        'version' => '1.0.0',
        'description' => "API de la boutique de matériaux de construction Metal Market (Côte d'Ivoire). "
            .'Routes publiques pour la vitrine (catalogue, commandes, devis) et routes /admin '
            .'protégées par token Sanctum (rôles admin / manager).',
    ],
    'servers' => [['url' => '/api']],
    'components' => ['securitySchemes' => ['bearerAuth' => ['type' => 'http', 'scheme' => 'bearer']]],
    'paths' => array_merge(
        [
            '/up' => ['get' => $op('Auth', 'État du service')],
            '/auth/login' => ['post' => $op('Auth', 'Connexion (retourne un token)', [
                'requestBody' => $json(['email' => ['type' => 'string', 'format' => 'email'], 'password' => $str], ['email', 'password']),
            ])],
            '/auth/logout' => ['post' => $op('Auth', 'Déconnexion', ['security' => $admin])],
            '/auth/me' => ['get' => $op('Auth', 'Utilisateur connecté', ['security' => $admin])],
            '/auth/profile' => ['put' => $op('Auth', 'Modifier le profil', ['security' => $admin])],
            '/auth/password' => ['put' => $op('Auth', 'Changer le mot de passe', ['security' => $admin])],

            '/categories' => ['get' => $op('Catalogue', 'Lister les catégories')],
            '/products' => ['get' => $op('Catalogue', 'Lister les produits')],
            '/products/{slug}' => ['get' => $op('Catalogue', 'Détail d’un produit', [
                'parameters' => [['name' => 'slug', 'in' => 'path', 'required' => true, 'schema' => $str]],
            ])],
            '/best-sellers' => ['get' => $op('Catalogue', 'Meilleures ventes')],

            '/orders' => ['post' => $op('Commandes', 'Passer une commande (retourne aussi le lien WhatsApp)', [
                'requestBody' => $json([
                    'customer_name' => $str,
                    'customer_phone' => $str,
                    'delivery_address' => $str,
                    'commune' => $str,
                    'notes' => $str,
                    'items' => ['type' => 'array', 'items' => ['type' => 'object', 'required' => ['product_variant_id', 'quantity'], 'properties' => [
                        'product_variant_id' => ['type' => 'string', 'format' => 'uuid'],
                        'quantity' => ['type' => 'integer', 'minimum' => 1],
                    ]]],
                ], ['customer_name', 'customer_phone', 'delivery_address', 'items']),
                'responses' => $created,
            ])],
            '/orders/lookup' => ['get' => $op('Commandes', 'Suivre une commande (20 requêtes/minute)', [
                'parameters' => [
                    ['name' => 'reference', 'in' => 'query', 'required' => true, 'schema' => $str],
                    ['name' => 'phone', 'in' => 'query', 'required' => true, 'schema' => $str],
                ],
                'responses' => $ok + ['404' => ['description' => 'Commande introuvable']],
            ])],

            '/quote-requests' => ['post' => $op('Devis', 'Demander un devis', [
                'requestBody' => $json([
                    'customer_name' => $str,
                    'customer_phone' => $str,
                    'project_description' => $str,
                    'desired_items' => $str,
                ], ['customer_name', 'customer_phone', 'project_description']),
                'responses' => $created,
            ])],

            '/banners' => ['get' => $op('Promotions', 'Bannières actives')],
            '/flash-sales/active' => ['get' => $op('Promotions', 'Ventes flash en cours')],
            '/settings/public' => ['get' => $op('Contenu', 'Paramètres publics du site')],

            '/admin/dashboard' => ['get' => $op('Administration', 'Tableau de bord (CA, stock bas)', ['security' => $admin])],
            '/admin/settings' => [
                'get' => $op('Administration', 'Lire les paramètres', ['security' => $admin]),
                'put' => $op('Administration', 'Modifier les paramètres', ['security' => $admin]),
            ],
            '/admin/media/images' => ['post' => $op('Administration', 'Téléverser une image', [
                'security' => $admin,
                'requestBody' => ['required' => true, 'content' => ['multipart/form-data' => ['schema' => [
                    'type' => 'object',
                    'properties' => ['image' => ['type' => 'string', 'format' => 'binary']],
                ]]]],
                'responses' => $created,
            ])],
            '/admin/orders' => ['get' => $op('Administration', 'Lister les commandes (filtre ?status=)', ['security' => $admin])],
            '/admin/orders/{order}' => ['get' => $op('Administration', 'Détail d’une commande', ['security' => $admin, 'parameters' => [$id('order')]])],
            '/admin/orders/{order}/status' => ['patch' => $op('Administration', 'Changer le statut d’une commande', [
                'security' => $admin,
                'parameters' => [$id('order')],
                'requestBody' => $statusBody(['pending', 'confirmed', 'delivered', 'cancelled']),
            ])],
            '/admin/orders/{order}/invoice' => ['post' => $op('Administration', 'Générer la facture d’une commande (idempotent : 201 puis 200)', [
                'security' => $admin,
                'parameters' => [$id('order')],
                'responses' => $created,
            ])],
            '/admin/invoices' => ['get' => $op('Administration', 'Lister les factures (?per_page=10|20|50)', ['security' => $admin])],
            '/admin/invoices/{invoice}' => ['get' => $op('Administration', 'Détail d’une facture (lignes de commande et émetteur)', ['security' => $admin, 'parameters' => [$id('invoice')]])],
            '/admin/quote-requests' => ['get' => $op('Administration', 'Lister les demandes de devis', ['security' => $admin])],
            '/admin/quote-requests/{quoteRequest}' => ['get' => $op('Administration', 'Détail d’une demande de devis', ['security' => $admin, 'parameters' => [$id('quoteRequest')]])],
            '/admin/quote-requests/{quoteRequest}/status' => ['patch' => $op('Administration', 'Changer le statut d’un devis', [
                'security' => $admin,
                'parameters' => [$id('quoteRequest')],
                'requestBody' => $statusBody(['new', 'contacted', 'closed']),
            ])],
        ],
        $crud('products', 'produits', 'product'),
        $crud('categories', 'catégories', 'category'),
        $crud('banners', 'bannières', 'banner'),
        $crud('flash-sales', 'ventes flash', 'flash_sale'),
        $crud('staff', 'équipe (admin uniquement)', 'user'),
    ),
];
