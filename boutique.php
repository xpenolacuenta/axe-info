<?php
/**
 * Axe Info : sert boutique.html avec le catalogue déjà écrit dans la page (produits, prix, disponibilité),
 * pour que les moteurs de recherche et les assistants IA le lisent sans exécuter de JavaScript.
 * assets/shop.js reprend ensuite la main dans le navigateur, comme avant.
 * En cas de problème, la page d'origine est servie telle quelle.
 */
declare(strict_types=1);

header('Content-Type: text/html; charset=utf-8');
$page = (string)@file_get_contents(__DIR__ . '/boutique.html');

function h($v): string { return htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8'); }
function prix($n): string { return number_format((float)$n, 2, ',', ' ') . ' €'; }

try {
    $fichier = __DIR__ . '/data/catalogue.json';
    if (!is_file($fichier)) $fichier = __DIR__ . '/data/catalogue.seed.json';
    $cat = json_decode((string)@file_get_contents($fichier), true);
    $cat = is_array($cat) ? $cat : [];
    $produits = array_values(array_filter($cat, function ($p) {
        return is_array($p) && !empty($p['visible']) && isset($p['id'], $p['name']);
    }));
    // Même ordre que l'affichage par défaut de la boutique : mis en avant, puis les plus récents
    usort($produits, function ($a, $b) {
        $f = (int)!empty($b['featured']) - (int)!empty($a['featured']);
        return $f !== 0 ? $f : strcmp((string)($b['updated_at'] ?? ''), (string)($a['updated_at'] ?? ''));
    });

    $plus = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>';
    $cartes = '';
    $items = [];
    foreach ($produits as $i => $p) {
        $prixBase = (float)($p['price'] ?? 0);
        $promo = (float)($p['promo_price'] ?? 0);
        $enPromo = $promo > 0 && $promo < $prixBase;
        $prixFinal = $enPromo ? $promo : $prixBase;
        $stock = (int)($p['stock'] ?? 0);
        [$cls, $txt] = $stock <= 0 ? ['out', 'Sur commande'] : ($stock <= 2 ? ['low', "Plus que $stock en stock"] : ['', 'En stock']);
        $occasion = ($p['condition'] ?? '') === 'occasion';
        $image = (string)($p['image'] ?? '');

        $badges = '';
        if ($enPromo) $badges .= '<span class="badge promo">-' . (int)round(100 - $promo / $prixBase * 100) . ' %</span>';
        if ($occasion) $badges .= '<span class="badge used">Occasion</span>';
        $vignette = $image !== ''
            ? '<div class="thumb "><img src="' . h($image) . '" alt="' . h($p['name']) . '" loading="lazy"></div>'
            : '<div class="thumb "><div class="noimg"></div></div>';

        $cartes .= '<article class="card product" data-id="' . h($p['id']) . '" tabindex="0">'
            . '<div style="position:relative">' . $vignette . ($badges ? '<div class="badges">' . $badges . '</div>' : '') . '</div>'
            . '<div class="body"><span class="brandname">' . h(($p['brand'] ?? '') ?: ($p['category'] ?? '')) . '</span>'
            . '<h3><a href="boutique.html?p=' . rawurlencode((string)$p['id']) . '">' . h($p['name']) . '</a></h3>'
            . '<span class="stock ' . $cls . '">' . $txt . '</span>'
            . '<div class="foot"><span class="price">' . ($enPromo ? prix($promo) . '<s>' . prix($prixBase) . '</s>' : prix($prixBase)) . '</span>'
            . '<button class="add-btn" data-add="' . h($p['id']) . '"' . ($stock <= 0 ? ' disabled' : '') . ' aria-label="Ajouter ' . h($p['name']) . ' à la réservation">' . $plus . '</button></div>'
            . "</div></article>\n";

        $produit = [
            '@type' => 'Product',
            'name' => (string)$p['name'],
            'url' => 'https://axe-info.fr/boutique.html?p=' . rawurlencode((string)$p['id']),
            'category' => (string)($p['category'] ?? ''),
            'offers' => [
                '@type' => 'Offer',
                'price' => number_format($prixFinal, 2, '.', ''),
                'priceCurrency' => 'EUR',
                'availability' => $stock > 0 ? 'https://schema.org/InStock' : 'https://schema.org/BackOrder',
                'itemCondition' => $occasion ? 'https://schema.org/UsedCondition' : 'https://schema.org/NewCondition',
                'seller' => ['@id' => 'https://axe-info.fr/#magasin'],
            ],
        ];
        if (!empty($p['brand'])) $produit['brand'] = ['@type' => 'Brand', 'name' => (string)$p['brand']];
        if (!empty($p['description'])) $produit['description'] = mb_substr((string)$p['description'], 0, 500);
        if ($image !== '') $produit['image'] = preg_match('#^https://#', $image) ? $image : 'https://axe-info.fr/' . ltrim($image, '/');
        $items[] = ['@type' => 'ListItem', 'position' => $i + 1, 'item' => $produit];
    }

    if ($produits) {
        $ld = ['@context' => 'https://schema.org', '@type' => 'ItemList', 'name' => 'Boutique Axe Info', 'numberOfItems' => count($items), 'itemListElement' => $items];
        $json = json_encode($ld, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG);
        $n = count($produits);
        $remplacements = [
            '<div class="products" id="products"><div class="empty">Chargement du catalogue…</div></div>' => '<div class="products" id="products">' . $cartes . '</div>',
            '<div class="result-count" id="count"></div>' => '<div class="result-count" id="count">' . $n . ' produit' . ($n > 1 ? 's' : '') . '</div>',
            '</head>' => '<script type="application/ld+json">' . $json . "</script>\n</head>",
        ];
        $ok = $json !== false;
        foreach ($remplacements as $avant => $apres) $ok = $ok && substr_count($page, $avant) === 1;
        if ($ok) $page = strtr($page, $remplacements);
    }
} catch (Throwable $e) {
    error_log('boutique.php : ' . $e->getMessage());
}

echo $page;
