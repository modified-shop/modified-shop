<?php
/**
 * SMARTY PLUGIN: COMPACT BREAKS
 *
 * @version    Release: 1.0
 *
 * @license    http://www.gnu.org/licenses/gpl-2.0.txt GPLv2
 *
 * Description:
 * Joins a run of plain line breaks (<br>, <br/>, <br />) into one.
 * Breaks with attributes such as an id or clear stay, and so do other tags,
 * attribute values, comments and the content of script, style, textarea,
 * pre and title.
 *
 * Example of use:
 * <code>
 * <div>{$shop_offline_msg|compact_breaks}</div>
 * </code>
 */


/**
 * Function: join runs of plain line breaks
 * @param string
 * @return string
 */
function smarty_modifier_compact_breaks($string) {
  if (!is_string($string) || stripos($string, '<br') === false) {
    return $string;
  }

  // the parts that stay match first and are skipped, so a run inside them is never replaced
  $result = preg_replace(
    '~<!--.*?-->(*SKIP)(*FAIL)'
    .'|<(script|style|textarea|pre|title)\b.*?</\1\s*>(*SKIP)(*FAIL)'
    .'|<(?!br\s*/?>)[a-z/!?](?:"[^"]*"|\'[^\']*\'|[^"\'>])*>(*SKIP)(*FAIL)'
    .'|<br\s*/?>(?:\s*<br\s*/?>)+~is',
    '<br />',
    $string
  );

  return (($result === null) ? $string : $result);
}
