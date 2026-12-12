<?php
/**
 * Plugin Name: Workshop CRM
 * Description: Leads, quotes and invoices for a small workshop. Quote requests become leads; a lead becomes a quote (built with a pricing calculator), a quote becomes an invoice, an invoice is marked paid. Calculators are pluggable: laser and 3D printing are built in, others can be dropped into wp-content/workshop-crm-calculators/.
 * Version:           0.2.4
 * Author: Nicolas de Cosson
 * License: GPL-2.0-or-later
 * Requires PHP: 8.0
 */

defined( 'ABSPATH' ) || exit;

const WCRM_VERSION = '0.2.4';
define( 'WCRM_DIR', plugin_dir_path( __FILE__ ) );
define( 'WCRM_URL', plugin_dir_url( __FILE__ ) );

require_once WCRM_DIR . 'includes/pricing.php';      // Pure price maths (no WordPress), tested on its own.
require_once WCRM_DIR . 'includes/calculators.php';  // Calculator base class, built-ins, registry.
require_once WCRM_DIR . 'includes/settings.php';     // Business details, taxes, pricing rules, rate cards.
require_once WCRM_DIR . 'includes/records.php';      // Clients, leads, quotes, invoices (post types + meta).
require_once WCRM_DIR . 'includes/leads.php';        // wcrm_capture_lead() for contact forms, private files.
require_once WCRM_DIR . 'includes/documents.php';    // Quote/invoice rendering, print view, email, Gmail link.
require_once WCRM_DIR . 'includes/mail.php';         // DKIM signing so mail passes DMARC on shared hosting.
require_once WCRM_DIR . 'includes/admin.php';        // Menu, dashboard, edit screens, actions.
