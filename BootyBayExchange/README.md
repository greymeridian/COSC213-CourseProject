# Booty Bay Exchange — Native LAMP Web Application

*Time is money, friend!*

## 1. Owner

- **Name:** Ronald J.L. Lorette
- **Student ID:** 300294189

## 2. Live Server Access & Test Credentials

- **GCP Static External IP:** 136.67.16.140
- **Live HTTPS URL:** https://bootybayexchange.strangled.net/

Dedicated test account credentials will be provided in the private
course submission and excluded from the public repository.

## 3. Features & Technical Highlights

### Business Process Overview

Booty Bay Exchange is an independent auction house monitoring and
market intelligence platform for World of Warcraft Forever.

The application retrieves auction house data from the Battle.net API,
aggregates market statistics, and provides historical pricing analysis,
personalized watchlists, and private trading records.

Players can use the application to research market prices, establish
buying and selling targets, and calculate trading performance.

### Database Tables

The normalized relational database contains 16 tables:

| Category | Tables |
| --- | --- |
| Market configuration | `rulesets`, `auction_houses`, `markets` |
| Item metadata | `item_classes`, `item_subclasses`, `items`, `item_variants` |
| Live market data | `market_snapshots`, `market_statistics` |
| Historical market data | `market_history` |
| Accounts and preferences | `users`, `user_preferences` |
| Watchlists | `watchlists`, `watchlist_items` |
| Trading ledger | `trades`, `trade_attachments` |

Primary and foreign key constraints maintain relationships between
market data and user-managed records.

Database creation scripts, reference data, and subsequent schema
migrations are located in the database directory.

### CRUD & File Uploads

Authenticated users can create, view, update, and delete watchlists,
watchlist entries, and trading records.

Transaction screenshots can be uploaded and associated with trading
records. Uploaded files are validated and stored outside the public
document root. Attachment retrieval requires authentication and
ownership verification.

### Multi-Table JOINs, GET Filters & Aggregate Statistics

- Market browser: joins market statistics with item and variant data,
  with GET-based search, filtering, sorting, and pagination.
- Historical analytics: retrieves historical observations and displays
  price and supply trends.
- Watchlists: combines saved item entries with current market prices
  and configured price targets.
- Trading ledger: joins trading records with item and market data and
  supports transaction filtering.
- Dashboard: summarizes personal trading activity and watchlists.

SQL GROUP BY queries are implemented in:

- `src/dashboard.php`: groups watchlist records by watchlist ID and name.
- `src/watchlists.php`: groups watchlist records by watchlist ID, name,
  and creation date.

Market statistics include listing counts, available quantities,
minimum prices, maximum prices, weighted median prices, and weighted
average prices.

### Trading Ledger

The trading ledger supports purchase and sale records, transaction
fees, screenshot attachments, and FIFO acquisition-cost calculations.

Realized profits are calculated using matched purchases and sales.
Unmatched sales are identified separately rather than assigning an
invented acquisition cost.

All monetary values are represented internally as integer copper and
displayed using World of Warcraft gold, silver, and copper denominations.

### Researched Features

**Ronald J.L. Lorette — Battle.net API integration and automated
market data collection**

The application authenticates with the Battle.net API using OAuth 2.0
client credentials. PHP cURL retrieves auction inventories and item
metadata, and a streaming JSON parser processes auction listings.

Conditional HTTP requests avoid downloading and processing unchanged
inventories.

A systemd service and timer automate sequential collection across
60 configured markets, each with commodity and regular auction
endpoints.

The latest inventory is retained separately from historical
observations. Historical observations are recorded when aggregated
market statistics or availability change.

To test this feature, open the Market page, select a populated market,
and inspect the collection timestamp. Select an item to view its
historical price and supply chart.

### Security

- Dedicated least-privilege MySQL account.
- MySQLi prepared statements.
- Password hashing and verification.
- Session-based authentication.
- Server-side authorization and record ownership verification.
- CSRF protection for state-changing requests.
- Input validation and HTML output escaping.
- Post/Redirect/Get handling.
- Validated private file uploads.
- Server-side API credential storage.
- HTTPS deployment.

### Deployment

The application runs inside a PHP 8.5 Apache Docker container behind
the native Apache reverse proxy on Google Cloud Compute Engine.

The container listens on 127.0.0.1:8082 and connects to the native
MySQL server through its Unix domain socket.

Deployment configuration is maintained in Dockerfile, compose.yaml,
and the config directory.

Production credentials are stored in a separate .env file and are
excluded from version control.

## 4. Status & Known Issues

### Working Features

- User registration, authentication, and protected pages.
- Market browsing, item search, filtering, and sorting.
- Item metadata and available item icons.
- Historical price and supply visualization.
- Personalized dashboards and market preferences.
- Watchlist management and price targets.
- Trading ledger and FIFO profit calculations.
- Private transaction screenshot uploads.
- Conditional API collection and systemd scheduling.
- Compact historical market storage.
- HTTPS production deployment.

### Known Issues

- Some items do not have metadata or icons available through the API.
- Market freshness depends on upstream API refresh intervals.
- Historical observations represent advertised market prices and
  available quantities, not confirmed auction sales.
- Historical charts require accumulated observations to show trends.
- The initial automated collection cycle has started successfully,
  but sustained collection performance remains unverified.
- A 5 GiB disk-space safety threshold is implemented. Long-term
  historical retention and MySQL binary log growth require continued
  monitoring.
- Concurrent production load testing has not been performed.

## 5. Disclaimer

Booty Bay Exchange is an independent, unofficial community project
and is not affiliated with, endorsed by, or operated by Blizzard
Entertainment.

World of Warcraft and associated intellectual property belong to
their respective owners.
