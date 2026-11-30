/*
  COSC 219 — Lab 10 · api.js
  Real requests this time. api.js from Lab 9 is gone.

  The data lives in data/*.json and is served by Live Server, so you are
  making genuine HTTP requests with genuine status codes.
*/


/* 1 — getJSON(url)

     await getJSON("data/trails.json")   →  the parsed object
     await getJSON("data/nope.json")     →  throws Error:
                                            "Request failed: 404 File not found"

   TWO things, and both matter:

   · Check response.ok. A 404 or 500 RESOLVES — the request completed,
     the server just did not give you what you asked for. fetch only
     REJECTS when the request never happened: offline, DNS failure, CORS
     block, aborted.

     Leave the check out and a 404 falls through to .json(), which tries
     to parse the server's HTML error page and throws
     "Unexpected token '<'". You then debug your JSON parsing for twenty
     minutes instead of your URL.

   · Two awaits. The first resolves when the HEADERS arrive; the body may
     still be downloading.

   Throw an Error whose message includes the status and statusText.
   ---------------------------------------------------------------------- */

export async function getJSON(url) {
   const response = await fetch(url);
    if (!response.ok) {
        throw new Error(`Request failed: ${response.status} ${response.statusText}`);
    }
    return await response.json();
}


/* 2 — loadTrails(url)

     await loadTrails("data/trails.json")  →  an array of 6 trails
     await loadTrails("data/empty.json")   →  []

   The file wraps its list in an object with a `trails` key. The caller
   should not have to know that. Return [] if the key is missing —
   optional chaining and ?? do this in one line.
   ---------------------------------------------------------------------- */

export async function loadTrails(url) {
  const data = await getJSON(url);
  return data?.trails ?? [];
}


/* 3 — describeError(err)

   Turn a thrown thing into a sentence a user can read. Three kinds
   arrive here, and telling them apart is the whole point:

     SyntaxError  →  "The server sent something that was not JSON."
     TypeError    →  "Could not reach the server. Check your connection."
     anything else →  err.message   (that is our own !ok Error)

   Use instanceof. Order matters — check the specific ones first.
   ---------------------------------------------------------------------- */

export function describeError(err) {
  if (err instanceof SyntaxError)
    return "The server sent something that was not JSON.";

  if (err instanceof TypeError)
    return "Could not reach the server. Check your connection.";

  return err.message;
}


/* 4 — withState(url, { onLoading, onLoaded, onEmpty, onError })

   The four-state cycle, in one place, so no caller has to remember the
   order. Returns the state it ended in: "loaded", "empty" or "error".

     good url    →  onLoading, then onLoaded(trails)   returns "loaded"
     empty file  →  onLoading, then onEmpty()          returns "empty"
     404         →  onLoading, then onError(message)   returns "error"
     bad JSON    →  onLoading, then onError(message)   returns "error"

   Call onLoading BEFORE you await anything, or the spinner appears after
   the request instead of during it.
   ---------------------------------------------------------------------- */

export async function withState(url, { onLoading, onLoaded, onEmpty, onError }) {
  onLoading();
  try {
    const trails = await loadTrails(url);
    if (trails.length === 0) {
      onEmpty();
      return "empty";
    }

    onLoaded(trails);
    return "loaded";
  } catch (err) {
    onError(describeError(err));
    return "error";
  }
}
