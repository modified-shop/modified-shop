<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2026 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

  // redirect notices of the customers_auth module while a strong method must be set up, texts contain HTML entities
  defined('CUSTOMERS_AUTH_SETUP_REQUIRED') OR define('CUSTOMERS_AUTH_SETUP_REQUIRED', 'F&uuml;r Ihr Konto ist ein zus&auml;tzlicher Schutz vorgeschrieben. Richten Sie zuerst eine Authenticator-App oder einen Passkey ein und sichern Sie Ihre Wiederherstellungscodes. Bis dahin steht nur diese Seite zur Verf&uuml;gung.');
  defined('CUSTOMERS_AUTH_SETUP_GUEST_HINT') OR define('CUSTOMERS_AUTH_SETUP_GUEST_HINT', 'Sie k&ouml;nnen sich auch abmelden und Ihre Bestellung als Gast abschlie&szlig;en.');

  // redirect notice while the recovery session is open
  defined('CUSTOMERS_AUTH_RECOVERY_ACTIVE') OR define('CUSTOMERS_AUTH_RECOVERY_ACTIVE', 'Die Wiederherstellung Ihres Kontos l&auml;uft. Bis zum Abschluss steht nur diese Seite zur Verf&uuml;gung. Sie k&ouml;nnen die Wiederherstellung auch abbrechen und sich abmelden.');
