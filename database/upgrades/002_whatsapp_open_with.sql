-- How WhatsApp messages are opened: auto | web | app | wame
--   auto = WhatsApp app on phones, WhatsApp Web on computers (default)
--   web  = https://web.whatsapp.com/send
--   app  = whatsapp://send (installed WhatsApp app)
--   wame = https://wa.me (redirects to api.whatsapp.com, blocked on some networks)
--   mysql -u root store_db < database/upgrades/002_whatsapp_open_with.sql
USE `store_db`;
INSERT IGNORE INTO `store_settings` (`setting_key`, `setting_value`) VALUES ('whatsapp_open_with', 'auto');
