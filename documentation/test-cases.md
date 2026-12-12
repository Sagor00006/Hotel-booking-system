# Test Cases — StaySafe

| ID | Test Case | Expected Result | Status |
|---|---|---|---|
| TC-01 | Register new customer & login | Account created with hashed password; redirects to home | Pass |
| TC-02 | Login as owner (`rahim@staysafe.bd`) | Redirects to `pages/owner-dashboard.php` | Pass |
| TC-03 | Filter hotels by destination & max price | AJAX returns matching JSON hotels without page reload | Pass |
| TC-04 | Book room with `check_out <= check_in` | Server rejects and shows date validation error | Pass |
| TC-05 | Book same room for overlapping dates | Transaction detects overlap and blocks double booking | Pass |
| TC-06 | Demo card payment | Saves only `card_last4`, marks booking `confirmed` | Pass |
| TC-07 | Cancel upcoming booking | Updates booking status to `cancelled` | Pass |
| TC-08 | Customer tries to open `owner-dashboard.php` | Redirects to home with unauthorized message | Pass |
