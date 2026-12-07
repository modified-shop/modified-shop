<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2013 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

  if (((isset($_POST['paypalcartexpress_x']) 
        && isset($_POST['paypalcartexpress_y'])
        ) || isset($_POST['paypalcartexpress'])
      )
      && $_SESSION['cart']->show_total() > 0
      ) 
  {
    if ($_SESSION['cart']->has_stock_shortage()) {
      $_SESSION['any_out_of_stock'] = 1;
    }

    $_SESSION['allow_checkout'] = 'true';
    if ((STOCK_CHECK == 'true' || STOCK_CHECK_SPECIALS == 'true')
        && STOCK_ALLOW_CHECKOUT != 'true'
        && isset($_SESSION['any_out_of_stock']) && $_SESSION['any_out_of_stock'] == 1) {
      $_SESSION['allow_checkout'] = 'false';
    }

    if ($_SESSION['allow_checkout'] == 'true') {
      xtc_redirect(xtc_href_link(FILENAME_SHOPPING_CART, 'action=paypal_cart_checkout', 'SSL'));
    } else {
      xtc_redirect(xtc_href_link(FILENAME_SHOPPING_CART, '', 'NONSSL'));
    }
  } 
