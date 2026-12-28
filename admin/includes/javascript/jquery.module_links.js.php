<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2026 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

$module_link_pages = array_intersect_key(admin_action_rule_pages(), array('modules' => true, 'module_export' => true));
?>
<script>
  // modules bring their buttons as plain links: an action that is not read-only is sent as POST with the form token
  $(document).on('click', '.modulbox a[href]', function(e) {
    var pages = <?php echo json_encode($module_link_pages); ?>;
    var pos = this.pathname.lastIndexOf('/') + 1;
    var page = this.pathname.substring(pos).replace(/\.php$/, '');
    var action = /[?&]action=([^&]+)/.exec(this.search);

    if (!e.isDefaultPrevented()
        && action
        && pages.hasOwnProperty(page)
        && this.pathname.substring(0, pos) == window.location.pathname.substring(0, window.location.pathname.lastIndexOf('/') + 1)
        && $.inArray(decodeURIComponent(action[1]), pages[page].action) < 0
        )
    {
      return postLink(this, e);
    }
  });
</script>
