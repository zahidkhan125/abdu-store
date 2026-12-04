<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Business-rule / validation failure. The message is safe to show to the user.
 * Optional $errors holds field => message pairs for form highlighting.
 */
class App_exception extends RuntimeException
{
    /** @var array */
    protected $errors;

    public function __construct($message, array $errors = array(), $code = 0, Throwable $previous = NULL)
    {
        parent::__construct($message, $code, $previous);
        $this->errors = $errors;
    }

    public function get_errors()
    {
        return $this->errors;
    }
}

/**
 * Database failure. The real error is logged; the user sees a generic message.
 */
class Db_exception extends RuntimeException
{
}
