# Users & Auth

> [!IMPORTANT]
> **BA 3103 · Group 3** owns this module.

## Team — Group 3
| | |
| --- | --- |
| Group GitHub account | @IvanAnes25 |
| Members | 3 (names are in the class tracker) |

## Scope
Registration, login/logout, password reset, roles (customer/admin), profile, and saved addresses. Every other module depends on this one.

## Progress
**Difficulty:** Medium · starter about 25% done

> [!NOTE]
> **Already done in the starter: do not rebuild these.** Read this code first; your work builds on it.
>
> - [x] Login, register, logout
> - [x] `admin` middleware
> - [x] `addresses` table and `Address` model
> - [x] `UserService::find()` and `currentUser()`

**Your work: Must items (graded)**
- [ ] 1. Forgot password and reset password pages (table `password_reset_tokens` exists; mail goes to the log)
- [x] 2. Profile page: edit name, email and password
- [x] 3. Address book: list, add, edit, delete, set one default
- [ ] 4. `UserService::getDefaultAddress()` (Orders team and Shipping team need this) + feature tests for login, register and addresses

**Your work: Stretch items (bonus, after all Musts)**
- [ ] Email verification
- [ ] Admin user list with role change

## Interface provided — `App\Contracts\UserServiceInterface`
| Method | Parameters | Returns | Status |
| --- | --- | --- | --- |
| `find` | `int $id` | `?User` | Done |
| `currentUser` | — | `?User` | Done |
| `getDefaultAddress` | `int $userId` | `?Address` | Done |

## Events
- Fires: none
- Listens to: none

## Dependencies used
None.

## Database
| Table | Columns | Migration file |
| --- | --- | --- |
| `users` (core) | id, name, email, password, role | `database/migrations/0001_01_01_000000_create_users_table.php` |
| `addresses` | user_id, recipient, phone, street, barangay, city, province, region, postal_code, is_default | `database/migrations/2026_01_02_000100_create_addresses_table.php` |

## Routes
| Method | URI | Controller@action | Middleware |
| --- | --- | --- | --- |
| GET/POST | `/login` | `AuthController@showLogin` / `login` | guest |
| GET/POST | `/register` | `AuthController@showRegister` / `register` | guest |
| POST | `/logout` | `AuthController@logout` | auth |
| GET | `/account/addresses` | `AddressController@index` | auth |
| GET/POST | `/account/addresses/create`, `/account/addresses` | `AddressController@create` / `store` | auth |
| GET/PUT | `/account/addresses/{address}/edit`, `/account/addresses/{address}` | `AddressController@edit` / `update` | auth |
| DELETE | `/account/addresses/{address}` | `AddressController@destroy` | auth |
| GET/PUT | `/account` | `ProfileController@edit` / `update` | auth |
| PUT | `/account/password` | `ProfileController@updatePassword` | auth |

## Setup and testing
- Seeded accounts: `admin@shop.test` / `password`, `customer@shop.test` / `password`
- Manual test: register a new account, log out, log in again, open `/admin` as the customer (expect 403)
- Automated tests: `php artisan test --filter=AddressBookTest` and `--filter=UserDefaultAddressTest` and `--filter=ProfileTest`

## Changelog
| Date | Change | PR # | Author |
| --- | --- | --- | --- |
| | Starter code from instructor | — | Instructor |
| 2026-12-02 | Implement getDefaultAddress with tests | #38 | Sonn Ivan Añes |
| 2026-12-03 | Address book: list, add, edit, delete, default, with tests | TBD | Sonn Ivan Añes |
| 2026-12-03 | Profile page (name, email, password), with tests | #41 | Sonn Ivan Añes |