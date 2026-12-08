# COSC 213 — Course Project

**Okanagan College — Computer Science**
**COSC 213: Web Development with LAMP**
**Fall 2026**

## Overview

This repository contains the final course project for COSC 213, consisting of two independently hosted websites deployed on a shared Google Cloud Platform (GCP) Compute Engine instance.

The project demonstrates full-stack web development, content management systems, relational database design, external API integration, automated data collection, Linux server administration, and secure cloud deployment using the LAMP stack.

| Project                  | Description                                                | Technology                       |
| ------------------------ | ---------------------------------------------------------- | -------------------------------- |
| GreyMeridian             | Personal and professional portfolio                        | WordPress, PHP, MySQL            |
| Booty Bay Exchange (BBX) | World of Warcraft Forever auction house analytics platform | PHP, MySQL, JavaScript, REST API |

Both websites are intended to remain functional and continue development beyond the completion of the course.

## Part 1: GreyMeridian (Personal Portfolio)

The individual portion of this project involved migrating and adapting my existing personal portfolio, originally developed for COSC 219, into a WordPress-based website hosted on a LAMP server.

The objective is to build upon the existing portfolio's design, content, and functionality while integrating WordPress as a content management system.

GreyMeridian is intended to serve as a permanent personal and professional portfolio, showcasing academic achievements, software development projects, technical skills, and ongoing development work.

**Original repository:** [COSC219 Portfolio](https://github.com/greymeridian/cosc219-site)

**COSC219 Portfolio Live Page** [COSC219 Live Portfolio](https://greymeridian.github.io/cosc219-site)



### Features and Project Scope

- Migration of existing portfolio content and styling.
- Customized WordPress theme.
- Responsive navigation and page layouts.
- Academic, professional, and personal project showcases.
- Blog and development updates.
- Technical documentation and project write-ups.
- Customized widgets and content blocks.
- Integration of a self-researched WordPress plugin or feature.
- Dedicated MySQL database.
- Dedicated FreeDNS subdomain.
- HTTPS deployment with automatic HTTP-to-HTTPS redirection.

**Project title:** GreyMeridian
**Live website:** https://greymeridian.twilightparadox.com/
**Development status:** Deployed — December 8, 2026

## Part 2: Booty Bay Exchange (BBX)

*Time is money, friend!*

Booty Bay Exchange is an independent auction house monitoring and market intelligence platform for World of Warcraft Forever, developed from scratch using PHP, MySQL, HTML, CSS, and JavaScript.

The application aims to provide players with accessible auction house information, historical pricing trends, market statistics, personalized item watchlists, and trading performance analytics.

Auction house and item data will be retrieved through Blizzard's Battle.net API, subject to endpoint availability and applicable API usage requirements. Automated data collection will periodically retrieve and process auction house snapshots, allowing historical market information to be stored and analyzed within a relational database.

Rather than simply displaying auction listings, Booty Bay Exchange aims to help players make informed purchasing, selling, and crafting decisions through historical market analysis and personalized trading tools.

### Application Features

#### Auction House Monitoring

- Automated auction house data collection.
- Searchable item and market database.
- Item metadata and icon integration.
- Auction listing and available quantity summaries.
- Minimum, maximum, median, and average unit prices.
- Market and auction house filtering.
- Data freshness and collection timestamps.

#### Historical Market Analytics

- Historical item price tracking.
- Interactive price history charts.
- Market supply and availability trends.
- Percentage-based price comparisons.
- Historical market statistics.
- Identification of significant price fluctuations.

#### User Accounts and Personalization

- User registration and authentication.
- Personalized market dashboards.
- Custom item watchlists.
- Configurable buying and selling price targets.
- Saved market preferences.
- Private trading records.

#### Trading Ledger

- Record purchases and sales.
- Track item quantities and transaction prices.
- Calculate acquisition costs and sales revenue.
- Calculate realized profits and losses.
- Search, filter, and sort transaction history.
- Upload transaction screenshots.
- Generate personal trading performance summaries.

### Technical Features

- Normalized relational database schema.
- Primary and foreign key constraints.
- User registration, authentication, and session management.
- Server-side authorization and record ownership enforcement.
- Full CRUD operations for user-managed records.
- Multi-table SQL JOIN queries.
- Dynamic search, filtering, and sorting.
- Aggregate queries and statistical summaries.
- Validated file uploads.
- MySQLi prepared statements.
- Input validation and XSS prevention.
- Post/Redirect/Get request handling.
- REST API integration using PHP cURL.
- OAuth 2.0 API authentication.
- JSON response processing.
- Automated data collection using scheduled PHP scripts.
- Historical market data aggregation.
- Responsive and consistent user interface.
- Secure HTTPS deployment.

### Self-Researched Technical Features

The primary self-researched component of Booty Bay Exchange is external REST API integration and automated market data collection.

This involved researching and implementing:

- Battle.net API authentication using OAuth 2.0.
- Retrieval and processing of auction house data.
- Automated background execution using systemd services and timers.
- Efficient storage and aggregation of historical market data.
- API error handling and conditional HTTP requests.
- Interactive visualization of historical market statistics.

### Future Development

Following completion of the course, Booty Bay Exchange may be expanded to include:

- Automated price alerts and notifications.
- Cross-market price comparisons.
- Profession and crafting profitability calculators.
- Material acquisition and shopping list optimization.
- Market opportunity identification.
- Advanced trading performance analytics.
- In-game addon integration.
- Additional regional market support.

**Project title:** Booty Bay Exchange (BBX)
**Live website:** https://bootybayexchange.strangled.net/
**Development status:** Deployed — December 8, 2026

## Current Deployment Status

Both websites were deployed successfully on December 8, 2026.

Booty Bay Exchange uses conditional HTTP requests to avoid processing
unchanged auction inventories. A systemd timer schedules sequential
collection across the supported markets, with a one-minute interval
between completed collection cycles. A disk-space check prevents new
collection operations from starting when available storage falls below
5 GiB.

The initial automated collection cycle was started successfully.
Sustained collection performance and long-term storage growth remain
subject to monitoring.

GreyMeridian's Journal is available but has not yet been populated.
Contact form submissions are stored through Forminator; outbound
email delivery has not been configured.

## Technology Stack

| **Technology**              | **Purpose**                                      |
| --------------------------- | ------------------------------------------------ |
| Ubuntu Linux                | Server operating system                          |
| Apache HTTP Server          | Web hosting and virtual hosts                    |
| MySQL                       | Relational database management                   |
| PHP                         | Server-side application development              |
| MySQLi                      | PHP database connectivity                        |
| WordPress                   | Content management system                        |
| HTML5                       | Website structure                                |
| CSS3                        | Styling and responsive layouts                   |
| JavaScript                  | Client-side functionality and data visualization |
| JSON                        | Structured API data exchange                     |
| REST API                    | External game and market data retrieval          |
| OAuth 2.0                   | External API authentication                      |
| Battle.net API              | Auction house and item data source       |
| cURL                        | Server-side HTTP requests                        |
| systemd                        | Automated data collection                        |
| Google Cloud Compute Engine | Cloud hosting                                    |
| FreeDNS                     | Application domain name resolution               |
| Custom domain               | Professional portfolio domain                    |
| OpenSSL / Certbot           | SSL/TLS certificate configuration                |
| Git & GitHub                | Version control                                  |

## Deployment Architecture

Both websites operate on a shared Google Cloud Compute Engine instance using separate Apache name-based virtual hosts.

Both websites use dedicated FreeDNS subdomains.

Each website maintains its own document root, MySQL database, and dedicated database user.

The server uses the reserved static external IPv4 address `136.67.16.140`, with HTTP and HTTPS traffic permitted through the GCP firewall. MySQL will remain inaccessible from the public internet.

### Server Infrastructure

| Component        | Configuration                  |
| ---------------- | ------------------------------ |
| Cloud provider   | Google Cloud Platform          |
| Compute service  | Google Compute Engine          |
| Machine type     | e2-micro                       |
| Operating system | Ubuntu 26.04.1 LTS             |
| CPU              | 2 shared vCPUs                 |
| Physical memory  | 1 GB                           |
| Swap             | 2 GiB                          |
| Storage          | 30 GB Standard Persistent Disk |
| Region           | us-west1                       |
| Web server       | Apache HTTP Server             |
| Database server  | MySQL                          |
| PHP execution    | Dockerized Apache and PHP       |
| SSL/TLS          | Let's Encrypt / Certbot        |

### Containerized Deployment

Both applications run in separate Docker containers behind the native
Apache HTTP Server. Apache terminates HTTPS connections and forwards
requests to the appropriate application container.

| Application | Internal HTTP endpoint |
| --- | --- |
| GreyMeridian | 127.0.0.1:8081 |
| Booty Bay Exchange | 127.0.0.1:8082 |

Both applications connect to the native MySQL server through its Unix
domain socket using separate database accounts. Application container
ports and MySQL are not exposed on public interfaces.

### Booty Bay Exchange Data Collection

Market data collection operates independently of incoming website requests.

Scheduled PHP scripts retrieve auction house data from the Battle.net API, process the returned JSON responses, aggregate market statistics, and store historical observations in MySQL.

The web application retrieves stored market information from MySQL rather than repeatedly querying the external API for individual page requests.

Historical data consists of aggregated item-variant market observations. Only changed statistics and availability transitions are recorded after the initial observation. Live inventory tables retain only the latest inventory for each market and listing type. Prices are stored as integer copper values and displayed as gold, silver, and copper.

## Repository Structure

```text
COSC213-CourseProject/
├── .gitignore
├── README.md
├── GreyMeridian/
│   ├── README.md
│   ├── config/
│   └── src/
│       └── wp-content/
│           └── themes/
│               └── greymeridian/
└── BootyBayExchange/
    ├── README.md
    ├── .env.example
    ├── Dockerfile
    ├── compose.yaml
    ├── config/
    ├── database/
    │   └── migrations/
    ├── src/
    │   ├── assets/
    │   ├── css/
    │   ├── includes/
    │   └── scripts/
    └── storage/
        └── uploads/
```

## Project Progress

### Infrastructure

- Local LAMP development environment
- Local WordPress testing environment
- GCP LAMP environment preparation
- Persistent swap configuration
- Apache SSL and rewrite module configuration
- Certbot installation and integration
- Static external IPv4 address verification
- GCP firewall verification
- Dedicated FreeDNS subdomain configuration
- Production DNS configuration
- Apache virtual host configuration
- SSL/TLS certificate configuration
- Production database configuration

### Part 1: GreyMeridian (Personal Portfolio)

- Project concept selection
- Portfolio migration
- WordPress deployment
- Theme customization
- Navigation and content migration
- Widget and plugin integration
- Responsive design verification
- Cloud deployment
- Testing and verification

### Part 2: Booty Bay Exchange (WoW Forever Auction Scanner)

- Project concept selection
- Application naming
- Requirements analysis
- Battle.net API research and verification
- API client registration
- Database design
- Automated market data collection
- Historical data aggregation
- Item and market browser
- Market statistics and visualization
- User registration and authentication
- Authorization and ownership enforcement
- Personalized watchlists
- Trading ledger
- Transaction screenshot uploads
- Security implementation
- Responsive interface development
- Cloud deployment
- Testing and verification

### Documentation

- Website-specific README files
- Database schema documentation
- API integration documentation
- Deployment documentation
- Database backups
- Deployment screenshots
- AI use declaration
- Final submission archive

## Security

Database credentials, API client credentials, OAuth access tokens, private keys, production configuration secrets, and other sensitive information will not be committed to this repository.

Application security will be implemented through least-privilege database accounts, prepared statements, password hashing, session management, server-side authorization, input validation, output escaping, validated file uploads, and encrypted HTTPS connections.

External API authentication and data collection will be handled server-side to prevent exposure of confidential API credentials to client applications.

User-managed records will be protected through server-side ownership verification, ensuring that users cannot access or modify another user's private watchlists, preferences, or trading records.

## Data Accuracy and Limitations

Booty Bay Exchange will provide market information based on periodically collected auction house snapshots.

Displayed prices and quantities may not reflect instantaneous in-game market conditions. Data freshness will depend on external API availability, upstream refresh intervals, and successful scheduled data collection.

Historical auction listing data represents advertised prices and available quantities rather than confirmed sales. Removed auction listings will not automatically be classified as completed transactions, as listings may also expire or be cancelled.

API availability and supported endpoints were tested during implementation. Long-term historical retention, API usage compliance, and database growth require continued review.

## Generative AI Declaration

Generative AI tools may be used throughout this project to assist with planning, server configuration, technical research, debugging, and implementation.

All applicable AI usage, student contributions, verification procedures, and interaction history will be documented in accordance with the COSC 213 course project requirements.

## Disclaimer

Booty Bay Exchange is an independent, unofficial community project and is not affiliated with, endorsed by, or operated by Blizzard Entertainment.

World of Warcraft, Warcraft-related names, and associated intellectual property belong to their respective owners.

External game data and assets will be used subject to applicable licensing and API usage requirements.

## Author

**Ronald James Lachlan Lorette**
*300294189*

Computer Science — Okanagan College

GitHub: [greymeridian](https://github.com/greymeridian)