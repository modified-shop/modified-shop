<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   XT-Commerce - community made shopping
   http://www.xt-commerce.com

   Copyright (c) 2003 XT-Commerce
   -----------------------------------------------------------------------------------------
   based on:
   (c) 2000-2001 The Exchange Project  (earlier name of osCommerce)
   (c) 2002-2003 osCommerce(gv_queue.php,v 1.2.2.1 2003/04/27); www.oscommerce.com

   Released under the GNU General Public License
   -----------------------------------------------------------------------------------------
   Third Party contributions:

   Credit Class/Gift Vouchers/Discount Coupons (Version 5.10)
   http://www.oscommerce.com/community/contributions,282
   Copyright (c) Strider | Strider@oscworks.com
   Copyright (c  Nick Stanko of UkiDev.com, nick@ukidev.com
   Copyright (c) Andre ambidex@gmx.net
   Copyright (c) 2001,2002 Ian C Wilson http://www.phesis.org

   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/


define('HEADING_TITLE', 'Gutschein Freigabe Warteschlange');

define('TABLE_HEADING_CUSTOMERS', 'Kunden');
define('TABLE_HEADING_ORDERS_ID', 'Bestell-Nr.');
define('TABLE_HEADING_VOUCHER_VALUE', 'Gutscheinwert');
define('TABLE_HEADING_DATE_PURCHASED', 'Bestelldatum');
define('TABLE_HEADING_ACTION', 'Aktion');

define('TEXT_REDEEM_COUPON_MESSAGE_HEADER', 'Sie haben k&uuml;rzlich in unserem Online-Shop einen Gutschein bestellt, ' . "\n"
                                          . 'welcher aus Sicherheitsgr&uuml;nden nicht sofort freigeschaltet wurde.' . "\n"
                                          . 'Dieses Guthaben steht Ihnen nun zur Verf&uuml;gung. Sie k&ouml;nnen nun auch unseren Online Shop besuchen' . "\n"
                                          . 'und einen Teilbetrag Ihres Gutscheins per E-Mail an jemanden versenden' . "\n\n");

define('TEXT_REDEEM_COUPON_MESSAGE_AMOUNT', 'Der von Ihnen bestellte Gutschein hat einen Wert von %s' . "\n\n");

define('TEXT_REDEEM_COUPON_MESSAGE_BODY', '');
define('TEXT_REDEEM_COUPON_MESSAGE_FOOTER', '');
define('TEXT_REDEEM_COUPON_SUBJECT', 'Gutschein kaufen');
define('TEXT_INFO_DELETE_INTRO', 'Soll der Gutschein gel&ouml;scht werden?');
define('TEXT_INFO_REDEEM_INTRO', 'Soll der Gutschein eingel&ouml;st werden?');
define('ERROR_GV_QUEUE_RELEASE_FAILED', 'Das Guthaben f&uuml;r diesen Gutschein konnte nicht gebucht werden. Der Gutschein bleibt in der Warteschlange.');
define('ERROR_GV_QUEUE_RELEASE_UNKNOWN', 'Die Freigabe des Gutscheins aus Bestellung %s &uuml;ber %s (Eintrag %s in der Warteschlange) ist fehlgeschlagen. Der Stand ist unbekannt: Der Gutschein kann bereits als freigegeben markiert oder das Guthaben bereits gebucht sein. Bitte pr&uuml;fen Sie die Warteschlange und das Guthaben des Kunden, bevor Sie den Gutschein erneut freigeben.');
define('ERROR_GV_QUEUE_RELEASE_CHANGED', 'Der Gutschein aus Bestellung %s (Eintrag %s in der Warteschlange) hat sich w&auml;hrend der Freigabe ge&auml;ndert, zum Beispiel durch ein Storno der Bestellung. Diese Freigabe hat nichts gebucht. Bitte pr&uuml;fen Sie den Eintrag in der Warteschlange.');
define('ERROR_GV_QUEUE_RELEASE_MAIL', 'Die E-Mail an den Kunden zu diesem Gutschein konnte nicht erstellt werden. Der Gutschein bleibt in der Warteschlange. Bitte pr&uuml;fen Sie die E-Mail-Vorlage gift_accepted des Templates.');
?>