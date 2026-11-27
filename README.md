- # COSC 213 — Course Project

  **Okanagan College — Computer Science**
  **COSC 213: Web Development with LAMP**
  **Fall 2026**

  ## Overview

  This repository contains the final course project for COSC 213, consisting of two independently hosted websites deployed on Google Cloud Platform (GCP) Compute Engine.

  The project demonstrates full-stack web development, content management systems, relational database design, Linux server administration, and secure cloud deployment using the LAMP stack.

  ## Part 1 — Personal Portfolio

  The individual portion of this project will involve migrating and adapting my existing personal portfolio, originally developed for COSC 219, into a WordPress-based website hosted on a LAMP server.

  The objective is to build upon the existing portfolio's design, content, and functionality while integrating WordPress as a content management system. The website is intended to remain usable as a personal and professional portfolio beyond the completion of the course.

  **Original repository:** [COSC219 Portfolio](https://github.com/greymeridian/cosc219-site)

  ### Planned Features

  - Migration of existing portfolio content and styling.
  - Customized WordPress theme.
  - Responsive navigation and page layouts.
  - Academic and personal project showcases.
  - Blog and development updates.
  - Customized widgets and content blocks.
  - Integration of a self-researched WordPress plugin or feature.
  - Dedicated MySQL database.
  - HTTPS deployment with automatic HTTP-to-HTTPS redirection.

  **Live website:** TBD
  **Development status:** Planning

  ## Part 2 — Custom LAMP Web Application

  The second portion of the project will consist of a custom database-driven web application developed from scratch using PHP and MySQL.

  The application topic and business workflow are currently under consideration.

  ### Planned Technical Features

  - Normalized relational database schema.
  - User registration, authentication, and session management.
  - Server-side authorization and record ownership enforcement.
  - Full CRUD operations.
  - Multi-table SQL JOIN queries.
  - Dynamic search, filtering, and sorting.
  - Aggregate queries and statistical summaries.
  - Validated file uploads.
  - MySQLi prepared statements.
  - Input validation and XSS prevention.
  - Post/Redirect/Get request handling.
  - Responsive and consistent user interface.
  - Secure HTTPS deployment.

  **Project title:** TBD
  **Live website:** TBD
  **Development status:** Planning

  ## Technology Stack

  | Technology                  | Purpose                             |
  | --------------------------- | ----------------------------------- |
  | Ubuntu Linux                | Server operating system             |
  | Apache HTTP Server          | Web hosting and virtual hosts       |
  | MySQL                       | Relational database management      |
  | PHP                         | Server-side application development |
  | WordPress                   | Content management system           |
  | HTML5                       | Website structure                   |
  | CSS3                        | Styling and responsive layouts      |
  | JavaScript                  | Client-side functionality           |
  | Google Cloud Compute Engine | Cloud hosting                       |
  | FreeDNS                     | Domain name resolution              |
  | OpenSSL / Certbot           | SSL/TLS certificate configuration   |
  | Git & GitHub                | Version control                     |

  ## Deployment Architecture

  Both websites are planned to operate on a shared Google Cloud Compute Engine instance using separate Apache name-based virtual hosts.

  Each website will maintain its own document root, MySQL database, and dedicated database user.

  The server will use a reserved static external IPv4 address, with HTTP and HTTPS traffic permitted through the GCP firewall. MySQL will remain inaccessible from the public internet.

  ## Planned Repository Structure

  ```
  .
  ├── README.md
  ├── wordpress/
  │   ├── README.md
  │   ├── config/
  │   ├── database/
  │   └── screenshots/
  ├── lamp/
  │   ├── README.md
  │   ├── src/
  │   ├── config/
  │   ├── database/
  │   └── screenshots/
  └── documentation/
      └── AI_DECLARATION.docx
  ```

  The repository structure may evolve throughout development.

  ## Project Progress

  ### Infrastructure

  - Local LAMP development environment
  - Local WordPress testing environment
  - GCP server preparation
  - Static external IPv4 address verification
  - FreeDNS configuration
  - Apache virtual host configuration
  - SSL/TLS certificate configuration
  - Production database configuration

  ### Part 1 — WordPress Portfolio

  - Portfolio migration
  - WordPress deployment
  - Theme customization
  - Navigation and content migration
  - Widget and plugin integration
  - Testing and verification

  ### Part 2 — Custom LAMP Application

  - Project concept selection
  - Requirements analysis
  - Database design
  - Application development
  - Authentication and authorization
  - Security implementation
  - Cloud deployment
  - Testing and verification

  ### Documentation

  - Website-specific README files
  - Database backups
  - Deployment screenshots
  - AI use declaration
  - Final submission archive

  ## Security

  Database credentials, private keys, production configuration secrets, and other sensitive information will not be committed to this repository.

  Application security will be implemented through least-privilege database accounts, prepared statements, password hashing, session management, server-side authorization, input validation, output escaping, and encrypted HTTPS connections.

  ## Generative AI Declaration

  Generative AI tools may be used throughout this project to assist with planning, server configuration, technical research, debugging, and implementation.

  All applicable AI usage, student contributions, verification procedures, and interaction history will be documented in accordance with the COSC 213 course project requirements.

  ## Author

  **Ronald James Lachlan Lorette** *300294189*

  Computer Science — Okanagan College

  GitHub: [greymeridian](https://github.com/greymeridian)