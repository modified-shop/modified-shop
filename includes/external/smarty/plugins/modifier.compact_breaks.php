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
 * attribute values, comments, the content of pre and listing and the text
 * of script, style, textarea, title and the other raw text elements.
 *
 * Example of use:
 * <code>
 * <div>{$shop_offline_msg|compact_breaks}</div>
 * </code>
 */
function smarty_modifier_compact_breaks($string) {
  if (!is_string($string) || stripos($string, '<br') === false) {
    return $string;
  }
  // the markup is read token by token as the browser does: a raw text element ends at its
  // first end tag, a comment at its end, a tag at the first > outside quotes
  $pre = 0;
  $result = preg_replace_callback(
    '~<!--.*?(?:-->|\z)'
    .'|<(script|style|textarea|title|xmp|iframe|noembed|noframes|noscript)(?=[\s/>])(?:"[^"]*"|\'[^\']*\'|[^"\'>])*>.*?(?:</\1(?=[\s/>])[^>]*>|\z)'
    .'|<plaintext(?=[\s/>]).*'
    .'|(?<run><br\s*/?>(?:\s*<br\s*/?>)+)'
    .'|<(/?)([a-z][^\s/>]*)(?:"[^"]*"|\'[^\']*\'|[^"\'>])*>'
    .'|<[!?/][^>]*>~is',
    function ($m) use (&$pre) {
      if (isset($m['run']) && $m['run'] !== '') {
        return (($pre > 0) ? $m[0] : '<br />');
      }
      if (isset($m[4]) && in_array(strtolower($m[4]), array('pre', 'listing'))) {
        $pre = max(0, $pre + (($m[3] == '/') ? -1 : 1));
      }
      return $m[0];
    },
    $string
  );
  return (($result === null) ? $string : $result);
}
