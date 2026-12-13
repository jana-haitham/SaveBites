# SaveBites testing evidence and scripts

1. Copy the `tests` folder into the root of your SaveBites project (beside `config`, `database`, and `public`).
2. In VS Code Terminal, from the SaveBites root, run:

   `C:\xampp\php\php.exe tests\run_unit_tests.php`

   Or use `php tests/run_unit_tests.php` if PHP is on PATH.
3. Open `tests/MANUAL_TEST_CASES.md` and execute IT-01 to IT-03 and ST-01 on your own XAMPP/MySQL setup.
4. Record real actual results and capture screenshots before changing Not Run to PASS/FAIL.

The supplied unit-test log shows 22 PASS / 0 FAIL from a PHP 8.4.24 CLI run against the project source extracted from the uploaded ZIP. It does not mean the user's local XAMPP/MySQL setup or browser workflows have been verified.

Paymob/online card-payment tests are intentionally excluded.
