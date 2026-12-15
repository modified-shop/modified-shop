<?php
/**
 * 888888ba                 dP  .88888.                    dP
 * 88    `8b                88 d8'   `88                   88
 * 88aaaa8P' .d8888b. .d888b88 88        .d8888b. .d8888b. 88  .dP  .d8888b.
 * 88   `8b. 88ooood8 88'  `88 88   YP88 88ooood8 88'  `"" 88888"   88'  `88
 * 88     88 88.  ... 88.  .88 Y8.   .88 88.  ... 88.  ... 88  `8b. 88.  .88
 * dP     dP `88888P' `88888P8  `88888'  `88888P' `88888P' dP   `YP `88888P'
 *
 *                          m a g n a l i s t e r
 *                                      boost your Online-Shop
 *
 * -----------------------------------------------------------------------------
 * $Id: prepare.php 674 2011-01-08 03:21:50Z MaW $
 *
 * (c) 2010 RedGecko GmbH -- http://www.redgecko.de
 *     Released under the MIT License (Expat)
 * -----------------------------------------------------------------------------
 */

defined('_VALID_XTC') or die('Direct Access to this location is not allowed.');

# return product details for each item in selection
# $blMultiView: Formular fuer mehrere Artikel - das braucht weder Beschreibungen noch Bilder.
# Die werden dann nicht geladen (bei tausenden Artikeln sonst sehr langsam).
function eBayGetSelection($blMultiView = false) {
    global $_MagnaSession;
    if ($blMultiView && (magnaContribVerify('EbayPrepareView_renderPrepareView', 1) !== false)) {
        # Der Hook in renderPrepareView() bekommt $data - er koennte Beschreibungen, Bilder oder
        # ItemSpecifics jedes Artikels lesen. Dann wie bisher alles laden.
        $blMultiView = false;
    }
    eBayRemoveDoublePrepareEntries(true);
    # Daten aus magnalister_ebay_properties (bereits frueher vorbereitet)
    $keytypeIsArtNr = (getDBConfigValue('general.keytype', '0') == 'artNr');
    $shortDescColumnExists =  MagnaDB::gi()->columnExistsInTable('products_short_description', TABLE_PRODUCTS_DESCRIPTION);
    $sPreparedDescriptionCols = $blMultiView
        ? ' \'\' AS Description, \'\' AS MobileDescription, '
        : ' Description, MobileDescription, ';
    $sShopDescriptionCol = $blMultiView
        ? ' \'\' AS description, '
        : ' pd.products_description AS description, ';
    # Die Mehrfach-Ansicht nutzt Attributes/ItemSpecifics nur vom letzten Artikel - die werden
    # unten fuer diesen einen nachgeladen.
    $sItemSpecificsColsFull  = ' Attributes, ItemSpecifics, ';
    $sItemSpecificsColsLight = ' \'\' AS Attributes, \'\' AS ItemSpecifics, ';
    $sItemSpecificsCols = $blMultiView ? $sItemSpecificsColsLight : $sItemSpecificsColsFull;
    $blBusinessPoliciesSet = geteBayBusinessPolicies();

    if ($keytypeIsArtNr) {
        $dbOldSelectionQuery = 'SELECT '
            .' p.products_id products_id, ep.products_model products_model, '
            .' Price, IF(0.0=Price, 0, 1) as priceFrozen, StrikePriceConf, '
            .' ms.mpID mpID, Title, Subtitle, '.$sPreparedDescriptionCols
            .' p.products_weight AS products_weight, '
            .' pd.products_name products_name, '.$sShopDescriptionCol
            .($shortDescColumnExists?' pd.products_short_description ':'\'\'').' AS shortdescription, '
            .'PictureURL, GalleryURL, ConditionID, ConditionDescriptors, ConditionDescription, '
            .' PrimaryCategory, SecondaryCategory, StoreCategory, StoreCategory2, '
            .$sItemSpecificsCols.' eBayPicturePackPurge, VariationDimensionForPictures, GalleryType, '
            .' ListingType, ListingDuration, PaymentMethods, ShippingDetails, SellerProfiles, DispatchTimeMax, ePID '
            .', mwst'
            .' FROM '.TABLE_MAGNA_EBAY_PROPERTIES .' ep, '.TABLE_MAGNA_SELECTION.' ms, '
            . TABLE_PRODUCTS .' p, ' . TABLE_PRODUCTS_DESCRIPTION .' pd '
            .' WHERE ep.products_model = p.products_model '
            .' AND ep.Verified <> \'EMPTY\' '
            .' AND p.products_id = ms.pID AND ep.mpID = ms.mpID '
            .' AND pd.products_id = p.products_id '
            .' AND pd.language_id = \''.getDBConfigValue('ebay.lang', $_MagnaSession['mpID']).'\' '
            .' AND selectionname=\'prepare\' '
            .' AND ms.mpID = \''.$_MagnaSession['mpID'].'\' '
            .' AND session_id=\''.session_id().'\'';
    } else {
        $dbOldSelectionQuery = 'SELECT '
            .' ep.products_id products_id, ep.products_model products_model, '
            .' Price, IF(0.0=Price, 0, 1) as priceFrozen, StrikePriceConf, '
            .' ms.mpID mpID, Title, Subtitle, '.$sPreparedDescriptionCols
            .' pd.products_name products_name, '.$sShopDescriptionCol
            .($shortDescColumnExists?' pd.products_short_description ':'\'\'').' AS shortdescription, '
            .' PictureURL, GalleryURL, ConditionID, ConditionDescriptors, ConditionDescription, '
            .' p.products_weight AS products_weight, '
            .' PrimaryCategory, SecondaryCategory, StoreCategory, StoreCategory2, '
            .$sItemSpecificsCols.' eBayPicturePackPurge, VariationDimensionForPictures, GalleryType, '
            .' ListingType, ListingDuration, PaymentMethods, ShippingDetails, SellerProfiles, DispatchTimeMax , ePID'
            .', mwst'
            .' FROM '.TABLE_MAGNA_EBAY_PROPERTIES .' ep, '.TABLE_MAGNA_SELECTION.' ms, '
            . TABLE_PRODUCTS_DESCRIPTION .' pd, '.TABLE_PRODUCTS.' p '
            .' WHERE p.products_id=pd.products_id and ep.products_id = ms.pID AND ep.mpID = ms.mpID  AND pd.products_id = ep.products_id '
            .' AND pd.language_id = \''.getDBConfigValue('ebay.lang', $_MagnaSession['mpID']).'\' '
            .' AND selectionname=\'prepare\' '
            .' AND ms.mpID = \''.$_MagnaSession['mpID'].'\' '
            .' AND session_id=\''.session_id().'\'';
    }
    $dbOldSelection = MagnaDB::gi()->fetchArray($dbOldSelectionQuery);
    if (empty($dbOldSelection) && !is_array($dbOldSelection)) {
        $dbOldSelection = array();
    }
    $oldProducts = array();
    $matchingSelection = array();
    foreach ($dbOldSelection as $nr => $row) {
	if (!empty($row['PrimaryCategory'])) {
	// use old data only if category filled; otherwise, it comes from Matching
	// and is almost empty
        	$oldProducts[] = MagnaDB::gi()->escape($keytypeIsArtNr ? $row['products_model'] : $row['products_id']);
	} else {
		$matchingSelection[] = $row;
		unset($dbOldSelection[$nr]);
	}
    }
    if (empty($oldProducts)) {
        $oldProductsList = "''";
    } else {
        $oldProductsList = '"'.implode('", "', $oldProducts).'"';
    }
    # Daten fuer magnalister_ebay_properties
    # die Namen schon fuer diese Tabelle
    # products_short_description nicht bei OsC, nur bei xtC, Gambio und Klonen
    $dbNewSelectionQuery = 'SELECT '
        .' p.products_id AS products_id, '
        .' p.products_model AS products_model, '
        .' p.products_price AS Price, '
        .' ms.mpID AS mpID, '
        .' pd.products_name AS products_name, ';
    if ($shortDescColumnExists) {
        $dbNewSelectionQuery .=
            ' pd.products_short_description AS shortdescription, ';
    } else {
        $dbNewSelectionQuery .=
            ' \'\' AS shortdescription, ';
    }
    $sDefaultSellerProfiles = $blBusinessPoliciesSet
        ?json_encode(array (
            'Payment'  => getDBConfigValue('ebay.default.paymentsellerprofile' , $_MagnaSession['mpID'], 0),
            'Shipping' => getDBConfigValue('ebay.default.shippingsellerprofile', $_MagnaSession['mpID'], 0),
            'Return'   => getDBConfigValue('ebay.default.returnsellerprofile'  , $_MagnaSession['mpID'], 0)
        ))
        :'';
    $dbNewSelectionQuery .=
        $sShopDescriptionCol
        .' p.products_image AS PictureURL, '
        .' p.products_weight AS products_weight, '
        .' \''.$sDefaultSellerProfiles.'\' AS SellerProfiles, '
        .' \''.getDBConfigValue('ebay.DispatchTimeMax', $_MagnaSession['mpID'], 30).'\' AS DispatchTimeMax '
        .' FROM '.TABLE_PRODUCTS.' p, '.TABLE_PRODUCTS_DESCRIPTION.' pd, '.TABLE_MAGNA_SELECTION.' ms '
        .' WHERE pd.products_id = p.products_id AND ms.pID = p.products_id '
        .' AND '.($keytypeIsArtNr ? 'p.products_model' : 'p.products_id').' NOT IN ('.$oldProductsList.') '
        .' AND pd.language_id = \''.getDBConfigValue('ebay.lang', $_MagnaSession['mpID']).'\' '
        .' AND ms.mpID = \''.$_MagnaSession['mpID'].'\' '
        .' AND selectionname=\'prepare\' '
        .' AND session_id=\''.session_id().'\'';
    $dbNewSelection = MagnaDB::gi()->fetchArray($dbNewSelectionQuery);
    $dbSelection = array_merge($dbOldSelection, $dbNewSelection);
    if ($blMultiView && (1 == count($dbSelection))) {
        # doch nur ein Artikel: die Einzelansicht braucht Beschreibung und Bilder
        return eBayGetSelection(false);
    }
    if ($blMultiView && empty($dbNewSelection) && !empty($dbSelection)) {
        # Letzter Artikel stammt aus den bereits vorbereiteten (bei neuen gibt es keine Attributes/ItemSpecifics):
        # dieselbe Abfrage mit den echten Spalten, nur fuer diesen Artikel.
        $iLastRow = count($dbSelection) - 1;
        $aLastRows = MagnaDB::gi()->fetchArray(
            str_replace($sItemSpecificsColsLight, $sItemSpecificsColsFull, $dbOldSelectionQuery)
            .' AND '.($keytypeIsArtNr ? 'p.products_id' : 'ep.products_id').' = '.(int)$dbSelection[$iLastRow]['products_id']
            .' AND ep.products_model = \''.MagnaDB::gi()->escape($dbSelection[$iLastRow]['products_model']).'\''
        );
        if (is_array($aLastRows) && !empty($aLastRows)) {
            $aLastRow = end($aLastRows);
            $dbSelection[$iLastRow]['Attributes']    = $aLastRow['Attributes'];
            $dbSelection[$iLastRow]['ItemSpecifics'] = $aLastRow['ItemSpecifics'];
        }
    }
    if (!empty($matchingSelection)) {
	foreach ($matchingSelection as $mrow) {
		foreach ($dbSelection as &$dbrow) {
			if (
			    ($keytypeIsArtNr && $mrow['products_model'] == $dbrow['products_model'])
            ||
			    (!$keytypeIsArtNr && $mrow['products_id'] == $dbrow['products_id'])
            ) {
                $dbrow['ePID'] = $mrow['ePID'];
                $dbrow['mwst'] = (int)$mrow['mwst'];
			}
		}
	}
    }
    if (false) { # DEBUG
        echo "dbOldSelectionQuery == \n$dbOldSelectionQuery<br />\n";
        echo "dbNewSelectionQuery == \n$dbNewSelectionQuery<br />\n";
        echo print_m($dbOldSelection, '$dbOldSelection');
        echo print_m($dbNewSelection, '$dbNewSelection');
        echo print_m($dbSelection, '$dbSelection');
    }
    $rowCount = 0;
    $imagePath = getDBConfigValue('ebay.imagepath',$_MagnaSession['mpID']);
    foreach ($dbSelection as &$current_row) {
        ++$rowCount;
        // Filter JNH Tab
        #$current_row['description'] = preg_replace('/\[TAB:([^\]]*)\]/', '<h1>${1}</h1>', $current_row['description']);
        if (getDBConfigValue('gambio.tabs.display', 0, 'h1') == 'none') {
            if (strpos($current_row['description'], '[TAB:')) {
                $current_row['description'] = substr($current_row['description'], 0, strpos($current_row['description'], '[TAB:'));
            }
        } else {
            $current_row['description'] = preg_replace('/\[TAB:([^\]]*)\]/', '<h1>${1}</h1>', $current_row['description']);
        }

        if (!$blMultiView) {
        $product_images = array_unique(MLProduct::gi()->getAllImagesByProductsId($current_row['products_id']));
        if(empty($current_row['PictureURL'])){//if product images was reset
            $aPictureUrls = $product_images;
        } else {
            $aPictureUrls = json_decode($current_row['PictureURL'],true);
        }

        if(getDBConfigValue(array('ebay.picturepack', 'val'), $_MagnaSession['mpID']) ){
            if(is_array($aPictureUrls)){
                $current_row['PictureURL'] = $aPictureUrls;
            }else{
                $current_row['PictureURL'] = array(
                    str_replace($imagePath, '', $current_row['PictureURL'])
                );
            }
        } elseif(is_array($aPictureUrls)) {//picture pack was active before , now it is inactive
            $current_row['PictureURL'] = $imagePath . current($aPictureUrls);
        } else {//picture pack inactive
            $current_row['PictureURL'] = empty($current_row['PictureURL'])? '': $current_row['PictureURL'];
            if (    (!empty($current_row['PictureURL']))
                && (false === strpos($current_row['PictureURL'], 'http'))) {
                $current_row['PictureURL'] = $imagePath . $current_row['PictureURL'];
            }
        }
        } # !$blMultiView
        if(empty($current_row['GalleryType'])){
            $current_row['GalleryType'] = getDBConfigValue('ebay.gallery.type', $_MagnaSession['mpID'], 'Gallery');
        }
        if(empty($current_row['mwst'])){
            $current_row['mwst'] = getDBConfigValue('ebay.mwst', $_MagnaSession['mpID'], 0);
        }
    }

    if (1 == $rowCount) {
        # Leer gespeichert (neu, oder per "Vorbereitung (teilweise) zuruecksetzen" geleert) heisst:
        # beim Hochladen aus dem Shop nehmen. So startet die Checkbox im Formular.
        # Merken, bevor die Felder unten fuer die Anzeige aus dem Template gefuellt werden.
        $dbSelection[0]['UseShopTitle']       = empty($dbSelection[0]['Title']);
        $dbSelection[0]['UseShopDescription'] = empty($dbSelection[0]['Description']);
    }
    if ((1 == $rowCount) && empty($dbSelection[0]['Description'])) {
        $eBayTemplate = getDBConfigValue('ebay.template.content',$_MagnaSession['mpID']);
        # Template fuellen
        # bei mehreren Artikeln erst beim Speichern fuellen
        # Preis und ggf. VPE wird erst beim Uebermitteln eingesetzt.
        if (false) { # DEBUG
            echo print_m($dbSelection[0], '$dbSelection[0]');
        }
        $substitution = array (
            '#TITLE#' => fixHTMLUTF8Entities($dbSelection[0]['products_name']),
            '#ARTNR#' => $dbSelection[0]['products_model'],
            '#PID#' => $dbSelection[0]['products_id'],
            '#SKU#' => magnaPID2SKU($dbSelection[0]['products_id']),
            '#SHORTDESCRIPTION#' => fixHTMLUTF8Entities($dbSelection[0]['shortdescription']),
            '#DESCRIPTION#' => fixHTMLUTF8Entities(eBayCleanShopDescription($dbSelection[0]['description'])),
            '#PICTURE1#' => is_array($dbSelection[0]['PictureURL'])? $imagePath.current($dbSelection[0]['PictureURL']) : $dbSelection[0]['PictureURL'],
            '#WEIGHT#' => ((float)$dbSelection[0]['products_weight']>0)?$dbSelection[0]['products_weight']:'',
        );
        $dbSelection[0]['Description'] = substitutePictures(eBaySubstituteTemplate(
            $_MagnaSession['mpID'], $dbSelection[0]['products_id'], $eBayTemplate, $substitution
        ), $dbSelection[0]['products_id'], $imagePath);
    }
    if ((1 == $rowCount) && empty($dbSelection[0]['MobileDescription'])) {
        $eBayMTemplate = getDBConfigValue('ebay.template.mobilecontent',$_MagnaSession['mpID']);
        # Template fuellen
        # bei mehreren Artikeln erst beim Speichern fuellen
        # Preis und ggf. VPE wird erst beim Uebermitteln eingesetzt.
        if (false) { # DEBUG
            echo print_m($dbSelection[0], '$dbSelection[0]');
        }
        $substitution = array (
            '#TITLE#' => fixHTMLUTF8Entities($dbSelection[0]['products_name']),
            '#ARTNR#' => $dbSelection[0]['products_model'],
            '#PID#' => $dbSelection[0]['products_id'],
            '#SKU#' => magnaPID2SKU($dbSelection[0]['products_id']),
            '#SHORTDESCRIPTION#' => fixHTMLUTF8Entities($dbSelection[0]['shortdescription']),
            '#DESCRIPTION#' => fixHTMLUTF8Entities(eBayCleanShopDescription($dbSelection[0]['description'])),
            '#WEIGHT#' => ((float)$dbSelection[0]['products_weight']>0)?$dbSelection[0]['products_weight']:'',
        );
        $dbSelection[0]['MobileDescription'] = strip_tags(eBaySubstituteTemplate(
            $_MagnaSession['mpID'], $dbSelection[0]['products_id'], $eBayMTemplate, $substitution
        ), '<ol></ol><ul></ul><li></li><br><br/><br />');
    }
    if ((1 == $rowCount) && empty($dbSelection[0]['Title'])) {
        $eBayTitleTemplate = getDBConfigValue('ebay.template.name',$_MagnaSession['mpID'], '#TITLE#');
        # Titel-Template fuellen
        # bei mehreren Artikeln erst beim Speichern fuellen
        # Preis und ggf. VPE wird erst beim Uebermitteln eingesetzt.
        $substitution = array (
            '#TITLE#' => fixHTMLUTF8Entities($dbSelection[0]['products_name']),
            '#ARTNR#' => $dbSelection[0]['products_model'],
        );
        $dbSelection[0]['Title'] = eBaySubstituteTemplate(
            $_MagnaSession['mpID'], $dbSelection[0]['products_id'], $eBayTitleTemplate, $substitution
        );
    }
    return $dbSelection;
}

function jsProcessPrepareButton() {
    global $_MagnaSession;
    $div = '<div id="unpreparePopup"></div>'."\n";
    /*
     * deactivate all other checkboxes if "unprepare" checked
     * (must be done in 1 line and apostrophes + slashes escaped, otherwise it doesn't work in jDialog)
     */
    ob_start();?> <script type="text\/javascript">/*<![CDATA[*/ $(\'input[id="unprepare"]\').change(function() { if ($(this).attr(\'checked\') == \'checked\') { $(\'input[id="resetTitle"]\').prop(\'disabled\', true); $(\'input[id="resetSubtitle"]\').prop(\'disabled\', true); $(\'input[id="resetDescription"]\').prop(\'disabled\', true); $(\'input[id="resetPictures"]\').prop(\'disabled\', true); $(\'input[id="resetStrikePrices"]\').prop(\'disabled\', true); } else { $(\'input[id="resetTitle"]\').prop(\'disabled\', false); $(\'input[id="resetSubtitle"]\').prop(\'disabled\', false); $(\'input[id="resetDescription"]\').prop(\'disabled\', false); $(\'input[id="resetPictures"]\').prop(\'disabled\', false); $(\'input[id="resetStrikePrices"]\').prop(\'disabled\', false); } }); /*]]>*/<\/script> <?php
        $popupJs = ob_get_contents();
        ob_end_clean();
        /* checkboxes */
        $popupContent =
            '<form id="resetPrepareForm" action="magnalister.php?mp='.$_MagnaSession['mpID'].'&amp;mode=prepare" method="post">'
            .'<input type="checkbox" value="resetTitle" name="action[ebayprepareformaction][resetTitle]" id="resetTitle" />'.ML_EBAY_LABEL_RESET_PREPARE_TITLE.'<br />'
            .'<input type="checkbox" value="resetSubtitle" name="action[ebayprepareformaction][resetSubtitle]" id="resetSubtitle" />'.ML_EBAY_LABEL_RESET_PREPARE_SUBTITLE.'<br />'
            .'<input type="checkbox" value="resetDescription" name="action[ebayprepareformaction][resetDescription]" id="resetDescription" />'.ML_EBAY_LABEL_RESET_PREPARE_DESCRIPTION.'<br />'
            .'<input type="checkbox" value="resetPictures" name="action[ebayprepareformaction][resetPictures]" id="resetPictures" />'.ML_EBAY_LABEL_RESET_PREPARE_PICTURES.'<br />'
            .'<input type="checkbox" value="resetStrikePrices" name="action[ebayprepareformaction][resetStrikePrices]" id="resetStrikePrices" />'.ML_EBAY_LABEL_RESET_PREPARE_STRIKEPRICES.'<br />'
            .'<br /><input type="checkbox" value="unprepare" name="action[ebayprepareformaction][unprepare]" id="unprepare" />'.ML_EBAY_LABEL_UNPREPARE.'<br />'
            .'</form>';
        $popupContent .= $popupJs;

        /* jDialog call */
        ob_start();?>
<script type="text/javascript">/*<![CDATA[*/
$(document).ready(function() {
	$('#unpreparePopup').html('<?php echo $popupContent; ?>').jDialog({
		title: '<?php echo ML_BUTTON_LABEL_REVERT_FOR_SELECTION ?>',
		buttons: {
			'<?php echo ML_BUTTON_LABEL_ABORT; ?>': function() {
				jQuery(this).dialog('close');
			},
			'<?php echo ML_BUTTON_LABEL_OK; ?>': function() {
				$('#resetPrepareForm').submit();
				jQuery(this).dialog('close');
			}
		}
	});
	jQuery($('#unpreparePopup')).dialog('close');
});
$('#reset_partly').click(function() {
	// works also without the open / close stuff (just jDialog on click), but so we have an example how to call the window afterwards
	jQuery($('#unpreparePopup')).dialog('open');
});
/*]]>*/</script>
    <?php
    $js = ob_get_contents();
    ob_end_clean();
    return ($div.$js);
}

function getStrikePriceConfigForPrepareTable() {
 global $_MagnaSession;
 $aStrikePriceConfigFromDB = MagnaDB::gi()->fetchArray('SELECT * FROM '.TABLE_MAGNA_CONFIG.' WHERE mkey LIKE \'ebay.strike.price.%\' AND mpID='.$_MagnaSession['mpID']);
 if (empty($aStrikePriceConfigFromDB)) return('{"ebay.strike.price.kind":"DontUse"}');
 $aConfig = array();
 foreach ($aStrikePriceConfigFromDB as $row) {
    $aConfig[$row['mkey']] = $row['value'];
 }
 return json_encode($aConfig);
}

# Speichern in Bloecken: zeigt den Fortschritt und schickt die Formulardaten fuer den
# naechsten Block automatisch erneut ab. Die Daten gehen gepackt in FullSerializedForm
# (wird in pre_prepare.php ausgepackt) - so greift max_input_vars nicht.
# Den CSRF-Token setzt admin_view_bottom.php per JS in jedes POST-Formular.
function eBayRenderPrepareChunkContinue($aRawPost, $iLastPID, $iDone, $iTotal, $aDebugLines = array()) {
    global $_url;
    # Im Matching-Tab gestartet (matching.php definiert thisIsMatching()): dort bleiben,
    # wie renderPrepareView() es fuer sein Formular auch macht.
    $aContinueUrl = $_url;
    if (function_exists('thisIsMatching')) {
        $aContinueUrl['view'] = 'match';
    }
    if (isset($_SESSION['CSRFName'])) {
        unset($aRawPost[$_SESSION['CSRFName']]);
    }
    unset($aRawPost['FullSerializedForm']);
    # als Array, damit der String sicher '%5B' enthaelt (sonst dekodiert parse_str_unlimited() nicht)
    $aRawPost['mlPrepareChunk'] = array('lastPID' => $iLastPID);
    if (!empty($aDebugLines)) {
        $aRawPost['mlPrepareChunk']['debug'] = $aDebugLines;
    }
    $sSerialized = http_build_query($aRawPost, '', '&');

    echo '<div class="noticeBox">'.sprintf(ML_EBAY_LABEL_PREPARE_SAVE_PROGRESS, $iDone, $iTotal).'</div>
<form method="post" id="mlPrepareChunkForm" action="'.toURL($aContinueUrl).'">
    <input type="hidden" name="FullSerializedForm" value="'.htmlspecialchars($sSerialized, ENT_QUOTES).'" />
</form>
<script type="text/javascript">/*<![CDATA[*/
$(document).ready(function() {
    // kurz warten, damit der CSRF-Token (ebenfalls per document.ready) schon im Formular steht
    window.setTimeout(function() {
        $(\'#mlPrepareChunkForm\').submit();
    }, 300);
});
/*]]>*/</script>'."\n";
}

#echo print_m($_POST, __LINE__.' $_POST');
#echo print_m($_GET, '$_GET');
#echo print_m($_MagnaSession, '$_MagnaSession');

if (!isset($IsMatching)) $IsMatching=false;
global $IsMatching;

$_url['mode'] = 'prepare';
$_url['view'] = 'apply';
$prepareSetting = array(
    'selectionName' => 'prepare'
);

if (!empty($_POST['Action']) && empty($_POST['action'])) {
    $_POST['action'] = $_POST['Action'];
}

/**
 * Daten speichern
 */
if (array_key_exists('savePrepareData', $_POST) || (!empty($_POST['action']) && ($_POST['action'] == 'SaveMatching'))) {
    @set_time_limit(300);
    # Bei vielen Artikeln wird in Bloecken gespeichert (siehe unten).
    # Weiter wird nach der letzten gespeicherten pID gemacht, nicht nach einem Zaehler: aendert sich
    # die Auswahl zwischendurch (z.B. in einem zweiten Tab), wird so kein Artikel uebersprungen.
    $iPrepareLastPID = null;
    if (isset($_POST['mlPrepareChunk']['lastPID'])) {
        $iPrepareLastPID = (int)$_POST['mlPrepareChunk']['lastPID'];
    }
    # Debug-Zeilen der bisherigen Bloecke (nur mit MAGNA_DEBUG), am Ende alle anzeigen
    $aPrepareChunkDebug = (MAGNA_DEBUG && isset($_POST['mlPrepareChunk']['debug']) && is_array($_POST['mlPrepareChunk']['debug']))
        ? array_values($_POST['mlPrepareChunk']['debug'])
        : array();
    unset($_POST['mlPrepareChunk']);
    $aPrepareRawPost = $_POST;
    $itemDetails = $_POST;
    unset($itemDetails['savePrepareData']);
    if (isset($itemDetails['Variations'])) {
        parse_str_unlimited($itemDetails['Variations'], $params);
        $itemDetails = $params;
        $_POST['SecondaryCategory'] = $itemDetails['SecondaryCategory'];
    }
    #	echo print_m($itemDetails, '$itemDetails');

    $pIDs = MagnaDB::gi()->fetchArray('
		SELECT pID FROM '.TABLE_MAGNA_SELECTION.'
		 WHERE mpID=\''.$_MagnaSession['mpID'].'\' AND
			   selectionname=\''.$prepareSetting['selectionName'].'\' AND
			   session_id=\''.session_id().'\'
		 ORDER BY pID
	', true);
// DEBUG
#echo print_m($itemDetails, __LINE__.' $itemDetails');
#echo print_m($pIDs, __LINE__.' $pIDs');
    $blPrepareChunkPending = false;
    if (1 == count($pIDs)) {
        SaveEBaySingleProductProperties($pIDs[0], $itemDetails);
    } else if (!empty($pIDs)) {
        /* hack für den Fall dass die Verarbeitung wg großer Datenmenge abbricht */
        if (0 != getDBConfigValue('ebay.maxPreparationsToSaveAtOnce', 0, 0)) {
            $pIDs = array_slice($pIDs, 0, getDBConfigValue('ebay.maxPreparationsToSaveAtOnce', 0, 0));
        }
        # Viele Artikel in Bloecken speichern: jeder Request speichert einen Block und schickt
        # das Formular fuer den naechsten Block erneut ab. Erst nach dem letzten Block geht es
        # wie bisher weiter (Verify, Auswahl loeschen, Meldung).
        $iPrepareChunkSize = (int)getDBConfigValue('ebay.prepareSaveChunkSize', 0, 500);
        $iPrepareTotal = count($pIDs);
        if (    ($iPrepareChunkSize > 0)
             && (($iPrepareTotal > $iPrepareChunkSize) || (null !== $iPrepareLastPID))
             && (empty($_POST['action']) || ($_POST['action'] != 'SaveMatching'))
        ) {
            # noch offene Artikel: alle mit pID groesser als die zuletzt gespeicherte, aufsteigend
            $aPrepareRemaining = array();
            foreach ($pIDs as $pID) {
                if ((null === $iPrepareLastPID) || ((int)$pID > $iPrepareLastPID)) {
                    $aPrepareRemaining[] = (int)$pID;
                }
            }
            sort($aPrepareRemaining, SORT_NUMERIC);
            $aPrepareChunk = array_slice($aPrepareRemaining, 0, $iPrepareChunkSize);
            $iPrepareDone = $iPrepareTotal - count($aPrepareRemaining) + count($aPrepareChunk);
            $fChunkStart = microtime(true);
            $iChunkQueries = MagnaDB::gi()->getQueryCount();
            $fChunkDbTime = MagnaDB::gi()->getRealQueryTime();
            SaveEBayMultipleProductProperties($aPrepareChunk, $itemDetails);
            if (MAGNA_DEBUG) {
                # Wo geht die Zeit hin: Speichern selbst, davon Datenbank, und der ganze Seitenaufruf
                $aPrepareChunkDebug[] = sprintf(
                    'Debug: %d items saved (%d of %d done) in %.1f s, %d queries, %.1f s of it in the database. Page load so far: %s s.',
                    count($aPrepareChunk),
                    $iPrepareDone,
                    $iPrepareTotal,
                    microtime(true) - $fChunkStart,
                    MagnaDB::gi()->getQueryCount() - $iChunkQueries,
                    MagnaDB::gi()->getRealQueryTime() - $fChunkDbTime,
                    isset($_SERVER['REQUEST_TIME_FLOAT']) ? sprintf('%.1f', microtime(true) - $_SERVER['REQUEST_TIME_FLOAT']) : '?'
                );
            }
            $blPrepareChunkPending = (count($aPrepareRemaining) > count($aPrepareChunk));
            $iPrepareNextLastPID = empty($aPrepareChunk) ? (int)$iPrepareLastPID : (int)end($aPrepareChunk);
        } else {
            SaveEBayMultipleProductProperties($pIDs, $itemDetails);
        }
    }

    if (!empty($aPrepareChunkDebug)) {
        echo '<div class="noticeBox">'.implode('<br />', array_map('htmlspecialchars', $aPrepareChunkDebug)).'</div>'."\n";
    }
    if ($blPrepareChunkPending) {
        eBayRenderPrepareChunkContinue($aPrepareRawPost, $iPrepareNextLastPID, $iPrepareDone, $iPrepareTotal, $aPrepareChunkDebug);
        # Rest von prepare.php (Produktliste) erst nach dem letzten Block - der Seitenrahmen
        # (admin_view_bottom.php) wird von ebay.php trotzdem ausgegeben.
        return;
    }

    if (!empty($_POST['action']) && ($_POST['action'] == 'SaveMatching')) {
        $selectedCategory = $itemDetails['PrimaryCategory'];
        $productModel = EbayHelper::gi()->getProductModel($prepareSetting['selectionName']);

        echo json_encode(EbayHelper::gi()->getMPVariations($selectedCategory,
            ((getDBConfigValue('general.keytype', '0') == 'artNr') ? $productModel : $pIDs[0]),
            true));
        exit();
    }

    require_once(DIR_MAGNALISTER_MODULES.'ebay/classes/eBayCheckinSubmit.php');
    $ecs = new eBayCheckinSubmit(array(
        'itemsPerBatch'   => 1,
        'selectionName'   => $prepareSetting['selectionName'],
        'marketplace'     => 'ebay',
    ));
    $verified = $ecs->verifyOneItem();
    #echo print_m($verified, '$ecs->verifyOneItem()');

    if('SUCCESS' == $verified['STATUS']) {
	# wenn view=matching, so lassen
	#if ($_GET['view']='match') $_url['view'] = 'match';
	if ($_GET['view']='match') $_POST['prepare'] = 'matching';

        MagnaDB::gi()->delete(TABLE_MAGNA_SELECTION, array (
            'mpID' => $_MagnaSession['mpID'],
            'selectionname' => $prepareSetting['selectionName'],
            'session_id' => session_id()
        ));
	if (1 == count($pIDs)) {
		$msgSuccess = ML_EBAY_LABEL_PREPARED_SUCCESS;
	} else {
		$msgSuccess = ML_EBAY_LABEL_PREPARED_SUCCESS_MULTI;
	}
       	echo '<div class="successBox">'.$msgSuccess.'</div>'."\n";
	# Auch bei STATUS=SUCCESS kann eBay Warnungen liefern (z.B. "Easy and Free Returns",
	# Rücknahmebedingungen-Warnung 21920444). Das Angebot wurde akzeptiert, die Warnung
	# wird aber angezeigt, damit der Verkäufer reagieren kann. Die ERRORMESSAGE enthält
	# bereits Titel, SKU, ErrorCode und den vollständigen eBay-Text.
	if (!empty($verified['ERRORS']) && is_array($verified['ERRORS'])) {
		$supportsUTF8 = (stripos($_SESSION['language_charset'], 'utf') !== false);
		foreach ($verified['ERRORS'] as $ebayWarning) {
			if (   !is_array($ebayWarning)
			    || !isset($ebayWarning['ERRORLEVEL'])
			    || ('Warning' != $ebayWarning['ERRORLEVEL'])
			) {
				continue;
			}
			if (!$supportsUTF8) arrayEntitiesToLatin1($ebayWarning);
			echo '<div class="ebay noticeBox">'.$ebayWarning['ERRORMESSAGE'].'</div>'."\n";
		}
	}
    } else if('ERROR' == $verified['STATUS']) {
        # noch mal in der Maske bleiben
        $_POST['prepare'] = 'prepare';
	# wenn view=matching, so lassen
	#if ($_GET['view']='match') $_url['view'] = 'match';
	if ($_GET['view']='match') $_POST['prepare'] = 'matching';


        /* Letzte Exception holen */
        $ex = $ecs->getLastException();
        /* Wenns eine Exception war und es sich nicht um einen Fehler in der API handelt... */
        if (is_object($ex) && ($ex->getSubsystem() != 'PHP')
            && ($errors = $ex->getErrorArray())
            && (    isset($errors['RESPONSEDATA'][0]['ERRORS'][0]['ERRORCODE'])
                 || isset($errors['ERRORS'][0]['ERRORMESSAGE']))
        ) {
            if (!isset($errors['RESPONSEDATA'][0]['ERRORS'][0]['ERRORCODE'])) {
                $errors['RESPONSEDATA'] = array(array ('ERRORS' => array (array (
                    'ERRORCODE' => '',
                    'ERRORMESSAGE' => $errors['ERRORS'][0]['ERRORMESSAGE'],
                    'ERRORCLASS' => 'RequestError',
                    'ERRORLEVEL' => 'Error',
                ))));
            }
            /* Sonderfall: Fehlermeldung überschrieben von eBayCheckinSubmit */
            if (isset($verified['OVERWRITE_ERRORS'])) {
                $errors['RESPONSEDATA'][0]['ERRORS']  = $verified['OVERWRITE_ERRORS'];   
            }
            $supportsUTF8 = (stripos($_SESSION['language_charset'], 'utf') !== false);
            /* ... als unkrittisch markieren. */
            $ex->setCriticalStatus(false);
            foreach ($errors['RESPONSEDATA'] as $ebayItemErrors) {
                foreach ($ebayItemErrors['ERRORS'] as $ebayError) {
                    if (($ebayError['ERRORCLASS'] != 'RequestError') || ($ebayError['ERRORLEVEL'] != 'Error')) continue;
                    if (!$supportsUTF8) arrayEntitiesToLatin1($ebayError);
                    if (    array_key_exists('ORIGIN',$ebayError)
                        && !empty($ebayError['ORIGIN'])         ) {
                        $sMsgHead = $ebayError['ORIGIN'].' '.ML_ERROR_LABEL.' '.$ebayError['ERRORCODE'].': ';
                    } else {
                        $sMsgHead = sprintf(ML_EBAY_LABEL_EBAYERROR, $ebayError['ERRORCODE']);
                    }
                    echo '<div class="ebay errorBox"><span class="error">'.$sMsgHead.'</span>: '.
                        $ebayError['ERRORMESSAGE'].'</div>';
                    //echo print_m($ebayError);
                }
            }
        }
    }
    echo "\n\n<!--\n".str_replace(array('<!--', '-->'), array('<!- -', '- ->'), json_indent($ecs->getLastRequest()))."-->\n\n";
}

if (!defined('MAGNA_DEV_PRODUCTLIST') || MAGNA_DEV_PRODUCTLIST === false) {// will be done in MLProductListDependencyEbayPrepareFormAction
    /**
     * Daten loeschen
     */
    if ((array_key_exists('unprepare', $_POST)) && (!empty($_POST['unprepare']))) {
        $pIDs = MagnaDB::gi()->fetchArray('
			SELECT pID FROM '.TABLE_MAGNA_SELECTION.'
			 WHERE mpID=\''.$_MagnaSession['mpID'].'\' AND
				   selectionname=\''.$prepareSetting['selectionName'].'\' AND
				   session_id=\''.session_id().'\'
		', true);
        if (!empty($pIDs)) {
            foreach ($pIDs as $pID) {
                $where = (getDBConfigValue('general.keytype', '0') == 'artNr')
                    ? array ('products_model' => MagnaDB::gi()->fetchOne('
								SELECT products_model
								  FROM '.TABLE_PRODUCTS.'
								 WHERE products_id='.$pID
                    ))
                    : array ('products_id'    => $pID);
                $where['mpID'] = $_MagnaSession['mpID'];

                MagnaDB::gi()->delete(TABLE_MAGNA_EBAY_PROPERTIES, $where);
                MagnaDB::gi()->delete(TABLE_MAGNA_SELECTION, array(
                    'pID' => $pID,
                    'mpID' => $_MagnaSession['mpID'],
                    'selectionname' => $prepareSetting['selectionName'],
                    'session_id' => session_id()
                ));
            }
        }
        unset($_POST['unprepare']);
    }

    /**
     * Nur Artikelbeschreibung loeschen
     */
    if ((array_key_exists('reset_description', $_POST)) && (!empty($_POST['reset_description']))) {
        $pIDs = MagnaDB::gi()->fetchArray('
			SELECT pID FROM '.TABLE_MAGNA_SELECTION.'
			 WHERE mpID=\''.$_MagnaSession['mpID'].'\' AND
				   selectionname=\''.$prepareSetting['selectionName'].'\' AND
				   session_id=\''.session_id().'\'
		', true);
        if (!empty($pIDs)) {
            foreach ($pIDs as $pID) {
                $where = (getDBConfigValue('general.keytype', '0') == 'artNr')
                    ? array ('products_model' => MagnaDB::gi()->fetchOne('
								SELECT products_model
								  FROM '.TABLE_PRODUCTS.'
								 WHERE products_id='.$pID
                    ))
                    : array ('products_id'    => $pID);
                $where['mpID'] = $_MagnaSession['mpID'];

                MagnaDB::gi()->update(TABLE_MAGNA_EBAY_PROPERTIES, array('Description' => '', 'MobileDescription' => ''), $where);
                MagnaDB::gi()->delete(TABLE_MAGNA_SELECTION, array(
                    'pID' => $pID,
                    'mpID' => $_MagnaSession['mpID'],
                    'selectionname' => $prepareSetting['selectionName'],
                    'session_id' => session_id()
                ));
            }
        }
        unset($_POST['reset_description']);
    }
}
/**
 * Matching Vorbereitung
 */
if (array_key_exists('prepare', $_POST) && (!empty($_POST['prepare']))) {

    /**
     * Fall 'nur nicht vorbereitete': Fertige aus der selection entfernen
     */
    if (isset($_POST['match']) && ($_POST['match'] == 'notmatched')) {
        MagnaDB::gi()->query('
			DELETE FROM '.TABLE_MAGNA_SELECTION.'
			 WHERE mpID=\''.$_MagnaSession['mpID'].'\'
				   AND selectionname=\''.$prepareSetting['selectionName'].'\'
				   AND session_id=\''.session_id().'\'
				   AND pID IN ( SELECT products_id
						FROM '.TABLE_MAGNA_EBAY_PROPERTIES.'
						 WHERE mpID=\''.$_MagnaSession['mpID'].'\'
						 AND Verified = \'OK\' )
		');
    }


    $itemCount = (int)MagnaDB::gi()->fetchOne('
		SELECT count(*)
		  FROM '.TABLE_MAGNA_SELECTION.'
		 WHERE mpID=\''.$_MagnaSession['mpID'].'\' AND
			   selectionname=\''.$prepareSetting['selectionName'].'\' AND
			   session_id=\''.session_id().'\'
		GROUP BY selectionname
	');

    if ($itemCount == 1) {
        $prepareAction = 'singleprepare';
    } else if ($itemCount > 1) {
        $prepareAction = 'multiprepare';
    }
}

if (isset($prepareAction)
    || (
        isset($_GET['kind']) && ($_GET['kind'] == 'ajax')
        && isset($_GET['where']) && ($_GET['where'] == 'prepareView')
    )
) {
    require_once(DIR_MAGNALISTER_MODULES.'ebay/classes/eBayCategoryMatching.php');
    require_once(DIR_MAGNALISTER_MODULES.'ebay/classes/eBayShippingDetailsProcessor.php');
    $kind = (isset($_GET['kind']) && ($_GET['kind'] == 'ajax')) ? 'ajax' : 'view';
    $ycm = new eBayCategoryMatching($kind);
    if ($kind == 'view') {
        require_once(DIR_MAGNALISTER_MODULES.'ebay/prepare/prepareView.php');
        echo renderPrepareView(eBayGetSelection(isset($prepareAction) && ('multiprepare' == $prepareAction)));
        echo $ycm->render();
    } else if (array_key_exists('action', $_POST)) {
        switch ($_POST['action']) {
            case 'getListingDurations': {
                try {
                    $result = MagnaConnector::gi()->submitRequest(array(
                        'ACTION' => 'GetListingDurations',
                        'DATA' => array (
                            'ListingType' => $_POST['ListingType']
                        )
                    ));
                } catch (MagnaException $e) {
                    echo print_m($e->getErrorArray(), 'Error');
                    $result = array (
                        'DATA' => array (
                            'null' => 'Konnte nicht abgerufen werden.'
                        )
                    );
                }
                $html = '';
                if (!in_array($_POST['preselected'], $result['DATA']['ListingDurations'])) {
                    # Fall: 30 Tage sind default, aber hoechstens 10 verfuegbar
                    $highestKeyOfListingDurations = count($result['DATA']['ListingDurations']) - 1;
                    $_POST['preselected'] = $result['DATA']['ListingDurations']["$highestKeyOfListingDurations"];
                }
                foreach ($result['DATA']['ListingDurations'] as $duration) {
                    $define = 'ML_EBAY_LABEL_LISTINGDURATION_'.strtoupper($duration);
                    if ($_POST['preselected'] == $duration)
                        $html .= '
						<option selected="selected" value="'.$duration.'">'.(defined($define) ? constant($define) : $duration).'</option>';
                    else
                        $html .= '
						<option value="'.$duration.'">'.(defined($define) ? constant($define) : $duration).'</option>';
                }
                echo $html;
                break;
            }
            case 'extern': {
                $args = $_POST;
                unset($args['function']);
                unset($args['action']);
                $tmpURL = $_url;
                $tmpURL['where'] = 'prepareView';
                $blBusinessPoliciesSet = geteBayBusinessPolicies();
                if (!$blBusinessPoliciesSet) {
                    if ('true' == $args['international']) {
                        $shipProc = new eBayShippingDetailsProcessor($args, 'ebay.default.shipping.international', $tmpURL);
                    } else {
                        $shipProc = new eBayShippingDetailsProcessor($args, 'ebay.default.shipping.local', $tmpURL);
                    }
                    echo $shipProc->process();
                }
                break;
            }
            case 'getEBayAttributes': {
                echo getEBayAttributes($_POST['CategoryID'], $_POST['Mode'], (isset($_POST['preselectedValues'])?$_POST['preselectedValues']:''));
                break;
            }
            case 'LoadMPVariations': {
                if (isset($_POST['SelectValue'])) {
                    $select = $_POST['SelectValue'];
                } else {
                    $select = $_POST['PrimaryCategory'];
                }

                $productModel = EbayHelper::gi()->getProductModel($prepareSetting['selectionName']);

                echo json_encode(EbayHelper::gi()->getMPVariations($select, $productModel, true));
                break;
            }
            case 'makePrice': {
                require_once(DIR_MAGNALISTER_MODULES.'ebay/ebayFunctions.php');
                echo makePrice($_POST['pID'], $_POST['ListingType']);
                break;
            }
            case 'makePriceByStrikePriceSettings': {
                require_once(DIR_MAGNALISTER_MODULES.'ebay/ebayFunctions.php');
                if ($_POST['UseStrikePrice'] === 'checked') {
                    echo json_encode(makePriceByStrikePriceSettings($_POST['pID'], $_POST['StrikePriceKind'], $_POST['StrikePriceGroup'], 0, true));
                } else {
                    $aPriceByStrikePriceSettings = makePriceByStrikePriceSettings($_POST['pID'], $_POST['StrikePriceKind'], $_POST['StrikePriceGroup'], 0, true);
                    $aPriceByStrikePriceSettings['strikePrice'] = '0';
                    echo json_encode($aPriceByStrikePriceSettings);
                }
                break;
            }
            case 'GetSellerProfileData': {
                require_once(DIR_MAGNALISTER_MODULES.'ebay/ebayFunctions.php');
                eBayGetSellerProfileData($_POST['value']);
                break;
            }
            default: {
                echo $ycm->render();
                break;
            }
        }
    }
} else {
    if (defined('MAGNA_DEV_PRODUCTLIST') && MAGNA_DEV_PRODUCTLIST === true ) {
        require_once(DIR_MAGNALISTER_MODULES.'ebay/prepare/EbayPrepareProductList.php');
        $o = new EbayPrepareProductList();
        echo $o . jsProcessPrepareButton();
    } else {
        require_once(DIR_MAGNALISTER_MODULES.'ebay/classes/PrepareCategoryView.php');
        if (!isset($_GET['sorting'])) $_GET['sorting'] = false;
        if (!isset($_POST['tfSearch'])) $_POST['tfSearch'] = '';
        $eCV = new PrepareCategoryView(null, $prepareSetting, $_GET['sorting'], $_POST['tfSearch']); /* $current_category_id is a global variable from xt:Commerce */
        if (isset($_GET['kind']) && ($_GET['kind'] == 'ajax')) {
            echo $eCV->renderAjaxReply();
        } else {
            echo $eCV->printForm();
        }
        unset($_MagnaShopSession['prepareMode']);
    }
}
