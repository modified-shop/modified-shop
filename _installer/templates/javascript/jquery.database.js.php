<?php
/* -----------------------------------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2013 [www.modified-shop.org]
   -----------------------------------------------------------------------------------------
   Released under the GNU General Public License
   ---------------------------------------------------------------------------------------*/

?>
<script type="text/javascript">
var ajax_type = 'POST';
var dataStr = '';
ajaxCall(dataStr);

function ajaxCall(dataStr) {
  if (debug) console.log('dataStr: ' + dataStr);
  if (debug) console.log('url:' + decodeEntities(ajax_url));

  jQuery.ajax({
    url: decodeEntities(ajax_url),
    type: ajax_type,
    timeout: 300000,
    dataType: 'json',
    data : dataStr,
    error: function(xhr, status, error) {
      alert(xhr.responseText);
    },
    success: function(data){
      JStoPHPResponse(data);
    }
  });
}

function JStoPHPResponse(data) {
  var response = data ;
  if (debug) console.log('response:' + $.param(response));
  
  // a run that cannot go on: its message and the way back
  if ('error' in response) {
    var progress = {
      info_wait: $('#info_wait').html(),
      info_text: $('#info_text').html(),
      process_info_wait: $('#process_info_wait').html(),
      button_back: $('#button_back').html(),
      processing_bar: $('.processing_bar').is(':visible')
    };
    $('#info_wait').html('&nbsp;');
    $('#info_text').html(response.error);
    $('#process_info_wait').html('&nbsp;');
    if (typeof button_back !== 'undefined') {
      $('#button_back').html(button_back);
    }
    $('.processing_bar').hide();
    if (response.retry === true) {
      $('<button type="button"></button>')
        .text('<?php echo BUTTON_SQL_UPDATE_RETRY; ?>')
        .one('click', function() {
          // the retried statement runs: back to the progress view of the update
          $('#info_wait').html(progress.info_wait);
          $('#info_text').html(progress.info_text);
          $('#process_info_wait').html(progress.process_info_wait);
          $('#button_back').html(progress.button_back);
          $('.processing_bar').toggle(progress.processing_bar);
          ajaxCall('');
        })
        .appendTo('#info_text');
    }
    return;
  }
  
  var data_ok = '';
  
  if ('nr' in response && response.nr != '' && response.nr != 'undefined') {
    data_ok += '<div>' + '<?php echo constant("TEXT_INFO_".strtoupper($process)); ?>' + (response.nr) + '<?php echo TEXT_INFO_FROM;?>' + (response.num_tables) + '</div>';
  }
  if ('actual_table' in response && response.actual_table != '' && response.actual_table != 'undefined') {
    data_ok += '<div>' + '<?php echo TEXT_INFO_LAST; ?>' + response.actual_table + '</div>';
  }
  data_ok += '<div>' + '<?php echo TEXT_INFO_CALLS; ?>' + response.aufruf + '</div>';
  if (response.anzahl_zeilen !== undefined) data_ok += '<div>' + '<?php echo TEXT_INFO_ROWS; ?>' + response.anzahl_zeilen + '</div>';
  data_ok += '<div>' + '<?php echo TEXT_INFO_TIME; ?>' +  response.time  + '</div>';
  
  $('#data_ok').html(data_ok);
  
  if ('nr' in response) {
    updateProgressBar(response.num_tables,response.nr,'backup');
  }
  
  var maxReloadsText = '';
  if (response.aufruf > maxReloads) {
    response.nr = response.num_tables;
    maxReloadsText = '<span>' + '<?php echo TEXT_INFO_MAX_RELOADS; ?>' + maxReloads + '</span>';
  }

  if (('nr' in response && response.nr < response.num_tables)
      || ('fileEOF' in response && response.fileEOF != 1)
      )
  {
     var dataStrNew = $.param(response);
     if (debug) console.log('$.param:' + dataStrNew); 
     ajaxCall(dataStrNew);
  } else if (typeof continue_url !== 'undefined') {
    installerGo(decodeEntities(continue_url));
  } else {
    var infoText = '<?php echo constant("TEXT_INFO_DO_".strtoupper($process)."_OK");?>';
    var infoWait = '<?php echo constant("TEXT_INFO_FINISH");?>';
    // failed statements that older update files allow replace the plain success message
    if ('notice' in response) infoText = response.notice;
    if (maxReloadsText != '') infoText = maxReloadsText;
    $('#info_wait').html('&nbsp;');
    $('#info_text').html(infoText);
    $('#process_info_wait').html(infoWait);
    $('#button_back').html(button_back);
    $('.processing_bar').hide();
    $('.process_wrapper').show();
    $('#backup_precents').show();
  }
}

function updateProgressBar(total,counter,type) {
  precent = (counter *100/total).toFixed(0); //+ '%';
  $('#'+ type + '_process').css('width',precent + '%');
  $('#'+ type + '_precents').html(precent + '%');
 
  if (debug) console.log('precent:' + precent); 
  if (debug) console.log('type:' + type);
}

function decodeEntities(encodedString) {
  var textArea = document.createElement('textarea');
  textArea.innerHTML = encodedString;
  return textArea.value;
}
</script>
