# COSC219 Lab10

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

---

# COSC219 Lab 09

## Promise.all vs. Promise.allSettled

I would use `Promise.all()` when all requests must succeed before proceeding, and `Promise.allSettled()` when partial success is acceptable.

## Bootstrap

Bootstrap's responsive grid saved me the most work by allowing me to create a responsive layout without writing custom CSS or media queries.

**Live GitHub Pages URL**

- [My GitHub Pages Site](https://greymeridian.github.io/cosc219-site/)

**AI Usage Declaration**

- VSCode Copilot: to speed up manual input by accepting autocomplete suggestions where appropriate.
- ChatGPT: assisted with explaining syntax and troubleshooting.

---

# COSC219 Lab 08

## Changes

- Corrected heading hierarchy and associated form controls with accessible labels.

- Corrected CSS box sizing and restored visible keyboard focus indicators.

- Replaced loose equality comparisons with strict equality comparisons.

- Corrected numerical distance sorting and prevented mutation of the original trail data.

- Replaced unsafe dynamic HTML rendering with safe DOM manipulation using textContent.

- Prevented unintended page reloads during form submission.

- Completed the debugging worksheet, documenting each fault's symptoms, identification method, cause, correction, and associated lecture material.

### Debugging Reflection

This lab focused on identifying and understanding the underlying causes of faults rather than simply correcting their symptoms. Browser developer tools, automated checks, and source code inspection were used to identify accessibility, CSS, JavaScript, and DOM manipulation issues while preserving the existing application's functionality.

---

# COSC219 Lab 07

The trail list uses one delegated click listener so the Close, Reopen, and Delete buttons keep working after the rows are rebuilt.

If corrupt JSON in localStorage goes unhandled, `JSON.parse()` throws during startup and the app cannot render, so `loadTrails()` falls back to an empty array.

**Live GitHub Pages URL**

- [My GitHub Pages Site](https://greymeridian.github.io/cosc219-site/)

**AI Usage Declaration**

- VSCode Copilot: to speed up manual input by accepting autocomplete suggestions where appropriate.
- ChatGPT: assisted with explaining syntax and troubleshooting.

---

# COSC219 Lab 06

`#trails` is private so callers cannot directly modify the registry’s collection or bypass the validation in `add()`.

Part A reflection: Nothing in Part A surprised me because reference assignment, shallow copies, and object identity were already familiar from first year programming; the exercise reinforced how these concepts apply in JavaScript.

**Live GitHub Pages URL**

- [My GitHub Pages Site](https://greymeridian.github.io/cosc219-site/)

**AI Usage Declaration**

- VSCode Copilot: to speed up manual input by accepting autocomplete suggestions where appropriate.
- ChatGPT: assisted with explaining syntax and troubleshooting.

---

# COSC219 Lab 05

## Summary
This lab uses JavaScript array methods to analyze a dataset of ten Okanagan trails, including their distances, difficulty ratings, and closure statuses.

The final report shows that 8 of the 10 trails are open, with a combined open distance of 54.6 km, and Mission Creek is the longest open trail.

## Challenges

The most challenging part was recalling concepts from the lectures and applying them to write the correct conditions for each iterator method. VS Code's autocomplete helped identify mistakes and suggest corrections, making the implementation process easier.

**Live GitHub Pages URL**

- [My GitHub Pages Site](https://greymeridian.github.io/cosc219-site/)

**AI Usage Declaration**

- VSCode Copilot: to speed up manual input by accepting autocomplete suggestions where appropriate.
- ChatGPT: assisted with explaining syntax and troubleshooting.

---

### Post-Lab4 Submission Improvements

Following the submission of Lab 4, I began updating the COSC219 portfolio website to improve its visual design, navigation, and responsiveness.

#### Changes Made

- **Navigation redesign:** Replaced the original navigation layout with a two-tier header inspired by the Okanagan College website.
- **College branding:** Added the Okanagan College logo, a portfolio identifier, and a consistent magenta-red accent colour.
- **Active page indicators:** Added visual highlighting to identify the currently selected navigation page.
- **Button styling:** Updated the primary button colour to match the new navigation accents.
- **Responsive layout:** Refined the header and navigation styling for different screen sizes.
- **Projects page:** Replaced the original project tables with individual HTML project cards, organized into responsive CSS Grid layouts. Added styled card backgrounds, magenta accent borders, subtle shadows, and matching project links to improve readability and presentation across desktop and mobile devices.
- **HTML structure:** Corrected markup issues discovered during the redesign.

#### Planned Improvements

- Implement a persistent light/dark theme toggle.
- Make the contact form functional through a form submission service.
- Continue improving the visual presentation of projects and other portfolio content.

These changes are part of the ongoing development of the portfolio and were undertaken after the original Lab 4 submission.

# COSC 219 - Lab 04

- The word guessing game can be accessed via the `misc` page in the navigation panel. It contains a button to redirect the user to the guessing game. I centralized it here in anticipation for any further miscellaneous additions or games that may show up in the future for easier integration to the site.

## Description

- A hangman style JavaScript word guessing game where players guess letters to reveal a hidden word before running out of lives.

## Part A Reflection

- The result that surprised me most was typeof null returning "object", because I expected null to have its own type rather than being reported as an object.

### Changes

- Added misc.html to access Lab 4's word guessing game.
- Changed Lab4's `index.html` to `guessingGame.html` to prevent issues.
- Changed Lab4's `styles.css` to `gameStyles.css` to prevent issues.
- Added `misc.html` to nav bar
- Added nav bar to game pages
- Modernized buttons to a minimalist style within all web pages
- Added main `styles.css` before `gameStyle.css` inside `guessingGame.html` to retain consistent styling across pages
- Added CSS to gameStyles.css to retain original button styling in footer of game page
- Implemented the following functions in `game.js`:
    - `normalizeGuess()`
    - `isValidGuess()`
    - `alreadyGuessed()`
    - `isCorrect()`
    - `livesAfterGuess()`
    - `scoreFor()`
    - `statusMessage()`
    - `gradeFor()`

**Live GitHub Pages URL**

- [My GitHub Pages Site](https://greymeridian.github.io/cosc219-site/)

**AI Usage Declaration**

- VSCode Copilot: to speed up manual input by accepting autocomplete suggestions where appropriate.
- ChatGPT: assisted with explaining syntax and troubleshooting.

---

## Post-Lab3 Submission Changes

- Improved page readability with consistent content spacing, bordered tables, a defined navigation bar, and footer separation.
- Uploaded some previous projects to GitHub and added links to `projects.html`

---

# COSC 219 - Lab 03

### Changes

- Added mobile first responsive layout with `Flexbox` and `CSS Grid`. The nav bar, about page columns, and project page columns now adapt based on screen size.
- Replaced placeholder text with portfolio information.

## Breakpoints

- `38rem`: Allows the navigation to display horizontally, the projects to use two columns, and the About page to use two columns.
- `58rem`: Allows the projects to use three columns without making the content too narrow.

## Layout decisions

- `Flexbox` is used for the navigation because the navigation is a one-dimensional layout.
- `CSS Grid` is used for the project cards and the About page because these sections require content to be arranged into columns.

**Live GitHub Pages URL**

- [My GitHub Pages Site](https://greymeridian.github.io/cosc219-site/)

**AI Usage Declaration**

- VSCode Copilot: to speed up manual input by accepting autocomplete suggestions where appropriate.
- ChatGPT: assisted with explaining syntax and troubleshooting.

---

# COSC 219 — Lab 02

### Changes

Added a contact page with an accessible HTML form and added a shared external stylesheet across all four pages. The projects table structure was also corrected for HTML validation.

### Styling Decision

I used a maximum width on the main content and centered it with automatic margins. This keeps the content from becoming too wide on larger displays while allowing it to resize naturally on smaller displays.

**AI Usage Declaration**

- VSCode Copilot Autocomplete: for initial doctype declaration and skeleton structure
- ChatGPT: assisted with explaining syntax, and automated W3C testing & troubleshooting.

**Live GitHub Pages URL**

- [My GitHub Pages Site](https://greymeridian.github.io/cosc219-site/)

---

# COSC 219 — Lab 01

## Student Additions to `README.md`

**What the site is in two to three sentences**

- The site will be designed as a portfolio showcasing my current academic progress.
- I will also use the site as a personal portfolio showcasing any personal projects I am able to upload.

**Live GitHub Pages URL**

- [My GitHub Pages Site](https://greymeridian.github.io/cosc219-site/)

**Things found difficult**

- I found some minor difficulty regarding separation of identity on GitHub, and uploading my commits and changenotes to be only visible by real-name to the instructor. My GitHub is shared between personal and educational use, so I wanted changenotes to only be visible by real name to the instructor only.

**AI Usage Declaration**

- VSCode Copilot Autocomplete, for initial doctype declaration and skeleton structure, as well as enforcing consistency with closing tags, hyperlink security, and scope of variables (headers, header cell scope, etc).
- ChatGPT/Gemini for explaining syntax and underlying functions of concepts such as noopener, noreferrer, and header cell scope.

---

## Environment, Git & Your First Site

| File | What it is |
| --- | --- |
| `COSC219_Lab1_Handout.docx` | The student handout — edit in Word, post to Moodle |
| `starter/` | The self-check tool — students copy it into their own project folder |
| `instructor/` | Marking sheet, teaching notes, verification record, reference solution, generator |

---

## Summary

**Covers Lectures 1–2. 10 marks.**

Set up VS Code, Live Server and DevTools; install Git and publish a repository with GitHub Pages; hand-write a three-page semantic HTML site.

**No CSS**, with a −1 deduction for any. Structure is far harder to mark when appearance hides it, and students who style early reach for `<div>` and fix things visually.

## Every task states its expected result

Each task in the handout is followed by a green **"What you should see"** box
giving the exact output, screen state or behaviour that task produces. A student
can tell whether they are finished without guessing or waiting for a mark, and
the boxes double as a diagnostic: if the screen does not match, the problem is
in that task, not three tasks later.

`instructor/VERIFICATION.md` records how every one of those values was produced.
They were captured by running the reference solution, not written from memory.

## The self-checker

Students copy `check.html` and `check.js` into their own project folder and open
it with Live Server. Keeping it same-origin avoids CORS entirely and means it
works locally and against the published site.

Expected on a correct submission: `index.html 19 · about.html 22 · projects.html 21` → **63 passed, 0 to fix**

Verified in the other direction too — a copy of the reference with six planted faults — skipped heading level, `alt="image"`, an inline `style`, a missing `figcaption`, `target="_blank"` without `rel="noopener"`, and a table missing `caption` and `scope` produced
a failure for each.

## Regenerating the handout

```bash
python3 instructor/build_handout.py COSC219_Lab1_Handout.docx
```

Needs `python-docx`. `instructor/labdoc.py` is the shared theme and component
toolkit used by every lab handout — the cover band, the expected-result box, the
callouts and the rubric all live there, so all eleven labs stay consistent.

## Background section

The handout opens with **Background you need** before Part A, so a student can
start the lab without re-reading two lectures first:

- a bar naming the lectures the material comes from
- **Figure 1** — where your work lives and how it gets published — the four places a file exists, and which command moves it between them
- **Everything this lab uses** — a reference table covering Git commands, the landmark elements, semantic tags, alt and scope

The table is deliberately dense; it is the thing students glance back at while
working rather than something they read once.

The figure is regenerated by `instructor/build_figures.py` (which needs
`instructor/svgfig.py`), and a copy is bundled in `instructor/figures/` so the
handout rebuilds without it.
