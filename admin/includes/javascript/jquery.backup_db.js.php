<?php 
  /* --------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2013 [www.modified-shop.org]
   --------------------------------------------------------------
   based on:
   (c) 2011 (c) by  web28 - www.rpa-com.de

   Released under the GNU General Public License
   --------------------------------------------------------------*/

  defined( '_VALID_XTC' ) or die( 'Direct Access to this location is not allowed.' );
?>

<script>
  var debug = false;
  var ajax_url = "backup_db.php?ajax=1&action=readdb";
  var ajax_type = 'POST';
  // every step carries the token of this backup, it stays the same until the backup ends
  var backup_token = <?php echo json_encode(isset($_SESSION['dump']['admin_token']) ? $_SESSION['dump']['admin_token'] : ''); ?>;
  var dataStr = '';
  
  var maxReloads = <?php echo MAX_RELOADS;?>;
  
  ajaxCall(dataStr);
  
  function ajaxCall(dataStr) {
    if (debug) console.log('dataStr: ' + dataStr);
    if (debug) console.log('url:' + ajax_url);

    jQuery.ajax({
      url: ajax_url,
      type: ajax_type,
      timeout: 300000, //Set a timeout (in milliseconds) for the request. 
      dataType: 'json',
      data : dataStr + '&backup_token=' + encodeURIComponent(backup_token),
      error: function(xhr, status, error) {
        $('#info_wait').html('&nbsp;');
        $('#info_text').html(<?php echo json_encode(ERROR_DATABASE_SAVED); ?>);
        $('#button_back').html('<a href="backup.php" class="button"><?php echo BUTTON_BACK;?></a>');
        alert(xhr.responseText);
      },
      success: function(data){
        JStoPHPResponse(data);
      }
    })
  }
  
  function JStoPHPResponse(data) {
    var response = data ;
    if (debug) console.log('response:' + $.param(response));
    
    var data_ok = '<div><b>' + 'Tabellen gesichert: ' + (response.nr) + ' von ' + (response.num_tables) + '</b></div>';
    data_ok += '<div><b>' + '<br />Zuletzt bearbeitet: ' + response.actual_table + '</b></div>';
    data_ok += '<div><b>' + '<br />Seitenaufrufe: ' + response.aufruf + '</b></div>';
    data_ok += '<div><b>' + '<br />Anzahl Zeilen: ' + response.anzahl_zeilen + '</b></div>';
    data_ok += '<div><b>' + '<br />Scriptlaufzeit: ' +  response.time  + '</b></div>';
    
    $('#data_ok').html(data_ok);
    
    updateProgressBar(response.num_tables,response.nr,'backup');
    
    var maxReloadsText = '';
    if (response.aufruf > maxReloads) {
      response.nr = response.num_tables;
      maxReloadsText = '<span>' + "<?php echo TEXT_MAX_RELOADS;?>" + maxReloads + '</span>';
    }

    if (response.nr < response.num_tables) {
       var dataStrNew = $.param(response) //jquery build http query string
       if (debug) console.log('$.param:' + dataStrNew); 
       ajaxCall(dataStrNew);
    } else {
      $('#info_wait').html('&nbsp;');
      
      var infoText = '<?php echo TEXT_INFO_DO_BACKUP_OK;?>';
      if (maxReloadsText != '') infoText = maxReloadsText;
      $('#info_text').html(infoText);
    
      var file = response.file;
      if ("dir" in response) {
        file = response.dir;
      }
      var button_back = '<a href="backup.php?file=' + file + '" class="button"><?php echo BUTTON_BACK;?></a>';
      $('#button_back').html(button_back);
      
    }
  }
  
  function updateProgressBar(total,counter,type) {
    precent = (counter *100/total).toFixed(0);
    $('#'+ type + '_process').css('width',precent + '%');
    $('#'+ type + '_precents').html(precent + '%');
   
    if (debug) console.log('precent:' + precent); 
    if (debug) console.log('type:' + type);
  }
</script>
