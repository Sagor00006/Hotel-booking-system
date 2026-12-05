# Initial Test Cases

| ID | Test | Expected result |
|---|---|---|
| TC01 | Open homepage | Homepage loads |
| TC02 | Open hotel listing | Hotels are displayed |
| TC03 | Search an existing city | Matching hotels are displayed |
| TC04 | Search an unknown city | No matching hotels message appears |
| TC05 | Register with valid details | Account is created |
| TC06 | Register with an existing email | Duplicate account is rejected |
| TC07 | Register with invalid email | Validation message appears |
| TC08 | Login with correct details | User is logged in |
| TC09 | Login with incorrect details | Error message appears |
| TC10 | Logout | Session ends and homepage opens |
| TC11 | Open an existing hotel | Hotel details and available rooms appear |
| TC12 | Open an invalid hotel ID | Hotel not found message appears |

## Testing note
Run these tests after importing the database and starting Apache and MySQL in XAMPP.
