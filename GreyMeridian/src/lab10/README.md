# COSC219 Lab 10: Fetch API and jQuery

## Overview

This lab extends the Bootstrap Trail Finder application from Lab 9 by replacing simulated asynchronous requests with real HTTP requests to local JSON files. It also introduces jQuery as an alternative to native JavaScript for asynchronous requests, DOM manipulation and error handling.

## Implementation

- **api.js:** Fetch API requests, HTTP response validation, JSON parsing, error handling and asynchronous state management.
- **main.js:** Bootstrap card rendering, loading/error/empty/loaded state transitions and event handling.
- **jq.js:** Equivalent data retrieval, error handling, DOM manipulation and element selection using jQuery.
- **data/:** JSON files for testing successful requests, empty results and malformed JSON.
- **vendor/:** Locally hosted jQuery library.

## Additional Functionality

- Case-insensitive trail name searching.
- Filtering by difficulty rating.
- Combined search and rating filtering using the Load button.
- Empty-state handling when no trails match the selected filters.

## Testing

Open `index.html` and `check.html` using Live Server to ensure requests are served over HTTP.

| Request | Expected result |
|---|---|
| `data/trails.json` | Successful request containing six trails |
| `data/empty.json` | Empty state |
| `data/nope.json` | HTTP 404 error |
| `data/broken.json` | JSON parsing error |

The supplied self-check validates 33 assertions covering native JavaScript and jQuery implementations.

**Live GitHub Pages URL**

- [My GitHub Pages Site](https://greymeridian.github.io/cosc219-site/)

**AI Usage Declaration**

- VSCode Copilot: to speed up manual input by accepting autocomplete suggestions where appropriate.
- ChatGPT: assisted with explaining syntax and troubleshooting.