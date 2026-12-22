# jpautoparts

Website of JP Auto Parts, Toronto. Plain PHP, no build step. Pushing to `main` deploys to Plesk.

- `index.php`: routes. Pages are in `lib/pages`, shared parts in `lib/layout.php`.
- `lib/data.php`: catalogue import and vehicle matching.
- `lib/vehicles`: years, makes and models for the vehicle search.
- `assets`: styles, script, photos (Unsplash licence) and Barlow fonts (OFL).

## Price list
The price list is not in this repository. Put the store test HTML file in the folder
`jpautoparts-data`, next to the website folder on the server. The site imports it on the next visit.
Upload a newer file to refresh the prices.
