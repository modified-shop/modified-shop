<?php

/**
 * @file
 * Legacy autoloader for systems lacking spl_autoload_register
 *
 */

spl_autoload_register(array('HTMLPurifier_Bootstrap', 'autoload'));

// vim: et sw=4 sts=4
