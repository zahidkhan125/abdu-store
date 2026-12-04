<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Money & quantity helpers.
 *
 * RULE: financial arithmetic is done in integer PAISA (1 rupee = 100 paisa)
 * and quantities in integer MILLI-units (1 kg = 1000), never in PHP floats.
 * Values are converted back to DECIMAL strings only when written to MySQL.
 *
 * Limits (enforced by services): amount <= 9,999,999,999.99 (DECIMAL(12,2)),
 * qty <= 99,999.999 per line, so qty_milli * price_paisa fits in a 64-bit int.
 */

if ( ! function_exists('money_to_paisa')) {
    /**
     * Parse user / DB input into integer paisa.
     * Accepts "1500", "1,500.5", "1500.50", 1500, "-20" (if $allow_negative).
     * Returns NULL for anything invalid (letters, 3+ decimals, empty, etc.).
     *
     * @param  mixed $value
     * @param  bool  $allow_negative
     * @return int|null
     */
    function money_to_paisa($value, $allow_negative = FALSE)
    {
        if (is_int($value)) {
            $value = (string) $value;
        } elseif (is_float($value)) {
            $value = number_format($value, 2, '.', '');
        } elseif ( ! is_string($value)) {
            return NULL;
        }

        $value = str_replace(array(',', ' '), '', trim($value));
        if ( ! preg_match('/^(-?)(\d{1,10})(?:\.(\d{0,2}))?$/', $value, $m)) {
            return NULL;
        }

        $negative = $m[1] === '-';
        if ($negative && ! $allow_negative) {
            return NULL;
        }

        $fraction = isset($m[3]) ? str_pad($m[3], 2, '0') : '00';
        $paisa    = ((int) $m[2]) * 100 + (int) $fraction;

        return $negative ? -$paisa : $paisa;
    }
}

if ( ! function_exists('paisa_to_decimal')) {
    /**
     * Integer paisa -> "1234.50" (string, safe for DECIMAL columns).
     */
    function paisa_to_decimal($paisa)
    {
        $paisa = (int) $paisa;
        $sign  = $paisa < 0 ? '-' : '';
        $abs   = abs($paisa);
        return $sign . intdiv($abs, 100) . '.' . str_pad((string) ($abs % 100), 2, '0', STR_PAD_LEFT);
    }
}

if ( ! function_exists('qty_to_milli')) {
    /**
     * Parse a quantity (max 3 decimals) into integer milli-units.
     * Returns NULL when invalid or negative.
     */
    function qty_to_milli($value)
    {
        if (is_int($value)) {
            $value = (string) $value;
        } elseif (is_float($value)) {
            $value = number_format($value, 3, '.', '');
        } elseif ( ! is_string($value)) {
            return NULL;
        }

        $value = str_replace(array(',', ' '), '', trim($value));
        if ( ! preg_match('/^(\d{1,7})(?:\.(\d{0,3}))?$/', $value, $m)) {
            return NULL;
        }
        $fraction = isset($m[2]) ? str_pad($m[2], 3, '0') : '000';
        return ((int) $m[1]) * 1000 + (int) $fraction;
    }
}

if ( ! function_exists('milli_to_decimal')) {
    /**
     * Integer milli-units -> "2.500" (string, safe for DECIMAL(10,3)).
     */
    function milli_to_decimal($milli)
    {
        $milli = (int) $milli;
        $sign  = $milli < 0 ? '-' : '';
        $abs   = abs($milli);
        return $sign . intdiv($abs, 1000) . '.' . str_pad((string) ($abs % 1000), 3, '0', STR_PAD_LEFT);
    }
}

if ( ! function_exists('line_total_paisa')) {
    /**
     * qty x unit price, rounded half-up to the nearest paisa.
     *   e.g. 0.250 kg x Rs. 333.33 = 83.3325 -> Rs. 83.33
     */
    function line_total_paisa($qty_milli, $price_paisa)
    {
        return intdiv(((int) $qty_milli) * ((int) $price_paisa) + 500, 1000);
    }
}

if ( ! function_exists('format_money')) {
    /**
     * Display format: "Rs. 1,250" or "Rs. 1,250.50" (decimals only when needed).
     *
     * @param  mixed $value  DECIMAL string from DB, int paisa (if $is_paisa), etc.
     */
    function format_money($value, $with_symbol = TRUE, $is_paisa = FALSE)
    {
        $paisa = $is_paisa ? (int) $value : money_to_paisa((string) $value, TRUE);
        if ($paisa === NULL) {
            $paisa = 0;
        }
        $sign   = $paisa < 0 ? '-' : '';
        $abs    = abs($paisa);
        $rupees = number_format(intdiv($abs, 100));
        $cents  = $abs % 100;
        $text   = $sign . $rupees . ($cents ? '.' . str_pad((string) $cents, 2, '0', STR_PAD_LEFT) : '');

        if ( ! $with_symbol) {
            return $text;
        }
        $symbol = function_exists('setting') ? setting('currency_symbol', 'Rs.') : 'Rs.';
        return $symbol . ' ' . $text;
    }
}

if ( ! function_exists('format_qty')) {
    /**
     * "2.500" -> "2.5", "3.000" -> "3".
     */
    function format_qty($value)
    {
        $value = (string) $value;
        if (strpos($value, '.') !== FALSE) {
            $value = rtrim(rtrim($value, '0'), '.');
        }
        return $value === '' ? '0' : $value;
    }
}
