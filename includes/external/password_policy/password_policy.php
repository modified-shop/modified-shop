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

class password_policy 
{

    private $rules = array();     // Array of policy rules
    private $errors = array();    // Array of errors for the last validation
    private $password_charset;
    
    /**
     * Constructor
     */
    function __construct ()
    {
        $this->password_charset = isset($_SESSION['language_charset']) && $_SESSION['language_charset'] != ''
            ? $_SESSION['language_charset']
            : 'UTF-8';

        /**
         *  Define Rules
         *    Key is rule identifier
         *    Value is rule parameter
         *      false is disabled (default)
         *    Test is php code condition returning true if rule is passed
         *      password string is $p
         *      rule value is $v
         *    Error is rule string definition
         */
        $this->rules['min_length'] = array(
            'value' => ENTRY_PASSWORD_MIN_LENGTH,
            'test'  => function ($password, $value) {
                return mb_strlen($password, $this->password_charset) >= $value;
            },
            'error' => ENTRY_PASSWORD_ERROR);

        // a language pack without these texts gets the English ones, the rules below read them on every check
        defined('ENTRY_PASSWORD_ERROR_MAX_LENGTH') OR define('ENTRY_PASSWORD_ERROR_MAX_LENGTH', 'Your password must not exceed %s characters.');
        defined('ENTRY_PASSWORD_ERROR_BCRYPT_LENGTH') OR define('ENTRY_PASSWORD_ERROR_BCRYPT_LENGTH', 'Your password is too long for the active encryption method. Please use a shorter password.');

        $this->rules['max_length'] = array(
            'value' => (defined('ENTRY_PASSWORD_MAX_LENGTH') ? ENTRY_PASSWORD_MAX_LENGTH : 72),
            'test'  => function ($password, $value) {
                return mb_strlen($password, $this->password_charset) <= $value;
            },
            'error' => ENTRY_PASSWORD_ERROR_MAX_LENGTH);

        $this->rules['bcrypt_max_bytes'] = array(
            'value' => (!defined('PASSWORD_HMAC') || PASSWORD_HMAC === '' ? 72 : false),
            'test'  => function ($password, $value) {
                return strlen($password) <= $value;
            },
            'error' => ENTRY_PASSWORD_ERROR_BCRYPT_LENGTH);

        $this->rules['min_lowercase_chars'] = array(
            'value' => ((POLICY_MIN_LOWER_CHARS > 0) ? POLICY_MIN_LOWER_CHARS : false),
            'test'  => function ($password, $value) {
                return preg_match_all('/\p{Ll}/u', $password, $matches) >= $value;
            },
            'unicode' => true,
            'error' => ENTRY_PASSWORD_ERROR_MIN_LOWER);
                        
        $this->rules['min_uppercase_chars'] = array(
            'value' => ((POLICY_MIN_UPPER_CHARS > 0) ? POLICY_MIN_UPPER_CHARS : false),
            'test'  => function ($password, $value) {
                return preg_match_all('/\p{Lu}/u', $password, $matches) >= $value;
            },
            'unicode' => true,
            'error' => ENTRY_PASSWORD_ERROR_MIN_UPPER);
                                    
        $this->rules['min_numeric_chars'] = array(
            'value' => ((POLICY_MIN_NUMERIC_CHARS > 0) ? POLICY_MIN_NUMERIC_CHARS : false),
            'test'  => function ($password, $value) {
                return preg_match_all('/\p{Nd}/u', $password, $matches) >= $value;
            },
            'unicode' => true,
            'error' => ENTRY_PASSWORD_ERROR_MIN_NUM);
                                
        $this->rules['min_nonalphanumeric_chars'] = array(
            'value' => ((POLICY_MIN_SPECIAL_CHARS > 0) ? POLICY_MIN_SPECIAL_CHARS : false),
            'test'  => function ($password, $value) {
                return preg_match_all('/[^\p{L}\p{M}\p{N}]/u', $password, $matches) >= $value;
            },
            'unicode' => true,
            'error' => ENTRY_PASSWORD_ERROR_MIN_CHAR);

        $this->rules['invalid_chars'] = array(
            'value' => false,
            'test'  => '',
            'error' => ENTRY_PASSWORD_ERROR_INVALID_CHAR);
    }
    
    /*
     * Validate a password against the policy
     *
     * @param  string  password The password string to validate
     * @return boolean          1 if password conforms to policy
     *                          0 otherwise
     */
    public function validate($password)
    {
        $this->errors = array();
        $password_utf8 = mb_convert_encoding($password, 'UTF-8', $this->password_charset);

        foreach ($this->rules as $k=>$rule)
        {
            $rule_password = !empty($rule['unicode']) ? $password_utf8 : $password;
            // Apply each configured rule in turn
            if ($rule['value'] !== false && !$rule['test']($rule_password, $rule['value']))
            {
                $this->errors[$k] = $this->get_rule_error($k);
            }
        }
        
        if (preg_match("/[\\\\]/", $password) > 0) {
            $this->errors['invalid_chars'] = $this->get_rule_error('invalid_chars');
        }
        
        return sizeof($this->errors) == 0;
    }
    
    /*
     * Get the errors showing which rules were not matched on the last validation
     *
     * Returns array of strings where each element has a key that is the failed
     * rule identifier and a string value that is a human readable description 
     * of the rule
     *
     * @return array        Array of descriptive strings
     */
    public function get_errors()
    {
        return $this->errors;
    }
        
    /*
     * Get the error description for a rule
     *
     * @param  string   $rule       Identifier for the rule to be applied
     * @return string               Error string for rule if it exists
     *                              false otherwise
     */
    private function get_rule_error($rule)
    {
        if (isset($this->rules[$rule]) && isset($this->rules[$rule]['value']))
        {
            return sprintf($this->rules[$rule]['error'], $this->rules[$rule]['value']);
        }
        return false;
    }
}
?>
