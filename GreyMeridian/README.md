# GreyMeridian — WordPress Website

## 1. Owner

- **Name:** Ronald J.L. Lorette
- **Student ID:** 300294189

## 2. Live Server Access

- **GCP Static External IP:** 136.67.16.140
- **Live HTTPS URL:** https://greymeridian.twilightparadox.com/

## 3. Features, Customizations & Highlights

### Site Topic & Theme

GreyMeridian is a personal and professional portfolio developed from
my existing COSC 219 portfolio. The website uses a custom WordPress
theme with a dark visual design, responsive layouts, locally hosted
fonts, and three custom banner images.

### Main Navigation Menu Items

- Home
- About
- Projects
- Demos
- Journal
- Contact

The Demos section includes the Guessing Game and Trail Explorer
applications developed during COSC 219.

### Sidebar / Widget Customizations

The footer contains three functional WordPress widgets:

- Search
- Recent Posts
- Categories

### Researched Plugin / Feature Highlight

Forminator is used to implement the contact form. The plugin provides
form validation, honeypot spam protection, and database-backed
submission storage.

The form can be tested through the Contact page.

### Deployment

WordPress runs inside a Docker container behind a native Apache
reverse proxy on Google Cloud Compute Engine. The website uses a
dedicated MySQL database and database account, a FreeDNS subdomain,
and a Let's Encrypt TLS certificate.

HTTP requests are automatically redirected to HTTPS. WordPress uses
post-name permalinks.

## 4. Status & Known Issues

### Working Features

- Custom WordPress theme and responsive navigation.
- Portfolio content and project pages.
- Interactive JavaScript demonstrations.
- Footer widgets and contact form submission storage.
- HTTPS deployment and automatic HTTP-to-HTTPS redirection.
- WordPress database connectivity and post-name permalinks.

### Known Issues

- The Journal has not yet been populated with articles.
- Outbound contact form email delivery has not been configured.
- Concurrent production load testing has not been performed.
