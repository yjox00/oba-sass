<?php
if (!defined('ABSPATH')) exit;

/** Load in a safe order */
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/class-sub-settings.php';
require_once __DIR__ . '/class-sub-validator.php';
require_once __DIR__ . '/class-sub-mailer.php';
require_once __DIR__ . '/class-sub-telegram.php';
require_once __DIR__ . '/class-sub-store.php';
require_once __DIR__ . '/class-sub-router.php';
require_once __DIR__ . '/customizer.php';
require_once __DIR__ . '/ajax.php';
