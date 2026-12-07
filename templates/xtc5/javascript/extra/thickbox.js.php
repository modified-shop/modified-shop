<script type="text/javascript">
  /* The link caption is text. Escape it before Thickbox builds its markup. */
  $(function() {
    if (typeof window.tb_show === 'function') {
      var tb_show_markup = window.tb_show;
      window.tb_show = function(caption, url, imageGroup) {
        if (typeof caption === 'string') {
          caption = caption.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/'/g, '&#39;');
        }
        return tb_show_markup(caption, url, imageGroup);
      };
    }
  });
</script>
