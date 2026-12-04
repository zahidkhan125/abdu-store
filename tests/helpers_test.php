<?php
define('BASEPATH', 1);
require __DIR__ . '/../application/helpers/money_helper.php';
require __DIR__ . '/../application/helpers/phone_helper.php';
$fail = 0;
function check($label, $got, $want) { global $fail; $ok = $got === $want; if (!$ok) $fail++; printf("%-4s %-40s got=%s\n", $ok?'ok':'FAIL', $label, var_export($got, true)); }
check('paisa "1,500.5"', money_to_paisa('1,500.5'), 150050);
check('paisa "0.1"+"0.2"', money_to_paisa('0.1') + money_to_paisa('0.2'), money_to_paisa('0.3'));
check('paisa "12.345" invalid', money_to_paisa('12.345'), NULL);
check('paisa "-5" rejected', money_to_paisa('-5'), NULL);
check('paisa "abc" invalid', money_to_paisa('abc'), NULL);
check('decimal 150050', paisa_to_decimal(150050), '1500.50');
check('decimal 5', paisa_to_decimal(5), '0.05');
check('qty "0.25"', qty_to_milli('0.25'), 250);
check('line 0.250kg x 333.33', paisa_to_decimal(line_total_paisa(250, 33333)), '83.33');
check('line 3 x 45.50', paisa_to_decimal(line_total_paisa(3000, 4550)), '136.50');
check('line 1.5 x 0.03 (half-up)', line_total_paisa(1500, 3), 5);
check('format 1234567.5', format_money('1234567.50'), 'Rs. 1,234,567.50');
check('format 1500.00', format_money('1500.00'), 'Rs. 1,500');
check('mobile 0300-1234567', normalize_pk_mobile('0300-1234567'), '923001234567');
check('mobile +92 300 1234567', normalize_pk_mobile('+92 300 1234567'), '923001234567');
check('mobile 00923001234567', normalize_pk_mobile('00923001234567'), '923001234567');
check('mobile 3001234567', normalize_pk_mobile('3001234567'), '923001234567');
check('mobile landline 0421234567', normalize_pk_mobile('0421234567'), NULL);
check('mobile too short', normalize_pk_mobile('030012345'), NULL);
check('display', format_pk_mobile('923001234567'), '0300-1234567');
echo $fail ? "$fail FAILED\n" : "ALL PASSED\n";
