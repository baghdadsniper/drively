# Drively — social media kit

Screenshots captured on 20 December 2026 from the local XAMPP build (PHP 8 + MySQL). Card images are in `cards/` in this kit and in `docs/assets/social/` in the GitHub repository.

## LinkedIn

Drively is a car rental application built with PHP 8 and MySQL, covering the full journey from availability search to return across four Egyptian offices.

Behind the screens are 11 tables in third normal form. Availability is an interval check against reservations and maintenance, and a new booking locks the car row with SELECT ... FOR UPDATE before re-checking it. A 30% deposit is recorded at booking, and later payments are rows in an append-only ledger, so the balance is always derived rather than overwritten. Pickup and return update the car's current status and write a CarStatusLog entry in the same transaction. Staff also get four SQL reports — reservations in a period, car status on a day, a customer's reservations and daily payments — each exportable to CSV.

Screenshots, report and code: https://baghdadsniper.github.io/drively/

#PHP #MySQL #DatabaseDesign #WebDevelopment #CarRental

## Facebook

Drively is a car rental web app built with PHP 8 and MySQL for four Egyptian offices. Customers can search the fleet by office and dates, compare daily rates and reserve with a 30% deposit. Staff handle pickup, return, late fees, cancellations and payments, and each status change is recorded in a status log inside the same transaction. Four SQL reports cover reservations, car status, customer bookings and daily payments, with CSV export.

Try the code and read the report: https://baghdadsniper.github.io/drively/

#PHP #MySQL #StudentProject

## Carousel

Upload the five 1080 × 1080 slides in this order:

1. `carousel-01-cover-1080x1080.png` — Cover: Drively, "Car rental from search to return", with the home page.
2. `carousel-02-feature-1-1080x1080.png` — Feature 1: Find and reserve a car, with the Fiat Tipo detail page and its 30% deposit.
3. `carousel-03-feature-2-1080x1080.png` — Feature 2: Run the whole rental lifecycle, with staff reservation #00001 and its payment rows.
4. `carousel-04-feature-3-1080x1080.png` — Feature 3: Reports for the business, with the staff Reports page and report R1.
5. `carousel-05-closing-1080x1080.png` — Closing: Built with PHP 8, PDO and MySQL, the stack and the repository address.

## Alt text

- linkedin-1200x627.png: Drively LinkedIn card: the headline Car rental, from search to return, three facts about offices, roles and SQL reports, and the fleet page with filters and car cards.
- facebook-1200x630.png: Drively Facebook card: the headline Car rental, from search to return, three facts about offices, roles and SQL reports, and the fleet page with filters and car cards.
- carousel-01-cover-1080x1080.png: Drively carousel cover: the word Drively in large serif type above the home page with a red Toyota Camry and a booking bar set to Alexandria Downtown.
- carousel-02-feature-1-1080x1080.png: Drively feature slide: Find and reserve a car, beside the Fiat Tipo detail page showing its daily rate, 30% deposit and Sign in to reserve button.
- carousel-03-feature-2-1080x1080.png: Drively feature slide: Run the whole rental lifecycle, beside staff reservation 00001 marked Returned with its payment rows and zero balance.
- carousel-04-feature-3-1080x1080.png: Drively feature slide: Reports for the business, beside the staff Reports page with four report tabs, a date range and Export CSV buttons.
- carousel-05-closing-1080x1080.png: Drively closing slide: Built with PHP 8, PDO and MySQL, a four-item stack list, the GitHub repository address baghdadsniper/drively and source code and project report.
