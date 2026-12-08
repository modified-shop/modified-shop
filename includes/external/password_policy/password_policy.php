<?php
/* --------------------------------------------------------------
   $Id$

   modified eCommerce Shopsoftware
   http://www.modified-shop.org

   Copyright (c) 2009 - 2013 [www.modified-shop.org]
   --------------------------------------------------------------
   based on:
   (c) 2011 Craig Russell - craig@craig-russell.co.uk
   --------------------------------------------------------------
   Released under the GNU General Public License
   --------------------------------------------------------------*/

defined('POLICY_MIN_LOWER_CHARS') or define('POLICY_MIN_LOWER_CHARS', 1);
defined('POLICY_MIN_UPPER_CHARS') or define('POLICY_MIN_UPPER_CHARS', 1);
defined('POLICY_MIN_NUMERIC_CHARS') or define('POLICY_MIN_NUMERIC_CHARS', 1);
defined('POLICY_MIN_SPECIAL_CHARS') or define('POLICY_MIN_SPECIAL_CHARS', 1);

require_once (DIR_FS_INC.'xtc_password_limits.inc.php');

class password_policy
{
    private $errors = array();

    public function validate($password)
    {
        $this->errors = xtc_password_length_errors($password, $utf8);
        if ($utf8 === false) {
            return false;
        }

        $rules = array(
            'min_lowercase_chars' => array(POLICY_MIN_LOWER_CHARS, '/\p{Ll}/u', ENTRY_PASSWORD_ERROR_MIN_LOWER),
            'min_uppercase_chars' => array(POLICY_MIN_UPPER_CHARS, '/\p{Lu}/u', ENTRY_PASSWORD_ERROR_MIN_UPPER),
            'min_numeric_chars' => array(POLICY_MIN_NUMERIC_CHARS, '/\p{Nd}/u', ENTRY_PASSWORD_ERROR_MIN_NUM),
            'min_nonalphanumeric_chars' => array(POLICY_MIN_SPECIAL_CHARS, '/[^\p{L}\p{M}\p{N}]/u', ENTRY_PASSWORD_ERROR_MIN_CHAR),
        );

        foreach ($rules as $key => $rule) {
            if ($rule[0] > 0 && preg_match_all($rule[1], $utf8, $matches) < $rule[0]) {
                $this->errors[$key] = sprintf($rule[2], $rule[0]);
            }
        }

        if (strpos($password, '\\') !== false) {
            $this->errors['invalid_chars'] = xtc_password_error_text('ENTRY_PASSWORD_ERROR_INVALID_CHAR');
        }

        return count($this->errors) == 0;
    }

    public function get_errors()
    {
        return $this->errors;
    }
}
?>