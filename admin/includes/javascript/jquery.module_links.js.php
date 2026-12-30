<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2026 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

defined('_VALID_XTC') or die('Direct Access to this location is not allowed.');

$module_link_pages = array_intersect_key(admin_action_rule_pages(), array('modules' => true, 'module_export' => true));
?>
<script>
  // modules bring their buttons as plain links: an action that is not read-only is sent as POST with the form token
  $(document).on('click', '.modulbox a[href]', function(e) {
    var pages = <?php echo json_encode($module_link_pages); ?>;
    var pos = this.pathname.lastIndexOf('/') + 1;
    var page = this.pathname.substring(pos).replace(/\.php$/, '');
    var search = this.search;
    var write = false;

    if (!e.isDefaultPrevented()
        && pages.hasOwnProperty(page)
        && this.pathname.substring(0, pos) == window.location.pathname.substring(0, window.location.pathname.lastIndexOf('/') + 1)
        )
    {
      $.each(pages[page], function(key, values) {
        var value = new RegExp('[?&]' + key + '=([^&]+)').exec(search);
        // save belongs to the settings form, without its fields it would clear the multi checkboxes
        if (value && value[1] != 'save' && $.inArray(decodeURIComponent(value[1]), values) < 0) {
          write = true;
        }
      });
      if (write) {
        return postLink(this, e);
      }
    }
  });
</script>
