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
  // a link to another shop keeps its address, also when that shop uses the same folder
  var module_link_origins = $.map(<?php echo json_encode(array(HTTP_SERVER, HTTPS_SERVER)); ?>, function(server) {
    return $('<a></a>').attr('href', server).prop('origin');
  }).concat(window.location.origin);

  // modules bring their buttons as plain links: an action that is not read-only is sent as POST with the form token
  $(document).on('click', '.modulbox a[href]', function(e) {
    var pages = <?php echo json_encode($module_link_pages); ?>;
    var pos = this.pathname.lastIndexOf('/') + 1;
    var page = this.pathname.substring(pos).replace(/\.php$/, '');
    var search = this.search;
    var write = false;
    var param = function(key) {
      var value = new RegExp('[?&]' + key + '=([^&]+)').exec(search);
      return value ? decodeURIComponent(value[1]) : '';
    };

    if (!e.isDefaultPrevented()
        && $.inArray(this.origin, module_link_origins) >= 0
        && pages.hasOwnProperty(page)
        && this.pathname.substring(0, pos) == window.location.pathname.substring(0, window.location.pathname.lastIndexOf('/') + 1)
        )
    {
      $.each(pages[page], function(key, values) {
        if (param(key) != '' && $.inArray(param(key), values) < 0) {
          write = true;
        }
      });
      // save belongs to the settings form, without its fields it would clear the multi checkboxes
      if (write && param('action') != 'save') {
        return postLink(this, e);
      }
    }
  });
</script>
