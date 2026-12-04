POS SYSTEM v2 (PHP + MySQL)  -  works on WAMP / XAMPP
==========================================================
INSTALL
1. Copy the folder "pos" to C:\wamp64\www\
2. Start WAMP (Apache + MySQL, green icon).
3. If your MySQL has a password, edit config.php (DB_USER / DB_PASS).
4. Open http://localhost/pos/install.php  -> fill the form -> Install.
5. Delete install.php, then log in at http://localhost/pos/

ROLES
 Cashier : POS, own sales, customers, own cash shift
 Manager : + dashboard, products, stock, purchases, suppliers, expenses, reports, void sales
 Admin   : + users, settings, activity log

POS SHORTCUTS
 F2 search/barcode | F4 hold bill | F6 recall | F8 clear | F9 complete sale
 Barcode scanner: click the search box, scan, it adds the item automatically.

TIPS
 - Settings page: shop name, currency, tax %, receipt footer, cashier discount limit, loyalty points.
 - Receipt prints on 80mm thermal printers (set it as the browser default printer, enable pop-ups for the site).
 - Back up the database regularly (phpMyAdmin -> Export).
Requires PHP 8.0+ and MySQL 5.7+/MariaDB 10.3+.
