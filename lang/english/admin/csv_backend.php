<?php
/* --------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2013 [www.modified-shop.org]
   --------------------------------------------------------------
   based on:
   (c) 2006 xt:Commerce; www.xt-commerce.com

   Released under the GNU General Public License
   --------------------------------------------------------------*/


define('IMPORT','Import');
define('EXPORT','Export');
define('UPLOAD','Upload File');
define('SELECT','Select Import file (/import Folder)');
define('SAVE','Save file in /export Folder');
define('LOAD','Send file to browser');
define('CSV_TEXTSIGN_TITLE','Text qualifier');
define('CSV_TEXTSIGN_DESC','eg. " &nbsp; | &nbsp; <span style="color:#c00;">With semicolon as delimiter the text qualifier should be set to "!</span>');
define('CSV_SEPERATOR_TITLE','Delimiter');
define('CSV_SEPERATOR_DESC','eg. ; &nbsp; | &nbsp;<span Style="color:#c00;">If the input field is left empty, \\t (= tab) is used by default during export/import!</span> ');
define('COMPRESS_EXPORT_TITLE','Compression');
define('COMPRESS_EXPORT_DESC','Compress export file');
define('CSV_SETUP','Config');
define('TEXT_IMPORT','');
define('TEXT_PRODUCTS','Products');
define('TEXT_EXPORT','Create exportfile and save in /export Folder. Set the file name (random or own name) in the config.');
define('TEXT_EXPORT_FILE','The file is saved as');
define('CSV_CATEGORY_DEFAULT_TITLE','Category for Import');
define('CSV_CATEGORY_DEFAULT_DESC','All products in the csv-importfile that do <b>not</b> have a category defined will be imported into this category.<br/><b>Attention:</b> If you do not want to import products which have no category defined, then select category "Top" as it is not possible to import into this category.');
define('CSV_CAT_DEPTH_TITLE','Category depth');
define('CSV_CAT_DEPTH_DESC','How deep shall the category tree go? (e.g. with default 4: main category plus 3 sub-categories)<br />This indication is important to get the in the CSV integrated categories imported well. Same applies to the export function.<br /><span style="color:#c00;">More than 4 may result in performance loss and is probably not user friendly!');
define('CSV_EXPORT_FILENAME_TYPE_TITLE','File name of the export');
define('CSV_EXPORT_FILENAME_TYPE_DESC','<b>random</b>: Each export writes a file with a random name (export_ plus 32 characters, .csv) and deletes the previous random export after it. The name is shown on this page after the export.<br /><b>fixed</b>: The export uses the name from the next field.<br /><span style="color:#c00;">The export contains all products with stock and group prices and lies in the public /export directory. A fixed name can be guessed. Delete the file after you have fetched it.</span>');
define('CSV_EXPORT_FILENAME_TITLE','Own file name');
define('CSV_EXPORT_FILENAME_DESC','Only with file name of the export <b>fixed</b>. A plain name with the extension .csv, e.g. export.csv. Names like export_ plus 32 characters (0-9, a-f) are reserved for the random export.');
define('ERROR_EXPORT_FILENAME','The file name for the export is invalid. Allowed is a plain name with the extension .csv. Names like export_ plus 32 characters (0-9, a-f) are reserved for the random export.');
define('ERROR_EXPORT_FILE_TYPE','A link or folder with this name exists in the export/ directory. It is not overwritten.');
define('WARNING_EXPORT_OLD_FILES','The earlier export files could not be deleted and stay in the export/ directory: %s. They are tried again with the next export.');
define('ERROR_EXPORT_SAVE_NAME','The name of the export file could not be saved. The export failed, the previous one is kept.');
define('ERROR_EXPORT_FILENAME_MODULE','The file name %s is the file of an export module in the export/ directory. Choose another own name. Nothing was written.');
define('WARNING_EXPORT_NEW_FILE','The export file %s could not be deleted and could not be remembered. Delete it from the export/ directory.');
?>