<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Business rules for products and categories. Throws App_exception
 * (field => message) on invalid input.
 */
class Product_service
{
    const INVALID = 'Please correct the highlighted fields.';

    /** @var CI_Controller */
    protected $CI;

    public function __construct()
    {
        $this->CI =& get_instance();
        $this->CI->load->model('Product_model');
        $this->CI->load->library('Stock_service');
    }

    /* ------------------------------------------------------------------
     * Products
     * ------------------------------------------------------------------ */

    /**
     * @return int new product id
     */
    public function create(array $input, $user_id)
    {
        $errors  = array();
        $opening = 0;
        $raw     = $this->str($input, 'opening_stock');
        if ($raw !== '') {
            $opening = qty_to_milli($raw);
            if ($opening === NULL) {
                $errors['opening_stock'] = 'Enter a quantity of 0 or more, with at most 3 decimals.';
            }
        }
        $data = $this->validate($input, 0, $errors);

        return $this->guard_duplicate(function () use ($data, $opening, $user_id) {
            return db_transaction(function () use ($data, $opening, $user_id) {
                $data['created_by'] = (int) $user_id;
                $data['stock_qty']  = $data['track_stock'] ? '0.000' : NULL;
                $id = $this->CI->Product_model->insert($data);

                if ($data['track_stock'] && $opening > 0) {
                    $this->CI->stock_service->move(array(
                        'product_id' => $id,
                        'qty_milli'  => $opening,
                        'reason'     => 'opening',
                        'notes'      => 'Opening stock',
                        'created_by' => $user_id,
                    ));
                }
                return $id;
            });
        });
    }

    public function update($id, array $input)
    {
        $product = $this->find_or_fail($id);
        $data    = $this->validate($input, $product['id']);

        // Turning tracking on for the first time starts the count at zero.
        if ($data['track_stock'] && $product['stock_qty'] === NULL) {
            $data['stock_qty'] = '0.000';
        }
        $this->guard_duplicate(function () use ($product, $data) {
            $this->CI->Product_model->update($product['id'], $data);
        });
    }

    /**
     * @return string the new status
     */
    public function toggle_status($id)
    {
        $product = $this->find_or_fail($id);
        $status  = $product['status'] === 'active' ? 'inactive' : 'active';
        $this->CI->Product_model->update($product['id'], array('status' => $status));
        return $status;
    }

    /**
     * Manual stock correction (count, damage, new delivery...).
     *
     * @return string new stock as DECIMAL string
     */
    public function adjust_stock($id, array $input, $user_id)
    {
        $product = $this->find_or_fail($id);
        if ((int) $product['track_stock'] !== 1) {
            throw new App_exception('Stock is not tracked for this product. Turn on "Track stock" first.');
        }

        $errors    = array();
        $direction = $this->str($input, 'direction');
        $qty       = qty_to_milli($this->str($input, 'qty'));
        $notes     = $this->str($input, 'notes');

        if ( ! in_array($direction, array('in', 'out'), TRUE)) {
            $errors['direction'] = 'Choose add or remove.';
        }
        if ($qty === NULL || $qty === 0) {
            $errors['qty'] = 'Enter a quantity greater than 0, with at most 3 decimals.';
        }
        if ($notes === '') {
            $errors['notes'] = 'Please give a reason.';
        } elseif (mb_strlen($notes) > 255) {
            $errors['notes'] = 'Reason must be 255 characters or fewer.';
        }
        if ($errors) {
            throw new App_exception(self::INVALID, $errors);
        }

        $result = db_transaction(function () use ($product, $direction, $qty, $notes, $user_id) {
            return $this->CI->stock_service->move(array(
                'product_id' => $product['id'],
                'qty_milli'  => $direction === 'in' ? $qty : -$qty,
                'reason'     => 'adjustment',
                'notes'      => $notes,
                'created_by' => $user_id,
            ));
        });
        return milli_to_decimal($result['qty_after']);
    }

    private function find_or_fail($id)
    {
        $product = $this->CI->Product_model->find($id);
        if ( ! $product) {
            throw new App_exception('Product not found.');
        }
        return $product;
    }

    /**
     * @return array clean column => value for the products table
     */
    private function validate(array $input, $except_id, array $errors = array())
    {
        $name = preg_replace('/\s+/u', ' ', $this->str($input, 'name'));
        if ($name === '') {
            $errors['name'] = 'Name is required.';
        } elseif (mb_strlen($name) > 150) {
            $errors['name'] = 'Name must be 150 characters or fewer.';
        } elseif ($this->CI->Product_model->id_by_name($name, $except_id) !== NULL) {
            $errors['name'] = 'A product with this name already exists.';
        }

        $category_id = NULL;
        $raw_cat     = $this->str($input, 'category_id');
        if ($raw_cat !== '') {
            $cat = ctype_digit($raw_cat) ? $this->CI->Product_model->find_category((int) $raw_cat) : NULL;
            if ( ! $cat) {
                $errors['category_id'] = 'Choose a valid category.';
            } else {
                $category_id = (int) $cat['id'];
            }
        }

        $unit  = $this->str($input, 'unit');
        $units = $this->CI->config->item('product_units');
        if ( ! isset($units[$unit])) {
            $errors['unit'] = 'Choose a unit.';
        }

        $selling = NULL;
        if ($this->str($input, 'selling_price') !== '') {
            $selling = money_to_paisa($this->str($input, 'selling_price'));
            if ($selling === NULL) {
                $errors['selling_price'] = 'Enter a price of 0 or more, with at most 2 decimals.';
            }
        }

        $purchase = NULL;
        if ($this->str($input, 'purchase_price') !== '') {
            $purchase = money_to_paisa($this->str($input, 'purchase_price'));
            if ($purchase === NULL) {
                $errors['purchase_price'] = 'Enter a price of 0 or more, with at most 2 decimals.';
            }
        }

        if ($errors) {
            throw new App_exception(self::INVALID, $errors);
        }

        return array(
            'name'           => $name,
            'category_id'    => $category_id,
            'unit'           => $unit,
            'selling_price'  => $selling === NULL ? NULL : paisa_to_decimal($selling),
            'purchase_price' => $purchase === NULL ? NULL : paisa_to_decimal($purchase),
            'track_stock'    => $this->str($input, 'track_stock') === '1' ? 1 : 0,
        );
    }

    /* ------------------------------------------------------------------
     * Categories
     * ------------------------------------------------------------------ */

    /**
     * Create (id = 0) or rename a category.
     *
     * @return int category id
     */
    public function save_category($id, array $input)
    {
        $name = preg_replace('/\s+/u', ' ', $this->str($input, 'name'));
        $error = NULL;
        if ($name === '') {
            $error = 'Name is required.';
        } elseif (mb_strlen($name) > 100) {
            $error = 'Name must be 100 characters or fewer.';
        } elseif ($this->CI->Product_model->category_id_by_name($name, $id) !== NULL) {
            $error = 'A category with this name already exists.';
        }
        if ($error !== NULL) {
            throw new App_exception($error, array('name' => $error));
        }

        return $this->guard_duplicate(function () use ($id, $name) {
            if ((int) $id === 0) {
                return $this->CI->Product_model->insert_category(array('name' => $name));
            }
            if ( ! $this->CI->Product_model->find_category($id)) {
                throw new App_exception('Category not found.');
            }
            $this->CI->Product_model->update_category($id, array('name' => $name));
            return (int) $id;
        });
    }

    /**
     * @return string the new status
     */
    public function toggle_category($id)
    {
        $cat = $this->CI->Product_model->find_category($id);
        if ( ! $cat) {
            throw new App_exception('Category not found.');
        }
        $status = $cat['status'] === 'active' ? 'inactive' : 'active';
        $this->CI->Product_model->update_category($cat['id'], array('status' => $status));
        return $status;
    }

    /* ------------------------------------------------------------------ */

    private function str(array $input, $key)
    {
        return isset($input[$key]) && is_string($input[$key]) ? trim($input[$key]) : '';
    }

    /**
     * Run $fn; a UNIQUE-index clash (another counter saved the same name a
     * moment ago) becomes a friendly field error.
     */
    private function guard_duplicate(callable $fn)
    {
        try {
            return $fn();
        } catch (Db_exception $e) {
            if ($e->getCode() === 1062) {
                throw new App_exception(self::INVALID, array('name' => 'This name is already in use.'));
            }
            throw $e;
        }
    }
}
