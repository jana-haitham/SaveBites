SaveBites Marketplace Integration Tests

1. Copy the entire integration folder into SaveBites/tests/ so the final path is:
   SaveBites/tests/integration/test_marketplace_integration.php

2. Start Apache and MySQL from XAMPP.
3. Confirm config/database.php points to your SaveBites database.
4. Open VS Code Terminal at the SaveBites project root and run:
   C:\xampp\php\php.exe tests\integration\test_marketplace_integration.php

This test connects the actual PHP marketplace helper functions to the actual MySQL database.
It covers:
- IT-01: available offers are retrieved with the expected fields.
- IT-02: available-offer count matches the number of records retrieved.
- IT-03: searching by an existing offer name returns that offer.
- IT-04: filtering by an existing supported category returns only that category.

Safety: the file uses SELECT queries only. It does not modify the website or database.
If there are no available offers, IT-03 and/or IT-04 may show NOT RUN instead of PASS. Add/ensure a test offer through the normal website workflow, then rerun.
Do not record NOT RUN as PASS.
