<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Pakistani mobile number helpers.
 *
 * Canonical storage format: 923XXXXXXXXX (12 digits, no "+"), which is also
 * exactly what https://wa.me/ expects.
 */

if ( ! function_exists('normalize_pk_mobile')) {
    /**
     * Accepts: 03001234567, 0300-1234567, 3001234567, +923001234567,
     *          923001234567, 00923001234567, "+92 300 1234567"
     * Returns:  923001234567, or NULL when it is not a valid PK mobile number.
     */
    function normalize_pk_mobile($input)
    {
        if ( ! is_string($input) && ! is_int($input)) {
            return NULL;
        }
        $digits = preg_replace('/\D+/', '', (string) $input);

        if (strlen($digits) === 14 && strpos($digits, '0092') === 0) {
            $digits = substr($digits, 2);
        } elseif (strlen($digits) === 11 && strpos($digits, '03') === 0) {
            $digits = '92' . substr($digits, 1);
        } elseif (strlen($digits) === 10 && $digits[0] === '3') {
            $digits = '92' . $digits;
        }

        return preg_match('/^923\d{9}$/', $digits) ? $digits : NULL;
    }
}

if ( ! function_exists('format_pk_mobile')) {
    /**
     * 923001234567 -> 0300-1234567 (local display format).
     */
    function format_pk_mobile($normalized)
    {
        if ( ! preg_match('/^92(3\d{2})(\d{7})$/', (string) $normalized, $m)) {
            return (string) $normalized;
        }
        return '0' . $m[1] . '-' . $m[2];
    }
}
