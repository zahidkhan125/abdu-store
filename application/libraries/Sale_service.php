<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Creates and voids sales.
 *
 * Price and quantity are entered freely on every line by the shopkeeper. The
 * product's selling_price is only a suggestion; it is kept as list_price,
 * and price_overridden marks lines where a different price was charged.
 *
 * One sale = one transaction: sale row + items + stock movements + ledger.
 */
class Sale_service
{
    const INVALID   = 'Please correct the highlighted fields.';
    const REF_PREFIX = 'S-';
    const MAX_LINES = 100;
    const MAX_ITEM_NAME = 150;              // sale_items.product_name
    const MAX_QTY_MILLI = 99999999;        // 99,999.999 per line
    const MAX_AMOUNT_PAISA = 99999999999;  // Rs. 999,999,999.99 per sale

    /** @var CI_Controller */
    protected $CI;

    public function __construct()
    {
        $this->CI =& get_instance();
        $this->CI->load->model(array('Sale_model', 'Customer_model'));
        $this->CI->load->library(array('Ledger_service', 'Stock_service'));
    }

    /**
     * @return int sale id (an existing id when the same form is submitted twice)
     */
    public function create(array $input, $user_id)
    {
        $token = $this->str($input, 'request_token');
        if ( ! is_valid_request_token($token)) {
            throw new App_exception('This form has expired. Please reload the page and try again.');
        }
        $existing = $this->CI->Sale_model->id_by_token($token);
        if ($existing !== NULL) {
            return $existing; // double click / resubmit: already saved
        }

        $sale = $this->validate($input);

        try {
            return db_transaction(function () use ($sale, $token, $user_id) {
                return $this->save($sale, $token, $user_id);
            });
        } catch (Db_exception $e) {
            // Two identical submissions raced; the other one won.
            $existing = $e->getCode() === 1062 ? $this->CI->Sale_model->id_by_token($token) : NULL;
            if ($existing !== NULL) {
                return $existing;
            }
            throw $e;
        }
    }

    /**
     * Void a sale: reverse its ledger entries and return its stock.
     */
    public function void($id, array $input, $user_id)
    {
        $reason = preg_replace('/\s+/u', ' ', $this->str($input, 'reason'));
        if ($reason === '') {
            throw new App_exception('Please give a reason for voiding.', array('reason' => 'Reason is required.'));
        }
        if (mb_strlen($reason) > 255) {
            throw new App_exception(self::INVALID, array('reason' => 'Reason must be 255 characters or fewer.'));
        }

        db_transaction(function () use ($id, $reason, $user_id) {
            $sale = $this->CI->Sale_model->lock($id);
            if ( ! $sale) {
                throw new App_exception('Sale not found.');
            }
            if ($sale['status'] === 'void') {
                throw new App_exception('This sale is already void.');
            }

            $ref = $sale['reference_no'];
            if ($sale['customer_id'] !== NULL) {
                $total    = money_to_paisa($sale['total_amount']);
                $received = money_to_paisa($sale['amount_received']);
                if ($total > 0) {
                    $this->post_ledger($sale, 'SALE_VOID', 'Sale ' . $ref . ' voided: ' . $reason, 0, $total, $user_id);
                }
                if ($received > 0) {
                    $this->post_ledger($sale, 'SALE_RECEIPT_VOID', 'Cash received at sale ' . $ref . ' voided',
                        $received, 0, $user_id);
                }
            }

            foreach ($this->CI->Sale_model->items($sale['id']) as $item) {
                if ($item['product_id'] === NULL) {
                    continue; // custom item, no stock
                }
                $this->CI->stock_service->move(array(
                    'product_id'  => $item['product_id'],
                    'qty_milli'   => qty_to_milli($item['qty']),
                    'reason'      => 'sale_void',
                    'source_type' => 'sale',
                    'source_id'   => $sale['id'],
                    'notes'       => 'Void ' . $ref,
                    'created_by'  => $user_id,
                ));
            }

            $this->CI->Sale_model->update($sale['id'], array(
                'status'      => 'void',
                'void_reason' => $reason,
                'voided_by'   => (int) $user_id,
                'voided_at'   => now_datetime(),
            ));
        });
    }

    /* ------------------------------------------------------------------ */

    private function save(array $sale, $token, $user_id)
    {
        $now = now_datetime();
        $id  = $this->CI->Sale_model->insert(array(
            'request_token'   => $token,
            'customer_id'     => $sale['customer'] ? (int) $sale['customer']['id'] : NULL,
            'sale_date'       => $now,
            'items_subtotal'  => paisa_to_decimal($sale['subtotal']),
            'discount'        => paisa_to_decimal($sale['discount']),
            'total_amount'    => paisa_to_decimal($sale['total']),
            'amount_received' => paisa_to_decimal($sale['received']),
            'amount_due'      => paisa_to_decimal($sale['due']),
            'payment_status'  => $sale['payment_status'],
            'notes'           => $sale['notes'] === '' ? NULL : $sale['notes'],
            'created_by'      => (int) $user_id,
        ));
        $ref = self::REF_PREFIX . str_pad((string) $id, 6, '0', STR_PAD_LEFT);

        foreach ($sale['lines'] as $line) {
            $this->CI->Sale_model->insert_item(array(
                'sale_id'          => $id,
                'product_id'       => $line['product']['id'],
                'product_name'     => $line['product']['name'],
                'unit'             => $line['product']['unit'],
                'qty'              => milli_to_decimal($line['qty']),
                'list_price'       => paisa_to_decimal($line['list_price']),
                'cost_price'       => $line['product']['purchase_price'], // NULL when unknown
                'unit_price'       => paisa_to_decimal($line['price']),
                'line_total'       => paisa_to_decimal($line['total']),
                'price_overridden' => $line['overridden'] ? 1 : 0,
            ));
            if ($line['product']['id'] === NULL) {
                continue; // custom item: not in the product list, no stock to move
            }
            $this->CI->stock_service->move(array(
                'product_id'    => $line['product']['id'],
                'qty_milli'     => -$line['qty'],
                'reason'        => 'sale',
                'source_type'   => 'sale',
                'source_id'     => $id,
                'notes'         => $ref,
                'movement_date' => $now,
                'created_by'    => $user_id,
            ));
        }

        $update = array('reference_no' => $ref);
        if ($sale['customer']) {
            $row = array('id' => $id, 'customer_id' => $sale['customer']['id'], 'reference_no' => $ref);
            // Lock first, so the "before" snapshot is exact even for a Rs. 0 sale.
            $before = money_to_paisa($this->CI->Ledger_model->lock_customer_balance($sale['customer']['id']), TRUE);
            if ($sale['total'] > 0) {
                $this->post_ledger($row, 'SALE', 'Sale ' . $ref, $sale['total'], 0, $user_id, $now);
            }
            if ($sale['received'] > 0) {
                $this->post_ledger($row, 'SALE_RECEIPT', 'Cash received at sale ' . $ref, 0, $sale['received'], $user_id, $now);
            }
            $update['balance_before'] = paisa_to_decimal($before);
            $update['balance_after']  = paisa_to_decimal($before + $sale['due']);
        }
        $this->CI->Sale_model->update($id, $update);

        return $id;
    }

    private function post_ledger(array $sale, $type, $description, $debit, $credit, $user_id, $date = NULL)
    {
        $this->CI->ledger_service->post(array(
            'customer_id'  => $sale['customer_id'],
            'entry_date'   => $date !== NULL ? $date : now_datetime(),
            'entry_type'   => $type,
            'source_type'  => 'sale',
            'source_id'    => $sale['id'],
            'reference_no' => $sale['reference_no'],
            'description'  => $description,
            'debit_paisa'  => $debit,
            'credit_paisa' => $credit,
            'created_by'   => $user_id,
        ));
    }

    /**
     * @return array customer (row|null), lines, subtotal, discount, total,
     *               received, due, payment_status, notes (amounts in paisa)
     */
    private function validate(array $input)
    {
        $errors = array();

        // Customer (optional = walk-in)
        $customer = NULL;
        $raw_cust = $this->str($input, 'customer_id');
        if ($raw_cust !== '') {
            $customer = ctype_digit($raw_cust) ? $this->CI->Customer_model->find((int) $raw_cust) : NULL;
            if ( ! $customer) {
                $errors['customer_id'] = 'Customer not found.';
            } elseif ($customer['status'] !== 'active') {
                $errors['customer_id'] = $customer['name'] . ' is inactive and cannot be used for new sales.';
                $customer = NULL;
            }
        }

        // Lines
        $items = isset($input['items']) && is_array($input['items']) ? $input['items'] : array();
        $lines = array();
        if ( ! $items) {
            $errors['items'] = 'Add at least one item.';
        } elseif (count($items) > self::MAX_LINES) {
            $errors['items'] = 'A sale can have at most ' . self::MAX_LINES . ' lines.';
        } else {
            $ids = array();
            foreach ($items as $line) {
                if (is_array($line) && isset($line['product_id']) && ctype_digit((string) $line['product_id'])) {
                    $ids[] = (int) $line['product_id'];
                }
            }
            $products = $this->CI->Sale_model->products_by_ids($ids);
            $subtotal = 0;

            foreach ($items as $key => $line) {
                $key  = (int) $key;
                $name = 'items[' . $key . ']';
                $line = is_array($line) ? $line : array();
                $pid  = isset($line['product_id']) ? (int) $line['product_id'] : 0;

                if ($this->str($line, 'product_id') === '') {
                    // Custom item: not in the product list. Name, qty and price
                    // are typed on the bill; it has no stock and no known cost.
                    $item_name = preg_replace('/\s+/u', ' ', $this->str($line, 'name'));
                    if ($item_name === '') {
                        $errors[$name . '[name]'] = 'Enter the item name.';
                    } elseif (mb_strlen($item_name) > self::MAX_ITEM_NAME) {
                        $errors[$name . '[name]'] = 'Item name can be at most ' . self::MAX_ITEM_NAME . ' characters.';
                    }
                    $product = array('id' => NULL, 'name' => $item_name, 'unit' => '',
                                     'selling_price' => NULL, 'purchase_price' => NULL, 'status' => 'active');
                } elseif ( ! isset($products[$pid])) {
                    $errors[$name . '[product_id]'] = 'Product not found.';
                    continue;
                } else {
                    $product = $products[$pid];
                    if ($product['status'] !== 'active') {
                        $errors[$name . '[product_id]'] = $product['name'] . ' is inactive.';
                        continue;
                    }
                }

                $qty = qty_to_milli($this->str($line, 'qty'));
                if ($qty === NULL || $qty === 0 || $qty > self::MAX_QTY_MILLI) {
                    $errors[$name . '[qty]'] = 'Enter a quantity above 0 (max 3 decimals).';
                }
                $price = money_to_paisa($this->str($line, 'unit_price'));
                if ($this->str($line, 'unit_price') === '' || $price === NULL || $price > self::MAX_AMOUNT_PAISA) {
                    $errors[$name . '[unit_price]'] = 'Enter a price of 0 or more.';
                }
                if (isset($errors[$name . '[qty]']) || isset($errors[$name . '[unit_price]']) || isset($errors[$name . '[name]'])) {
                    continue;
                }

                $list  = $product['selling_price'] === NULL ? 0 : money_to_paisa($product['selling_price']);
                $total = line_total_paisa($qty, $price);
                $subtotal += $total;
                $lines[] = array(
                    'product'    => $product,
                    'qty'        => $qty,
                    'price'      => $price,
                    'list_price' => $list,
                    'overridden' => $product['selling_price'] !== NULL && $price !== $list,
                    'total'      => $total,
                );
            }
        }

        if ($errors) {
            throw new App_exception(self::INVALID, $errors);
        }

        if ($subtotal > self::MAX_AMOUNT_PAISA) {
            throw new App_exception('The sale total is too large.');
        }

        // Totals
        $discount = $this->money_field($input, 'discount', 0, $errors);
        if ($discount !== NULL && $discount > $subtotal) {
            $errors['discount'] = 'Discount cannot be more than the items total.';
        }
        $total    = $subtotal - (int) $discount;
        $received = $this->money_field($input, 'amount_received', $customer ? 0 : $total, $errors);
        if ($received !== NULL && $received > $total) {
            $errors['amount_received'] = 'Received cannot be more than the sale total. Record extra money as a payment.';
        }
        if ( ! $customer && ! isset($errors['customer_id']) && $received !== NULL && $received < $total) {
            $errors['amount_received'] = 'A walk-in sale must be paid in full. Choose a customer to give udhar.';
        }

        $notes = preg_replace('/\s+/u', ' ', $this->str($input, 'notes'));
        if (mb_strlen($notes) > 255) {
            $errors['notes'] = 'Notes must be 255 characters or fewer.';
        }

        if ($errors) {
            throw new App_exception(self::INVALID, $errors);
        }

        $due = $total - $received;
        return array(
            'customer'       => $customer,
            'lines'          => $lines,
            'subtotal'       => $subtotal,
            'discount'       => $discount,
            'total'          => $total,
            'received'       => $received,
            'due'            => $due,
            'payment_status' => $due === 0 ? 'paid' : ($received > 0 ? 'partial' : 'credit'),
            'notes'          => $notes,
        );
    }

    /**
     * Parse an optional money field; adds to $errors and returns NULL when invalid.
     */
    private function money_field(array $input, $key, $default, array &$errors)
    {
        $raw = $this->str($input, $key);
        if ($raw === '') {
            return $default;
        }
        $paisa = money_to_paisa($raw);
        if ($paisa === NULL) {
            $errors[$key] = 'Enter an amount of 0 or more, with at most 2 decimals.';
        }
        return $paisa;
    }

    private function str(array $input, $key)
    {
        return isset($input[$key]) && is_string($input[$key]) ? trim($input[$key]) : '';
    }
}
