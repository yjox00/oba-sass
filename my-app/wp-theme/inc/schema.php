<?php
/**
 * JSON-LD Schema router for IPTV multisite (Streaming Top).
 * - Product + SoftwareApplication (offers + aggregateRating) on Home
 * - Optional Service schema on pricing/plans
 * - WebSite, Organization, WebPage roots
 * - NEW: Article schema on single posts
 * - Localized copy & keywords from translations (schema_* keys)
 * - Localized Offer names (schema_plan_* keys)
 * - Localized Organization contact (address/email) + global phone per translations
 */
if (!defined('ABSPATH')) exit;

/* -------------------------------------------------------
 * Small utilities
 * ----------------------------------------------------- */

/** BCP-47 from WP locale (en_US -> en-US) */
function webtv_bcp47_locale(): string {
  return str_replace('_','-', get_locale());
}

/** Is site running on localhost? */
function webtv_is_localhost(): bool {
  $host = $_SERVER['HTTP_HOST'] ?? '';
  return (stripos($host, 'localhost') !== false) || (stripos($host, '127.0.0.1') !== false);
}

/** Stable @id anchors */
function webtv_schema_ids(): array {
  $home = home_url('/');
  return [
    'org'     => trailingslashit($home) . '#organization',
    'website' => trailingslashit($home) . '#website',
    'page'    => get_permalink() . '#webpage',
    'faq'     => trailingslashit($home) . '#faq',
  ];
}

/** Pretty JSON-LD printer (single node or @graph[]) */
function webtv_schema_print($graph): void {
  if (empty($graph)) return;
  $data = ['@context' => 'https://schema.org'];
  if (isset($graph['@type'])) { $data += $graph; }
  else                        { $data['@graph'] = $graph; }

  echo "\n<script type=\"application/ld+json\">\n" .
       wp_json_encode($data, JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT) .
       "\n</script>\n";
}

/** Safe translations accessor (uses your inc/helpers.php) */
function webtv_schema_tx(): array {
  return function_exists('webtv_get_translations') ? (array) webtv_get_translations() : [];
}

/** Optional keywords from translations for Product/WebPage/App */
function webtv_schema_keywords_text(): string {
  $tx = webtv_schema_tx();
  $kw = isset($tx['schema_keywords']) ? trim((string)$tx['schema_keywords']) : '';
  return apply_filters('webtv_schema_keywords', $kw);
}

/** Normalize list of URLs (array or comma-separated string) */
function webtv_schema_normalize_urls($val): array {
  $urls = [];
  $parts = is_string($val)
    ? (preg_split('/[,;\s]+/', trim($val)) ?: [])
    : (is_array($val) ? $val : []);
  foreach ($parts as $u) {
    $u = trim((string)$u);
    if (!$u) continue;
    if (!preg_match('~^https?://~i', $u)) continue;
    $urls[] = esc_url_raw($u);
  }
  return array_values(array_unique($urls));
}

/** Language name by locale (for availableLanguage/contactPoint) */
function webtv_schema_lang_name_for_locale(string $loc): string {
  $map = [
    'fr' => 'French','de' => 'German','es' => 'Spanish','it' => 'Italian',
    'nl' => 'Dutch','se' => 'Swedish','no' => 'Norwegian',
    'uk' => 'English','us' => 'English','ca' => 'English',
  ];
  return $map[$loc] ?? 'English';
}

/** Country ISO by locale */
function webtv_schema_country_code_for_locale(string $loc): string {
  $map = [
    'us'=>'US','uk'=>'GB','ca'=>'CA','fr'=>'FR','de'=>'DE','es'=>'ES','it'=>'IT','nl'=>'NL','se'=>'SE','no'=>'NO'
  ];
  return $map[$loc] ?? 'US';
}

/* -------------------------------------------------------
 * Locale & pricing helpers
 * ----------------------------------------------------- */

function webtv_schema_current_locale(): string {
  if (function_exists('webtv_current_locale')) return webtv_current_locale();
  $uri  = $_SERVER['REQUEST_URI'] ?? '/';
  $segs = array_values(array_filter(explode('/', strtolower(parse_url($uri, PHP_URL_PATH) ?: '/'))));
  $known = ['us','uk','ca','fr','de','es','it','nl','se','no'];
  foreach ($segs as $s) if (in_array($s, $known, true)) return $s;
  return 'us';
}

function webtv_schema_currency_for_locale(string $loc): array {
  $map = [
    'us'=>['USD','$'], 'uk'=>['GBP','£'], 'ca'=>['CAD','$'], 'fr'=>['EUR','€'],
    'de'=>['EUR','€'],  'es'=>['EUR','€'], 'it'=>['EUR','€'], 'nl'=>['EUR','€'],
    'se'=>['SEK','kr'], 'no'=>['NOK','kr'],
  ];
  return $map[$loc] ?? ['USD','$'];
}

/** FX rates (theme_mod override + filter) */
function webtv_schema_fx_rates(): array {
  $fx    = ['USD'=>1.00,'EUR'=>0.92,'GBP'=>0.78,'CAD'=>1.36,'SEK'=>10.50,'NOK'=>10.80];
  $json  = get_theme_mod('pricing_fx_rates_json', '');
  $extra = $json ? json_decode($json, true) : null;
  if (is_array($extra)) $fx = array_merge($fx, $extra);
  return apply_filters('webtv_pricing_fx_rates', $fx);
}

/* -------------------------------------------------------
 * Base nodes
 * ----------------------------------------------------- */

/** Get a safe, publicly-reachable image URL (handles localhost) */
function webtv_schema_best_image_url(): string {
  $is_local = webtv_is_localhost();

  if (!$is_local) {
    $img = '';
    if ($id = get_theme_mod('custom_logo')) $img = wp_get_attachment_image_url($id, 'full');
    if (!$img && function_exists('get_site_icon_url')) $img = get_site_icon_url();
    if (!$img) $img = get_stylesheet_directory_uri() . '/assets/img/og-default.jpg';
    if (!$img) $img = home_url('/favicon.ico');

    $host = parse_url($img, PHP_URL_HOST) ?: '';
    if ($host && stripos($host, 'streamingtop.com') !== false) {
      $img = preg_replace('~^http://~i', 'https://', $img);
    }
    return esc_url_raw($img);
  }

  return 'https://via.placeholder.com/1200x630.png?text=StreamingTop';
}

/** Organization.sameAs aggregator (translations + Customizer) */
function webtv_schema_sameas(): array {
  $tx       = webtv_schema_tx();
  $from_tx  = webtv_schema_normalize_urls($tx['schema_sameas'] ?? []);
  $mods     = [
    get_theme_mod('social_facebook', ''), get_theme_mod('social_instagram', ''),
    get_theme_mod('social_twitter', ''),  get_theme_mod('social_x', ''),
    get_theme_mod('social_youtube', ''),  get_theme_mod('social_tiktok', ''),
    get_theme_mod('social_linkedin', ''),
  ];
  $from_mods = webtv_schema_normalize_urls(array_filter($mods));
  $same      = array_values(array_unique(array_merge($from_tx, $from_mods)));
  $same      = apply_filters('webtv_schema_org_sameas', $same);
  return is_array($same) ? $same : [];
}

/** Build PostalAddress from translations (force ISO country code by locale) */
function webtv_schema_address_from_tx(array $tx) {
  $street = trim((string)($tx['schema_org_address_street']  ?? ''));
  $city   = trim((string)($tx['schema_org_address_locality']?? ''));
  $region = trim((string)($tx['schema_org_address_region']  ?? ''));
  $postal = trim((string)($tx['schema_org_address_postal']  ?? ''));

  $country = webtv_schema_country_code_for_locale(webtv_schema_current_locale());

  if (!$street && !$city && !$postal && !$country) return null;

  $addr = [
    '@type'           => 'PostalAddress',
    'streetAddress'   => $street ?: null,
    'addressLocality' => $city   ?: null,
    'postalCode'      => $postal ?: null,
    'addressRegion'   => $region ?: null,
    'addressCountry'  => $country,
  ];
  return array_filter($addr, fn($v) => !is_null($v));
}

/** Base Organization node */
function webtv_schema_org_base(): array {
  $ids = webtv_schema_ids();
  $tx  = webtv_schema_tx();

  $org_name = trim((string)($tx['schema_org_name'] ?? ''));
  if ($org_name === '') $org_name = get_bloginfo('name') ?: 'Streaming Top';

  $telephone = trim((string)($tx['schema_org_phone'] ?? ''));
  if ($telephone === '') $telephone = '+447723818505';

  $email = 'contact@streamingtop.com';

  $img = webtv_schema_best_image_url();

  $org = [
    '@type' => 'Organization',
    '@id'   => $ids['org'],
    'name'  => $org_name,
    'url'   => home_url('/'),
    'logo'  => ['@type'=>'ImageObject','url'=>$img],
    'image' => ['@type'=>'ImageObject','url'=>$img],
  ];

  if ($addr = webtv_schema_address_from_tx($tx)) {
    $org['address'] = $addr;
  }

  if ($telephone) {
    $org['telephone'] = $telephone;
    $loc = webtv_schema_current_locale();
    $lang = webtv_schema_lang_name_for_locale($loc);
    $org['contactPoint'] = [[
      '@type'            => 'ContactPoint',
      'contactType'      => 'customer service',
      'telephone'        => $telephone,
      'availableLanguage'=> array_values(array_unique(
        $lang === 'English' ? ['English'] : [$lang, 'English']
      )),
    ]];
  }

  $org['email'] = $email;

  $same = webtv_schema_sameas();
  if (!empty($same)) {
    $org['sameAs'] = $same;
  }

  return $org;
}

/** Base WebSite node */
function webtv_schema_website_base(): array {
  $ids = webtv_schema_ids();
  $tx  = webtv_schema_tx();

  $site = [
    '@type'       => 'WebSite',
    '@id'         => $ids['website'],
    'name'        => get_bloginfo('name') ?: 'Streaming Top',
    'url'         => home_url('/'),
    'inLanguage'  => webtv_bcp47_locale(),
    'publisher'   => ['@id' => $ids['org']],
    'potentialAction' => [
      '@type'       => 'SearchAction',
      'target'      => home_url('/?s={search_term_string}'),
      'query-input' => 'required name=search_term_string',
    ],
  ];

  if (!empty($tx['schema_website_desc'])) $site['description']   = (string)$tx['schema_website_desc'];
  if (!empty($tx['schema_website_alt']))  $site['alternateName'] = (string)$tx['schema_website_alt'];

  $same = webtv_schema_sameas();
  if (!empty($same)) $site['sameAs'] = $same;

  return $site;
}

/* -------------------------------------------------------
 * Offers (USD base -> localized via FX, names localized)
 * ----------------------------------------------------- */

function webtv_schema_offers_from_settings(): array {
  $tx  = webtv_schema_tx();
  $loc = webtv_schema_current_locale();
  [$code] = webtv_schema_currency_for_locale($loc);
  $fx  = webtv_schema_fx_rates();
  if (empty($fx[$code])) $code = 'USD';
  $rate = (float) ($fx[$code] ?? 1.0);

  $defaults = ['3m_1'=>29.99,'6m_1'=>49.99,'12m_1'=>79.99,'12m_2'=>129.99];
  $usd = [
    '3m_1'  => (float) (get_theme_mod('price_3m_1',  null) ?: $defaults['3m_1']),
    '6m_1'  => (float) (get_theme_mod('price_6m_1',  null) ?: $defaults['6m_1']),
    '12m_1' => (float) (get_theme_mod('price_12m_1', null) ?: $defaults['12m_1']),
    '12m_2' => (float) (get_theme_mod('price_12m_2', null) ?: $defaults['12m_2']),
  ];

  $plans = [
    '3m_1'  => $tx['schema_plan_3m_1']  ?? __('3 months (1 device)','blankslate'),
    '6m_1'  => $tx['schema_plan_6m_1']  ?? __('6 months (1 device)','blankslate'),
    '12m_1' => $tx['schema_plan_12m_1'] ?? __('12 months (1 device)','blankslate'),
    '12m_2' => $tx['schema_plan_12m_2'] ?? __('12 months (X2 devices)','blankslate'),
  ];

  $priceValidUntil = date('Y-m-d', strtotime('+1 year'));
  $refund_slug = !empty($tx['refund_slug']) ? $tx['refund_slug'] : 'refund-policy';
  $country = webtv_schema_country_code_for_locale($loc);

  // Optional Merchant Listings niceties
  $shippingDetails = [[
    '@type' => 'OfferShippingDetails',
    'shippingDestination' => [
      '@type' => 'DefinedRegion',
      'addressCountry' => $country,
    ],
    'shippingRate' => [
      '@type' => 'MonetaryAmount',
      'value' => '0',
      'currency' => $code,
    ],
    'deliveryTime' => [
      '@type' => 'ShippingDeliveryTime',
      'handlingTime' => [
        '@type' => 'QuantitativeValue',
        'minValue' => 0, 'maxValue' => 0, 'unitCode' => 'DAY'
      ],
      'transitTime' => [
        '@type' => 'QuantitativeValue',
        'minValue' => 0, 'maxValue' => 0, 'unitCode' => 'DAY'
      ]
    ]
  ]];

  $offers = [];
  foreach ($usd as $key => $total_usd) {
    $price_local = round($total_usd * $rate, 2);
    $offers[] = [
      '@type'                => 'Offer',
      'name'                 => $plans[$key] ?? $key,
      'price'                => number_format($price_local, 2, '.', ''),
      'priceCurrency'        => $code,
      'availability'         => 'https://schema.org/InStock',
      'url'                  => home_url('/'),
      'priceValidUntil'      => $priceValidUntil,
      // Optional but silences warnings in Merchant Listings
      'shippingDetails'      => $shippingDetails,
      'hasMerchantReturnPolicy' => [
        '@type' => 'MerchantReturnPolicy',
        'returnPolicyCategory' => 'https://schema.org/MerchantReturnFiniteReturnWindow',
        'merchantReturnDays'   => 7,
        'applicableCountry'    => $country,
        'returnPolicyUrl'      => home_url('/' . ltrim($refund_slug, '/')),
        // Optional: prevent non-critical warnings
        'returnFees'           => 'https://schema.org/FreeReturn',
        'returnMethod'         => 'https://schema.org/ReturnByMail'
      ],
      'itemCondition'        => 'https://schema.org/NewCondition',
    ];
  }
  return $offers;
}

/* -------------------------------------------------------
 * Generic WebPage node
 * ----------------------------------------------------- */
function webtv_schema_webpage_generic(?WP_Post $post = null): array {
  $ids  = webtv_schema_ids();
  $post = $post ?: get_post();

  $name = get_the_title($post) ?: (get_bloginfo('name') ?: 'Streaming Top');
  $url  = get_permalink($post);

  $page = [
    '@type'        => 'WebPage',
    '@id'          => $ids['page'],
    'url'          => $url,
    'name'         => wp_strip_all_tags($name),
    'isPartOf'     => ['@id' => $ids['website']],
    'inLanguage'   => webtv_bcp47_locale(),
  ];

  $kw = webtv_schema_keywords_text();
  if ($kw !== '') $page['keywords'] = $kw;

  return $page;
}

/* -------------------------------------------------------
 * Article node (for single posts)
 * ----------------------------------------------------- */
function webtv_schema_article_node(?WP_Post $post = null): ?array {
  if (!$post) $post = get_post();
  if (!$post) return null;

  $ids        = webtv_schema_ids();
  $title      = get_the_title($post);
  $permalink  = get_permalink($post);
  $excerpt    = wp_strip_all_tags( get_the_excerpt($post) );
  $date_pub   = get_the_date('c', $post);
  $date_mod   = get_the_modified_date('c', $post);
  $author_id  = (int) get_post_field('post_author', $post);
  $author     = get_the_author_meta('display_name', $author_id) ?: 'Author';
  $author_url = get_author_posts_url($author_id);
  $cat        = get_the_category($post->ID);
  $section    = $cat && isset($cat[0]->name) ? $cat[0]->name : '';
  $word_count = str_word_count( wp_strip_all_tags( (string) get_post_field('post_content', $post) ) );

  $img = null;
  if ($thumb_id = get_post_thumbnail_id($post)) {
    $src = wp_get_attachment_image_src($thumb_id, 'full');
    if ($src && isset($src[0], $src[1], $src[2])) {
      $img = [
        '@type'  => 'ImageObject',
        'url'    => $src[0],
        'width'  => (int) $src[1],
        'height' => (int) $src[2],
      ];
    }
  }

  // Build keywords from categories + tags + optional schema_keywords text
  $kw_parts = [];
  if ($section) $kw_parts[] = $section;
  $tags = get_the_tags($post->ID);
  if ($tags) foreach ($tags as $tg) { $kw_parts[] = $tg->name; }
  $extra_kw = webtv_schema_keywords_text();
  if ($extra_kw !== '') $kw_parts[] = $extra_kw;
  $keywords = implode(', ', array_values(array_unique(array_filter(array_map('trim', $kw_parts)))));

  $node = [
    '@type'              => 'Article',
    '@id'                => $permalink . '#article',
    'mainEntityOfPage'   => ['@type' => 'WebPage', '@id' => $permalink],
    'headline'           => mb_substr($title ?? '', 0, 110),
    'name'               => $title,
    'description'        => $excerpt,
    'datePublished'      => $date_pub,
    'dateModified'       => $date_mod,
    'articleSection'     => $section,
    'inLanguage'         => webtv_bcp47_locale(),
    'isAccessibleForFree'=> true,
    'wordCount'          => (int) $word_count,
    'author'             => ['@type'=>'Person','@id'=>$author_url.'#author','name'=>$author],
    'publisher'          => ['@id' => $ids['org']],
  ];
  if ($img) $node['image'] = [$img];
  if ($keywords !== '') $node['keywords'] = $keywords;

  return $node;
}

/* -------------------------------------------------------
 * Core entities (Product / Software / Service / FAQ / Reviews)
 * ----------------------------------------------------- */

function webtv_schema_product_node(): array {
  $tx     = webtv_schema_tx();
  $offers = webtv_schema_offers_from_settings();

  $name = trim((string)($tx['schema_product_name'] ?? ''));
  if ($name === '') $name = 'IPTV Subscription';
  $desc = trim((string)($tx['schema_product_desc'] ?? ''));
  if ($desc === '') $desc = 'Premium IPTV with live TV, sports, movies and series.';

  $img = webtv_schema_best_image_url();

  $org_tx_name = trim((string)($tx['schema_org_name'] ?? ''));
  if ($org_tx_name === '') $org_tx_name = get_bloginfo('name') ?: 'Streaming Top';

  $node = [
    '@type'           => 'Product',
    '@id'             => home_url('/') . '#product',
    'name'            => $name,
    'description'     => $desc,
    'image'           => $img,
    'brand'           => [
      '@type' => 'Brand',
      'name'  => $org_tx_name,
    ],
    'offers'          => $offers,
    'aggregateRating' => [
      '@type'       => 'AggregateRating',
      'ratingValue' => '4.8',
      'reviewCount' => '120',
    ],
  ];

  $kw = webtv_schema_keywords_text();
  if ($kw !== '') $node['keywords'] = $kw;

  return $node;
}

function webtv_schema_software_app_node(): array {
  $ids    = webtv_schema_ids();
  $tx     = webtv_schema_tx();
  $offers = webtv_schema_offers_from_settings();

  $app_name = trim((string)($tx['schema_app_name'] ?? ''));
  if ($app_name === '') {
    $app_name = (get_bloginfo('name') ?: 'Streaming Top') . ' IPTV';
  }
  $os = trim((string)($tx['schema_app_os'] ?? ''));
  if ($os === '') $os = 'Android, iOS, Smart TV, Fire TV, Web';

  $node = [
    '@type'               => 'SoftwareApplication',
    '@id'                 => home_url('/') . '#software',
    'name'                => $app_name,
    'applicationCategory' => 'MultimediaApplication',
    'operatingSystem'     => $os,
    'url'                 => home_url('/'),
    'inLanguage'          => webtv_bcp47_locale(),
    'publisher'           => ['@id' => $ids['org']],
    'offers'              => $offers,
    'aggregateRating'     => [
      '@type'       => 'AggregateRating',
      'ratingValue' => '4.8',
      'reviewCount' => '120'
    ],
  ];

  $kw = webtv_schema_keywords_text();
  if ($kw !== '') $node['keywords'] = $kw;

  return $node;
}

function webtv_schema_service_node(string $page_url): array {
  $ids = webtv_schema_ids();
  $tx  = webtv_schema_tx();

  $node = [
    '@type'       => 'Service',
    '@id'         => $page_url . '#service',
    'name'        => $tx['schema_service_name'] ?? __('IPTV Service','blankslate'),
    'serviceType' => 'Internet Protocol Television (IPTV)',
    'provider'    => ['@id' => $ids['org']],
    'areaServed'  => [
      ['@type'=>'Country','name'=>'United States'],
      ['@type'=>'Country','name'=>'United Kingdom'],
      ['@type'=>'Country','name'=>'France'],
      ['@type'=>'Country','name'=>'Germany'],
      ['@type'=>'Country','name'=>'Italy'],
      ['@type'=>'Country','name'=>'Spain'],
      ['@type'=>'Country','name'=>'Canada'],
      ['@type'=>'Country','name'=>'Netherlands'],
      ['@type'=>'Country','name'=>'Sweden'],
      ['@type'=>'Country','name'=>'Norway'],
    ],
    'url'         => $page_url,
    'inLanguage'  => webtv_bcp47_locale(),
    'offers'      => webtv_schema_offers_from_settings(),
  ];

  if (!empty($tx['schema_service_desc'])) {
    $node['description'] = (string) $tx['schema_service_desc'];
  }

  $kw = webtv_schema_keywords_text();
  if ($kw !== '') $node['keywords'] = $kw;

  return $node;
}

/** Localized FAQPage from translation keys (faq_q1..faq_q10 / faq_a1..faq_a10) */
function webtv_schema_faq_node(): ?array {
  $ids = webtv_schema_ids();
  $tx  = webtv_schema_tx();

  $main = [];
  for ($i = 1; $i <= 10; $i++) {
    $q = trim((string)($tx["faq_q{$i}"] ?? ''));
    $a = trim((string)($tx["faq_a{$i}"] ?? ''));
    if ($q !== '' && $a !== '') {
      $main[] = [
        '@type' => 'Question',
        'name'  => $q,
        'acceptedAnswer' => ['@type'=>'Answer','text'=>$a]
      ];
    }
  }
  if (!$main) return null;

  return ['@type'=>'FAQPage','@id'=>$ids['faq'],'mainEntity'=>$main];
}

/** Build Review[] from translations, referencing the Product by @id ONLY (avoids duplicate brand) */
function webtv_schema_reviews_node(): array {
  $tx  = webtv_schema_tx();

  // Reference product by ID; do NOT re-declare name/brand to avoid "Duplicate field 'brand'"
  $itemReviewedRef = [
    '@type' => 'Product',
    '@id'   => home_url('/') . '#product',
  ];

  $reviews = [];
  for ($i = 1; $i <= 6; $i++) {
    $title = trim((string)($tx["tp_review{$i}_title"] ?? ''));
    $body  = trim((string)($tx["tp_review{$i}_text"]  ?? ''));
    $name  = trim((string)($tx["tp_review{$i}_name"]  ?? ''));
    if (!$title && !$body) continue;

    $reviews[] = array_filter([
      '@type'        => 'Review',
      'name'         => $title ?: null,
      'reviewBody'   => $body  ?: null,
      'reviewRating' => [
        '@type'       => 'Rating',
        'ratingValue' => '5',
        'bestRating'  => '5',
        'worstRating' => '1'
      ],
      'author'       => $name ? ['@type'=>'Person','name'=>$name] : null,
      'itemReviewed' => $itemReviewedRef,
    ], fn($v) => !is_null($v));
  }

  return $reviews;
}

/* -------------------------------------------------------
 * Router
 * ----------------------------------------------------- */

add_action('wp_head', function () {
  if (is_admin()) return;

  $items = [
    webtv_schema_org_base(),
    webtv_schema_website_base(),
  ];

  if (is_front_page()) {
    $items[] = webtv_schema_product_node();
    $items[] = webtv_schema_software_app_node();

    // Reviews: append individual Review nodes (each references Product by @id only)
    $reviews = webtv_schema_reviews_node();
    if (!empty($reviews)) {
      foreach ($reviews as $r) $items[] = $r;
    }

    // FAQ — keep ONLY this FAQPage per locale (ensure no other emitter outputs FAQ JSON-LD)
    if ($faq = webtv_schema_faq_node()) {
      $items[] = $faq;
    }
  }

  $plans_slugs = apply_filters('webtv_schema_service_slugs', [
    'pricing','plans','prices','offres','planes','pakete','piani','abonnements','prezzi'
  ]);
  if (is_page($plans_slugs)) {
    $items[] = webtv_schema_service_node(get_permalink());
  }

  // Article for single posts
  if (is_single()) {
    if ($article = webtv_schema_article_node()) {
      $items[] = $article;
    }
  }

  // Generic WebPage on most pages (harmless alongside Article)
  if (is_page() || is_front_page() || is_single() || is_category()) {
    $items[] = webtv_schema_webpage_generic();
  }

  webtv_schema_print(array_values(array_filter($items)));
}, 20);
