<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Validates and saves the store settings page (store_settings key/value rows).
 * Only the keys listed here can be changed from the page.
 */
class Settings_service
{
    const LOGO_DIR       = 'uploads/';
    const LOGO_MAX_BYTES = 1048576; // 1 MB

    /** Placeholders each WhatsApp template understands (shown on the page). */
    const TEMPLATES = array(
        'whatsapp_sale_template'    => array('label' => 'Sale (purchase details)',
            'placeholders' => array('customer_name', 'store_name', 'reference_no', 'item_list', 'sale_amount',
                                    'received_amount', 'previous_balance', 'current_balance', 'date')),
        'whatsapp_payment_template' => array('label' => 'Payment received',
            'placeholders' => array('customer_name', 'store_name', 'reference_no', 'payment_amount',
                                    'previous_balance', 'current_balance', 'date')),
        'whatsapp_balance_template' => array('label' => 'Balance reminder',
            'placeholders' => array('customer_name', 'store_name', 'reference_no', 'current_balance', 'date')),
    );

    const OPEN_WITH = array(
        'auto' => 'Automatic: WhatsApp app on phones, WhatsApp Web on computers',
        'web'  => 'WhatsApp Web (browser)',
        'app'  => 'Installed WhatsApp app',
        'wame' => 'wa.me link (blocked on some networks)',
    );

    /** Image types accepted for the logo => file extension. */
    const LOGO_TYPES = array(IMAGETYPE_PNG => 'png', IMAGETYPE_JPEG => 'jpg', IMAGETYPE_GIF => 'gif', IMAGETYPE_WEBP => 'webp');

    /** @var CI_Controller */
    protected $CI;

    public function __construct()
    {
        $this->CI =& get_instance();
        $this->CI->load->model('Setting_model');
    }

    /**
     * @param array      $input  POST data
     * @param array|null $upload $_FILES['logo'] or NULL
     */
    public function save(array $input, $upload = NULL)
    {
        $errors = array();
        $get = function ($key) use ($input) {
            return isset($input[$key]) && is_string($input[$key]) ? trim(str_replace("\r\n", "\n", $input[$key])) : '';
        };
        $text = function ($key, $label, $max, $required) use ($get, &$errors) {
            $v = $get($key);
            if ($required && $v === '') {
                $errors[$key] = 'Enter the ' . $label . '.';
            } elseif (mb_strlen($v) > $max) {
                $errors[$key] = ucfirst($label) . ' can be at most ' . $max . ' characters.';
            }
            return $v;
        };

        $values = array(
            'store_name'      => $text('store_name', 'store name', 100, TRUE),
            'store_address'   => $text('store_address', 'address', 255, FALSE),
            'store_mobile'    => $text('store_mobile', 'phone number', 30, FALSE),
            'receipt_footer'  => $text('receipt_footer', 'receipt footer', 255, FALSE),
            'currency_symbol' => $text('currency_symbol', 'currency symbol', 10, TRUE),
            'allow_negative_stock' => $get('allow_negative_stock') === '1' ? '1' : '0',
            'whatsapp_enabled'     => $get('whatsapp_enabled') === '1' ? '1' : '0',
        );

        $low = $get('low_stock_level');
        $low_milli = qty_to_milli($low === '' ? '0' : $low);
        if ($low_milli === NULL) {
            $errors['low_stock_level'] = 'Enter a quantity of 0 or more (max 3 decimals).';
        } else {
            $values['low_stock_level'] = format_qty(milli_to_decimal($low_milli));
        }

        $open = $get('whatsapp_open_with');
        if ( ! array_key_exists($open, self::OPEN_WITH)) {
            $errors['whatsapp_open_with'] = 'Choose how WhatsApp is opened.';
        } else {
            $values['whatsapp_open_with'] = $open;
        }

        foreach (self::TEMPLATES as $key => $t) {
            $values[$key] = $text($key, 'message', 2000, TRUE);
        }

        $logo = NULL;
        if ($upload !== NULL && isset($upload['error']) && $upload['error'] !== UPLOAD_ERR_NO_FILE) {
            $logo = $this->check_logo($upload, $errors);
        }

        if ($errors) {
            throw new App_exception('Please correct the highlighted fields.', $errors);
        }

        $old_logo = setting('store_logo');
        if ($logo !== NULL) {
            $values['store_logo'] = $this->store_logo($upload['tmp_name'], $logo);
        } elseif ($get('remove_logo') === '1') {
            $values['store_logo'] = '';
        }

        $this->CI->Setting_model->set_many($values);

        if (isset($values['store_logo']) && $old_logo !== $values['store_logo']) {
            $this->delete_logo($old_logo);
        }
    }

    /**
     * @return string|null file extension, or NULL with $errors['logo'] set
     */
    private function check_logo(array $upload, array &$errors)
    {
        if ($upload['error'] === UPLOAD_ERR_INI_SIZE || $upload['error'] === UPLOAD_ERR_FORM_SIZE
            || (isset($upload['size']) && $upload['size'] > self::LOGO_MAX_BYTES)) {
            $errors['logo'] = 'The logo must be 1 MB or smaller.';
            return NULL;
        }
        if ($upload['error'] !== UPLOAD_ERR_OK || ! is_uploaded_file($upload['tmp_name'])) {
            $errors['logo'] = 'The logo could not be uploaded. Please try again.';
            return NULL;
        }
        $info = @getimagesize($upload['tmp_name']);
        if ($info === FALSE || ! array_key_exists($info[2], self::LOGO_TYPES)) {
            $errors['logo'] = 'Choose a PNG, JPG, GIF or WebP image.';
            return NULL;
        }
        return self::LOGO_TYPES[$info[2]];
    }

    /**
     * Saved under a new random name each time, so receipts never show a
     * cached old logo. The name is generated here, never taken from the user.
     *
     * @return string path relative to the site root
     */
    private function store_logo($tmp, $ext)
    {
        $dir = FCPATH . self::LOGO_DIR;
        if ( ! is_dir($dir) && ! @mkdir($dir, 0755, TRUE)) {
            throw new RuntimeException('Cannot create ' . $dir);
        }
        $name = 'logo-' . bin2hex(random_bytes(6)) . '.' . $ext;
        if ( ! move_uploaded_file($tmp, $dir . $name)) {
            throw new RuntimeException('Cannot move the uploaded logo to ' . $dir);
        }
        return self::LOGO_DIR . $name;
    }

    /** Delete an old logo, but only one this page uploaded. */
    private function delete_logo($path)
    {
        if (preg_match('#^' . preg_quote(self::LOGO_DIR, '#') . 'logo-[0-9a-f]{12}\.(png|jpg|gif|webp)$#', (string) $path)
            && is_file(FCPATH . $path)) {
            @unlink(FCPATH . $path);
        }
    }
}
