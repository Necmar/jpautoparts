# jpautoparts

Website of JP Auto Parts, Toronto. Plain PHP, no build step. Pushing to `main` deploys to Plesk.

- `index.php`: routes. Pages are in `lib/pages`, shared parts in `lib/layout.php`.
- `lib/data.php`: catalogue import and vehicle matching.
- `assets`: styles, script, photos (Unsplash licence) and Barlow fonts (OFL).

## Price list
The price list is not in this repository. Put the store test HTML file in the folder
`jpautoparts-data`, next to the website folder on the server. The site imports it on the next visit.
Upload a newer file to refresh the prices.

The product names are made from the price list text by `lib/names.php`. After a change in those rules, raise
the number in `DB_FILE` (`lib/data.php`) and the site imports the price list again.

## Requests
`lib/send.php` mails the forms to `LEAD_TO` and keeps a copy for 180 days in `jpautoparts-data/requests.sqlite`,
outside the website folder.

## Prices, cost and margin
`lib/pricing.php`: three price levels, own discounts per customer, cost prices and the minimum margin. Cost prices come
from a CSV (`jpautoparts-data/costs.sqlite`), otherwise from an estimate per product group. Only admins may see cost,
profit and margin: never print them on a page for visitors or customers.

## Email and invoices
`lib/mail.php` has one layout for all emails. `lib/invoices.php` makes a PDF invoice when an order gets the status
Completed and keeps it in `jpautoparts-data/invoices`. `lib/credits.php` has payments and credit notes. `lib/delivery.php` has
the delivery costs and the pages with rules: the texts in it are drafts until an admin approves them on `/admin/delivery`. The PDF is made with FPDF (`lib/fpdf`, free licence).

## Business accounts
`lib/auth.php`: log in. `lib/orders.php`: orders. `lib/admin.php`: the admin and the rights of employees, see `can()` and `may()`. Everything is in `jpautoparts-data/accounts.sqlite`.
The first admin asks for a link on `/login` with the address in `LEAD_TO`. If that mail does not arrive, the link
is also in `jpautoparts-data/admin-login-link.txt`. New price lists are uploaded on `/admin/prices`.
