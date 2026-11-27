<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Metal Market API</title>
    <style>
        :root { --bg: #f8fafc; --fg: #0f172a; --muted: #475569; --card: #fff; --border: #e2e8f0; --accent: #ea580c; }
        @media (prefers-color-scheme: dark) {
            :root { --bg: #0f172a; --fg: #f1f5f9; --muted: #94a3b8; --card: #1e293b; --border: #334155; }
        }
        * { box-sizing: border-box; }
        body { margin: 0; font-family: system-ui, sans-serif; background: var(--bg); color: var(--fg); line-height: 1.6; }
        main { max-width: 720px; margin: 0 auto; padding: 4rem 1rem; }
        h1 { font-size: 2rem; margin: 0 0 .5rem; }
        h1 span { color: var(--accent); }
        p, ul { color: var(--muted); }
        .actions { display: flex; gap: .75rem; flex-wrap: wrap; margin: 1.5rem 0; }
        a.btn { padding: .6rem 1.1rem; border-radius: .5rem; border: 1px solid var(--border); background: var(--card); color: var(--fg); text-decoration: none; font-weight: 600; }
        a.btn.primary { background: var(--accent); border-color: var(--accent); color: #fff; }
    </style>
</head>
<body>
<main>
    <h1>METAL<span> MARKET</span> API</h1>
    <p>
        Backend de la boutique de matériaux de construction Metal Market (Côte d'Ivoire) :
        fer à béton, tôles, quincaillerie.
    </p>
    <ul>
        <li>Catalogue de produits, catégories et ventes flash pour la vitrine.</li>
        <li>Commandes avec confirmation par WhatsApp, suivi par référence et téléphone, demandes de devis.</li>
        <li>Espace d'administration (admin / manager) : produits, commandes, devis, bannières, paramètres, équipe, tableau de bord.</li>
    </ul>
    <div class="actions">
        <a class="btn primary" href="{{ url('/docs') }}">Documentation Swagger</a>
        <a class="btn" href="{{ url('/api/up') }}">État du service</a>
    </div>
</main>
</body>
</html>
