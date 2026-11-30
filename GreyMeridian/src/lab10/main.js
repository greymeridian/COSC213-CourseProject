/*
  COSC 219 — Lab 10 · main.js
  Keep the Bootstrap page from Lab 9. Only the data source changes.
*/

// import withState from ./api.js
import { withState } from "./api.js";

/* Collect the four state panels, as in Lab 9. */
const panels = {
  loading: document.getElementById("state-loading"),
  loaded: document.getElementById("state-loaded"),
  empty: document.getElementById("state-empty"),
  error: document.getElementById("state-error"),
};
const search = document.getElementById("search");
const rating = document.getElementById("rating");

/* show(state) — toggle d-none so exactly one panel is visible. */
function show(state) {
  for (const [name, panel] of Object.entries(panels)) {
    panel.classList.toggle("d-none", name !== state);
  }
}

/* card(trail) — one .col holding a .card.
   The name and the description go in with textContent. The data now comes
   from a file over HTTP, so this matters more, not less. */
function card(trail) {
  const col = document.createElement("div");
  col.className = "col";

  const card = document.createElement("div");
  card.className = "card h-100";

  const body = document.createElement("div");
  body.className = "card-body";

  const name = document.createElement("h2");
  name.className = "card-title h5";
  name.textContent = trail.name;

  const description = document.createElement("p");
  description.className = "card-text";
  description.textContent = `${trail.km} km · ${trail.rating} · ${trail.gain} m gain`;

  body.append(name, description);
  card.append(body);
  col.append(card);

  return col;
}

/* Student addition: Filter trails by name and difficulty rating. */
function filterTrails(trails) {
  const query = search.value.trim().toLowerCase();

  return trails.filter(trail =>
    trail.name.toLowerCase().includes(query) &&
    (rating.value === "all" || trail.rating === rating.value)
  );
}

/* load(url) — hand withState the four handlers:

     onLoading  show the spinner
     onLoaded   fill the grid, show it
     onEmpty    show the empty message
     onError    put the message in the alert, show it

   Then wire the Load button and call load("data/trails.json") once.

   Test it against all four files by changing the url:
     data/trails.json  data/empty.json  data/nope.json  data/broken.json
*/
function load(url) {
  return withState(url, {
    onLoading: () => show("loading"),

    onLoaded: (trails) => {
      const filtered = filterTrails(trails);
      panels.loaded.replaceChildren();
      if (filtered.length === 0) {
        show("empty");
        return;
      }

      for (const trail of filtered)
        panels.loaded.appendChild(card(trail));
      show("loaded");
    },

    onEmpty: () => show("empty"),

    onError: (message) => {
      document.getElementById("error-message").textContent = message;
      show("error");
    },
  });
}

document.getElementById("load").addEventListener("click", () => {
  load("data/trails.json");
});

load("data/trails.json");
