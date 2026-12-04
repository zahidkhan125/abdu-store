<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Builds WhatsApp messages from the templates in store_settings and logs them.
 *
 * Channel: click-to-chat. The browser opens WhatsApp Web, the WhatsApp app
 * or wa.me (setting whatsapp_open_with: auto | web | app | wame) with the
 * message filled in, and the shopkeeper presses Send.
 *
 * Types:
 *   sale     - purchase details (customer sales only, not void)
 *   payment  - payment received (not reversed)
 *   balance  - outstanding balance reminder
 *
 * Template placeholders: {{customer_name}} {{store_name}} {{reference_no}}
 * {{item_list}} {{sale_amount}} {{received_amount}} {{payment_amount}}
 * {{previous_balance}} {{current_balance}} {{date}}
 */
class Whatsapp_service
{
    const TYPES = array(
        'sale'    => 'whatsapp_sale_template',
        'payment' => 'whatsapp_payment_template',
        'balance' => 'whatsapp_balance_template',
    );
    const MAX_MESSAGE_LENGTH = 4000;

    /** @var CI_Controller */
    protected $CI;

    public function __construct()
    {
        $this->CI =& get_instance();
        $this->CI->load->model(array('Whatsapp_model', 'Customer_model', 'Sale_model', 'Payment_model'));
    }

    public static function enabled()
    {
        return setting('whatsapp_enabled', '1') === '1';
    }

    /**
     * Build the message for one record.
     *
     * @return array customer_id, customer_name, phone (923...), phone_display,
     *               message, template_key, source_type, source_id
     */
    public function compose($type, $id)
    {
        if ( ! self::enabled()) {
            throw new App_exception('WhatsApp messages are turned off in the settings.');
        }
        if ( ! isset(self::TYPES[$type])) {
            throw new App_exception('Unknown message type.');
        }
        $id = (int) $id;

        $store = setting('store_name');
        switch ($type) {
            case 'sale':
                $sale = $this->CI->Sale_model->find($id);
                if ( ! $sale) {
                    throw new App_exception('Sale not found.');
                }
                if ($sale['customer_id'] === NULL) {
                    throw new App_exception('This is a walk-in sale, so there is no customer number to send to.');
                }
                if ($sale['status'] === 'void') {
                    throw new App_exception('This sale is void.');
                }
                $customer = $this->CI->Customer_model->find($sale['customer_id']);
                $values   = array(
                    'reference_no'     => $sale['reference_no'],
                    'item_list'        => $this->item_list($this->CI->Sale_model->items($sale['id'])),
                    'sale_amount'      => format_money($sale['total_amount'], FALSE),
                    'received_amount'  => format_money($sale['amount_received'], FALSE),
                    'previous_balance' => format_money($sale['balance_before'], FALSE),
                    'current_balance'  => format_money($sale['balance_after'], FALSE),
                    'date'             => format_datetime($sale['sale_date']),
                );
                $source = array('sale', $sale['id']);
                break;

            case 'payment':
                $payment = $this->CI->Payment_model->find($id);
                if ( ! $payment) {
                    throw new App_exception('Payment not found.');
                }
                if ($payment['status'] === 'reversed') {
                    throw new App_exception('This payment was reversed.');
                }
                $customer = $this->CI->Customer_model->find($payment['customer_id']);
                $values   = array(
                    'reference_no'     => $payment['reference_no'],
                    'payment_amount'   => format_money($payment['amount'], FALSE),
                    'previous_balance' => format_money($payment['balance_before'], FALSE),
                    'current_balance'  => format_money($payment['balance_after'], FALSE),
                    'date'             => format_datetime($payment['payment_date']),
                );
                $source = array('payment', $payment['id']);
                break;

            default: // balance
                $customer = $this->CI->Customer_model->find($id);
                if ( ! $customer) {
                    throw new App_exception('Customer not found.');
                }
                $values = array(
                    'reference_no'    => $customer['customer_code'],
                    'current_balance' => format_money($customer['current_balance'], FALSE),
                    'date'            => format_date(date('Y-m-d')),
                );
                $source = array('customer', $customer['id']);
        }

        $phone = normalize_pk_mobile((string) $customer['mobile']);
        if ($phone === NULL) {
            throw new App_exception('The customer\'s mobile number is not valid for WhatsApp.');
        }

        $values['customer_name'] = $customer['name'];
        $values['store_name']    = $store;

        $template = setting(self::TYPES[$type]);
        if (trim($template) === '') {
            throw new App_exception('The WhatsApp template for this message is empty. Set it in the settings.');
        }

        $pairs = array();
        foreach ($values as $key => $value) {
            $pairs['{{' . $key . '}}'] = (string) $value;
        }

        return array(
            'customer_id'   => (int) $customer['id'],
            'customer_name' => $customer['name'],
            'phone'         => $phone,
            'phone_display' => format_pk_mobile($phone),
            'message'       => strtr(str_replace("\r\n", "\n", $template), $pairs),
            'template_key'  => self::TYPES[$type],
            'source_type'   => $source[0],
            'source_id'     => (int) $source[1],
        );
    }

    /**
     * Record that a message (possibly edited by the shopkeeper) was prepared.
     * The phone and record are taken from the database again, never from the browser.
     *
     * @return array phone, url
     */
    public function log($type, $id, $message, $user_id)
    {
        $compose = $this->compose($type, $id);

        $message = str_replace("\r\n", "\n", trim((string) $message));
        if ($message === '') {
            throw new App_exception('The message is empty.');
        }
        if (mb_strlen($message) > self::MAX_MESSAGE_LENGTH) {
            throw new App_exception('The message is too long (max ' . self::MAX_MESSAGE_LENGTH . ' characters).');
        }

        $this->CI->Whatsapp_model->insert(array(
            'customer_id'  => $compose['customer_id'],
            'template_key' => $compose['template_key'],
            'source_type'  => $compose['source_type'],
            'source_id'    => $compose['source_id'],
            'phone'        => $compose['phone'],
            'message'      => $message,
            'channel'      => 'click_to_chat',
            'status'       => 'prepared',
            'created_by'   => (int) $user_id,
        ));

        // Several ways to open the chat. wa.me redirects to api.whatsapp.com,
        // which some networks block, so the browser picks one (see app.js).
        $phone = $compose['phone'];
        $text  = rawurlencode($message);
        return array(
            'phone' => $phone,
            'urls'  => array(
                'web'  => 'https://web.whatsapp.com/send?phone=' . $phone . '&text=' . $text,
                'app'  => 'whatsapp://send?phone=' . $phone . '&text=' . $text,
                'wame' => 'https://wa.me/' . $phone . '?text=' . $text,
            ),
        );
    }

    /**
     * "- Sugar: 2 kg x 150 = 300" lines.
     */
    private function item_list(array $items)
    {
        $lines = array();
        foreach ($items as $it) {
            $lines[] = '- ' . $it['product_name'] . ': ' . rtrim(format_qty($it['qty']) . ' ' . $it['unit'])
                . ' x ' . format_money($it['unit_price'], FALSE) . ' = ' . format_money($it['line_total'], FALSE);
        }
        return implode("\n", $lines);
    }
}
