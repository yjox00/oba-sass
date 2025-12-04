<?php
if (!defined('ABSPATH')) exit;

/**
 * When a menu link is just "#foo", rewrite it to home_url('/#foo')
 * so it always points to the homepage section, not the current page.
 */
add_filter('nav_menu_link_attributes', function($atts, $item){
  if (!empty($atts['href'])) {
    $href = trim((string)$atts['href']);
    if ($href !== '' && $href[0] === '#' && strpos($href, ' ') === false) {
      $anchor = strtolower(preg_replace('~[^a-z0-9\-_]+~i', '-', ltrim($href, '#/')));
      $atts['href'] = home_url('/') . '#' . $anchor;
    }
  }
  return $atts;
}, 10, 2);

/** Helper: are we really on the homepage (front page)? */
function webtv_is_really_home(): bool {
  if (is_front_page()) return true;                   // static front page or default blog home
  // Allow a custom home template to count as "home" too (optional)
  if (is_singular('page')) {
    $tpl = get_page_template_slug(get_queried_object_id());
    if ($tpl && basename($tpl) === 'page-home.php') return true;
  }
  return false;
}

/**
 * Strip ALL "current*" flags/classes for hash menu items when we're NOT on Home.
 * Also remove those flags from their ancestors (so parents don't stay highlighted).
 */
add_filter('wp_nav_menu_objects', function($items, $args){
  if (webtv_is_really_home()) return $items; // keep normal behavior on home

  // 1) Find any hash items and pre-clean them (object flags + classes)
  $hash_ids = [];
  foreach ($items as $it) {
    $url = isset($it->url) ? (string)$it->url : '';
    if ($url && strpos($url, '#') !== false) {
      $hash_ids[(int)$it->ID] = true;

      // kill "current" booleans on the item itself
      $it->current               = false;
      $it->current_item_parent   = false;
      $it->current_item_ancestor = false;

      // scrub current* classes
      $it->classes = array_values(array_filter((array)$it->classes, function($c){
        return !preg_match('~^current(_|-).*~i', (string)$c);
      }));

      // tag for optional styling
      $it->classes[] = 'is-hash-link';
    }
  }

  if (!$hash_ids) return $items;

  // 2) Walk up the tree and scrub ancestors of any hash items (so parents don't stay active)
  // Build a quick parent map: child ID -> parent ID
  $parent = [];
  foreach ($items as $it) {
    $parent[(int)$it->ID] = (int)($it->menu_item_parent ?: 0);
  }

  // For each hash item, climb up and cleanse each ancestor
  $to_clean = [];
  foreach (array_keys($hash_ids) as $id) {
    $p = $parent[$id] ?? 0;
    while ($p) { $to_clean[$p] = true; $p = $parent[$p] ?? 0; }
  }

  if ($to_clean) {
    foreach ($items as $it) {
      if (!isset($to_clean[(int)$it->ID])) continue;

      $it->current               = false;
      $it->current_item_parent   = false;
      $it->current_item_ancestor = false;

      $it->classes = array_values(array_filter((array)$it->classes, function($c){
        return !preg_match('~^current(_|-).*~i', (string)$c);
      }));
    }
  }

  return $items;
}, 10, 2);

/**
 * Belt & suspenders: remove any leftover "current*" classes on hash items
 * and block aria-current when not on Home.
 */
add_filter('nav_menu_css_class', function($classes, $item){
  if (webtv_is_really_home()) return $classes;

  $url = isset($item->url) ? (string)$item->url : '';
  if ($url && strpos($url, '#') !== false) {
    $classes = array_values(array_filter((array)$classes, function($c){
      return !preg_match('~^current(_|-).*~i', (string)$c);
    }));
    $classes[] = 'is-hash-link';
  }
  return $classes;
}, 10, 2);

add_filter('nav_menu_link_attributes', function($atts, $item){
  if (!webtv_is_really_home()) {
    $url = isset($item->url) ? (string)$item->url : '';
    if ($url && strpos($url, '#') !== false) {
      unset($atts['aria-current']);
    }
  }
  return $atts;
}, 10, 2);
