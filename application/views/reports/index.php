<?php defined('BASEPATH') OR exit('No direct script access allowed');
$reports = array(
    array('reports/daily', 'fa-calendar-day', 'Daily sales & collections',
          'Sales, discount, cash taken, udhar given and payments received, day by day.'),
    array('reports/products', 'fa-chart-line', 'Product sales & profit',
          'Quantity sold and sales of each product, with profit where the purchase price is known.'),
    array('reports/outstanding', 'fa-hand-holding-usd', 'Outstanding udhar',
          'Every customer who owes money, with the last sale and last payment.'),
    array('reports/stock', 'fa-boxes', 'Stock report',
          'Stock in hand, low and out-of-stock products, and stock value at purchase price.'),
);
?>
<div class="row">
    <?php foreach ($reports as $r): ?>
        <div class="col-md-6 mb-3">
            <a href="<?= site_url($r[0]) ?>" class="card h-100 report-link text-reset text-decoration-none">
                <div class="card-body d-flex">
                    <div class="report-icon mr-3"><i class="fas <?= $r[1] ?> fa-fw"></i></div>
                    <div>
                        <div class="h6 font-weight-bold mb-1"><?= e($r[2]) ?></div>
                        <div class="small text-muted"><?= e($r[3]) ?></div>
                    </div>
                </div>
            </a>
        </div>
    <?php endforeach; ?>
</div>
