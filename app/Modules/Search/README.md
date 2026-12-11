# Search & Filters

> [!IMPORTANT]
> **BA 3103 · Group 2** owns this module.
> Your group also owns **Product Catalog** (`app/Modules/Catalog`).
> **Graded for your group:** Must 1–2 in this module and Must 1–2 in Product Catalog. Must 3–4 in both modules count as Stretch (bonus).

## Team — Group 2
| | |
| --- | --- |
| Group GitHub account | @SheenaLei |
| Members | 3 (names are in the class tracker) |

## Scope
Keyword search, filters (category, price range, rating), sorting, pagination, and suggestions while typing for products. Reads the `products` table; owns no tables.

## Progress
**Difficulty:** Easy · starter about 25% done

> [!NOTE]
> **Already done in the starter: do not rebuild these.** Read this code first; your work builds on it.
>
> - [x] `/search?q=` keyword search on name and description
> - [x] Paginated results page

**Your work: Must items (graded)**
- [x] 1. Category filter
- [x] 2. Price range filter (min, max)
- [ ] 3. Sorting: price low–high, high–low, newest
- [ ] 4. Filter inputs that keep their values, validated in `SearchController` + feature tests combining filters

**Your work: Stretch items (bonus, after all Musts)**
- [ ] Rating filter using Reviews team's reviews
- [x] Search suggestions while typing

## Interface provided — `App\Contracts\SearchServiceInterface`
| Method | Parameters | Returns | Status |
| --- | --- | --- | --- |
| `search` | `string $query, array $filters, int $perPage = 12` | `LengthAwarePaginator` of `Product` | Keyword, category, and optional min_price/max_price supported; rating and sorting pending on this branch |

The optional `min_price` and `max_price` filters apply inclusive bounds independently or together. Null or blank bounds are ignored. Results include only active products and pagination retains query parameters. The shared interface signature is unchanged.

Suggestions use the module-local `SearchService::suggestions(string $query): array` method, returning up to eight product names. The shared `SearchServiceInterface` is unchanged.

## Events
- Fires: none
- Listens to: none

## Dependencies used
| Module | Interface / method | Why |
| --- | --- | --- |
| Catalog team | `Product`, `Category` models | Data being searched |
| Reviews team | `ReviewServiceInterface::getAverageRating` or `reviews` table | Rating filter |

## Database
None.

## Routes
| Method | URI | Controller@action | Middleware |
| --- | --- | --- | --- |
| GET | `/search` | `SearchController@index` | — |
| GET | `/search/suggestions?q=ba` | `SearchController@suggestions` (JSON) | — |

## Setup and testing
- Manual test: `/search?q=coffee`
- Category filter: select a category on `/search`; leave the keyword blank to list its active products, or enter a keyword to combine both conditions. All categories removes the category restriction.
- Inputs: optional `category_id` must be an integer referencing an existing category. The dropdown retains its selection, invalid input shows a validation error, and pagination keeps the query parameters.
- Automated tests: `php artisan test tests/Feature/Search/CategoryFilterTest.php` (6 passed, 45 assertions: active category results and retained selection, keyword combination, all categories, invalid input, pagination, no matches).
- Price filter manual test: open `/search?min_price=200&max_price=400` with seeded data. Verify four results priced within the range and retained input values.
- Open bounds: leave either price field blank to apply only the other bound; leave both blank for normal keyword search. Zero and equal bounds are accepted.
- Validation: price bounds must be numeric, at least zero, at most 99999999.99, and have no more than two decimal places. If both are supplied, maximum must be at least minimum. The optional keyword must be a string of at most 255 characters.
- Invalid input redirects back with validation messages and submitted values retained. Existing results on the returned page correspond to its previous valid URL.
- Validation manual test: submit minimum `500` and maximum `400`. Verify the range error and retained inputs. Valid range and reversed-range behavior were manually verified.
- Automated price tests: `php artisan test tests/Feature/Search/PriceFilterTest.php` — 10 passed, 104 assertions. Covers inclusive and open bounds, zero and decimals, keyword name/description matching, inactive products, invalid values, retained inputs, and pagination.
- Historical suite before integrating the other feature: `php artisan test` — 72 passed, 1 skipped integration test, 339 assertions (2026-12-11). Other pending feature branches are not included.
- Suggestions endpoint: `GET /search/suggestions?q=ba` returns `{"suggestions":["Abaca Placemat Set", ...]}`. Guests may access it. Only active product names are matched; descriptions are not used.
- Validation: optional string `q`, maximum 100 characters. Missing, blank, and queries shorter than two characters return an empty list; arrays and overlong input return HTTP 422 when JSON is requested.
- Matching: trims surrounding whitespace, matches names without regard to ASCII letter case, returns distinct names in alphabetical order, and limits the response to eight names. SQL wildcard characters `%`, `_`, and the escape character `!` are treated literally.
- Search box: native datalist suggestions are fetched after a 250 ms typing delay. New input aborts the previous request and ignores stale responses. Names are assigned as option values without HTML insertion. Composition input is supported; normal form submission still works if suggestions fail or JavaScript is unavailable.
- Manual test: start the app with `php artisan serve` and open `/search`. Type `ba` without submitting; verify the suggestions dropdown. Choose `Bayong Tote Bag`, press Search, and verify its matching result. Also try a single character and an unmatched query. Browser typing and selection were manually verified.
- Automated suggestions tests: `php artisan test tests/Feature/Search/SuggestionsTest.php` — 9 passed, 50 assertions. Covers active-only matching, case and whitespace, input lengths, invalid input, distinct alphabetical results, limit, literal wildcards, no matches, form rendering, and normal search after selection.
- Historical suite before integrating the other feature: `php artisan test` — 71 passed, 1 skipped integration test, 285 assertions (2026-12-10). Pending Catalog PRs are not included in this branch.

## Changelog
| Date | Change | PR # | Author |
| --- | --- | --- | --- |
| | Starter code from instructor | — | Instructor |
| 2026-12-10 | Implement Must 1: category filter query, category validation, dropdown with retained selection and errors, pagination preservation, and 6 feature tests | #49 | @SheenaLei |
| 2026-12-11 | Implement price range filtering with inclusive optional bounds, controller validation, retained form inputs, pagination query preservation, and ten feature tests | #66 | John Kester Benitez (@JohnKesterBenitez) |
| 2026-12-10 | Add search suggestions while typing: validated JSON endpoint, active-product name matching, bounded results, debounced native datalist, and nine feature tests | #64 | JOHN MARIE GOMEZ (@24-77400-design) |
