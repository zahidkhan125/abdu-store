-- WhatsApp messages in Roman Urdu.
-- Only messages still equal to the old English defaults are replaced;
-- messages you changed on the Settings page are kept.
--   mysql -u root store_db < database/upgrades/006_whatsapp_roman_urdu.sql
USE `store_db`;

UPDATE `store_settings`
   SET `setting_value` = 'Assalam-o-Alaikum {{customer_name}},\n\n{{store_name}} se khareedari karne ka shukriya.\n\nAap ki khareedari ki tafseel ({{reference_no}}):\n\n{{item_list}}\n\nKul bill: Rs. {{sale_amount}}\nWusool raqam: Rs. {{received_amount}}\nPichla udhar: Rs. {{previous_balance}}\n\nAap ka kul baqaya udhar: Rs. {{current_balance}}\n\nShukriya!'
 WHERE `setting_key` = 'whatsapp_sale_template'
   AND `setting_value` = 'Assalam-o-Alaikum {{customer_name}},\n\nThank you for shopping at {{store_name}}.\n\nYour purchase details ({{reference_no}}):\n\n{{item_list}}\n\nPurchase Total: Rs. {{sale_amount}}\nAmount Received: Rs. {{received_amount}}\nPrevious Outstanding: Rs. {{previous_balance}}\n\nYour Current Outstanding Balance: Rs. {{current_balance}}\n\nThank you!';

UPDATE `store_settings`
   SET `setting_value` = 'Assalam-o-Alaikum {{customer_name}},\n\nAap ki Rs. {{payment_amount}} ki adaigi wusool ho gayi hai ({{reference_no}}).\n\nPichla baqaya: Rs. {{previous_balance}}\nAdaigi wusool: Rs. {{payment_amount}}\nBaqi udhar: Rs. {{current_balance}}\n\nShukriya!\n{{store_name}}'
 WHERE `setting_key` = 'whatsapp_payment_template'
   AND `setting_value` = 'Assalam-o-Alaikum {{customer_name}},\n\nWe have received your payment of Rs. {{payment_amount}} ({{reference_no}}).\n\nPrevious Balance: Rs. {{previous_balance}}\nPayment Received: Rs. {{payment_amount}}\nRemaining Balance: Rs. {{current_balance}}\n\nThank you!\n{{store_name}}';

UPDATE `store_settings`
   SET `setting_value` = 'Assalam-o-Alaikum {{customer_name}},\n\n{{store_name}} ki taraf se yaad-dehani.\nAap ka baqaya udhar Rs. {{current_balance}} hai.\nMeharbani farma kar jald adaigi kar dein.\n\nShukriya!'
 WHERE `setting_key` = 'whatsapp_balance_template'
   AND `setting_value` = 'Assalam-o-Alaikum {{customer_name}},\n\nThis is a reminder from {{store_name}}.\nYour current outstanding balance is Rs. {{current_balance}}.\n\nThank you!';
