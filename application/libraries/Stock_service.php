<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * The ONLY code that changes products.stock_qty.
 *
 * Every movement locks the product row, records one stock_movements row and
 * updates stock_qty, all in the caller's transaction. Products that do not
 * track stock are skipped (nothing is recorded).
 */
class Stock_service
{
    const REASONS = array('opening', 'sale', 'sale_void', 'adjustment');

    /** @var CI_Controller */
    protected $CI;

    public function __construct()
    {
        $this->CI =& get_instance();
        $this->CI->load->model('Product_model');
    }

    /**
     * Record a stock movement. Must be called inside db_transaction().
     *
     * @param array $m product_id, qty_milli (signed; negative = out), reason,
     *                 created_by, source_type, source_id, notes, movement_date (optional)
     * @return array|null qty_before, qty_after (milli-units); NULL when the
     *                    product does not track stock
     */
    public function move(array $m)
    {
        if ( ! $this->CI->db->trans_active()) {
            throw new LogicException('Stock_service::move() must run inside a transaction.');
        }
        if ( ! in_array($m['reason'], self::REASONS, TRUE)) {
            throw new LogicException('Unknown stock movement reason.');
        }
        $change = (int) $m['qty_milli'];
        if ($change === 0) {
            throw new LogicException('A stock movement cannot be zero.');
        }

        $product = $this->CI->Product_model->lock_for_stock($m['product_id']);
        if ( ! $product) {
            throw new App_exception('Product not found.');
        }
        if ((int) $product['track_stock'] !== 1) {
            return NULL;
        }

        $before = $this->to_milli($product['stock_qty']);
        $after  = $before + $change;

        if ($change < 0 && $after < 0 && setting('allow_negative_stock', '1') !== '1') {
            throw new App_exception(sprintf('Not enough stock for %s. Available: %s %s.',
                $product['name'], format_qty(milli_to_decimal($before)), $product['unit']));
        }

        $this->CI->Product_model->insert_movement(array(
            'product_id'    => (int) $product['id'],
            'movement_date' => isset($m['movement_date']) ? $m['movement_date'] : now_datetime(),
            'qty_change'    => milli_to_decimal($change),
            'reason'        => $m['reason'],
            'source_type'   => isset($m['source_type']) ? $m['source_type'] : NULL,
            'source_id'     => isset($m['source_id']) ? (int) $m['source_id'] : NULL,
            'notes'         => isset($m['notes']) && $m['notes'] !== '' ? mb_substr($m['notes'], 0, 255) : NULL,
            'created_by'    => (int) $m['created_by'],
        ));
        $this->CI->Product_model->update($product['id'], array('stock_qty' => milli_to_decimal($after)));

        return array('qty_before' => $before, 'qty_after' => $after);
    }

    /**
     * Signed DECIMAL(12,3) string from the DB -> integer milli-units.
     */
    private function to_milli($value)
    {
        if ( ! preg_match('/^(-?)(\d+)(?:\.(\d{1,3}))?$/', trim((string) $value), $m)) {
            return 0; // NULL (stock never set) counts as zero
        }
        $milli = ((int) $m[2]) * 1000 + (int) str_pad(isset($m[3]) ? $m[3] : '', 3, '0');
        return $m[1] === '-' ? -$milli : $milli;
    }
}
