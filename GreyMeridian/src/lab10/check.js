/* COSC 219 — Lab 10 self-check

   Makes REAL requests, so it must be served over http — open it with
   Live Server, not by double-clicking. */

import { getJSON, loadTrails, describeError, withState } from "./api.js";

let pass = 0, fail = 0;
const results = [];

async function is(label, thunk, expected, note) {
  let actual, threw = null;
  try { actual = await (typeof thunk === "function" ? thunk() : thunk); }
  catch (err) { threw = err; }
  const e = JSON.stringify(expected);
  if (threw) {
    fail++;
    results.push({ ok: false, label, note,
                   detail: `threw ${threw.constructor.name}: ${threw.message}` });
    return;
  }
  const a = JSON.stringify(actual);
  const ok = a === e;
  ok ? pass++ : fail++;
  results.push({ ok, label, note, detail: ok ? "" : `expected ${e}, got ${a}` });
}
function group(name) { results.push({ group: name }); }

const caught = async (fn) => {
  try { await fn(); return "no throw"; }
  catch (e) { return e.constructor.name; }
};

export async function runTests() {
  pass = 0; fail = 0; results.length = 0;

  group("1 · getJSON — the happy path");
  await is("parses the file",
           async () => (await getJSON("data/trails.json")).trails.length, 6);
  await is("the data is really there",
           async () => (await getJSON("data/trails.json")).trails[0].name,
           "Knox Mountain");

  group("2 · getJSON — a 404 does not reject on its own");
  await is("a missing file throws OUR error",
           () => caught(() => getJSON("data/nope.json")), "Error",
           "if this says SyntaxError, you skipped the response.ok check");
  await is("…and the message names the status",
           async () => {
             try { await getJSON("data/nope.json"); return ""; }
             catch (e) { return e.message.includes("404"); }
           }, true);
  await is("fetch itself resolves on a 404",
           async () => (await fetch("data/nope.json")).ok, false,
           "the request completed — it just was not what you wanted");

  group("3 · getJSON — bad JSON");
  await is("invalid JSON throws SyntaxError",
           () => caught(() => getJSON("data/broken.json")), "SyntaxError");
  await is("…even though the response was 200",
           async () => (await fetch("data/broken.json")).ok, true);

  group("4 · loadTrails");
  await is("returns the array",
           async () => (await loadTrails("data/trails.json")).length, 6);
  await is("empty file gives []",
           () => loadTrails("data/empty.json"), []);
  await is("first name",
           async () => (await loadTrails("data/trails.json"))[0].name,
           "Knox Mountain");

  group("5 · describeError");
  await is("SyntaxError", () => describeError(new SyntaxError("x")),
           "The server sent something that was not JSON.");
  await is("TypeError", () => describeError(new TypeError("fetch failed")),
           "Could not reach the server. Check your connection.");
  await is("our own Error passes its message through",
           () => describeError(new Error("Request failed: 404 File not found")),
           "Request failed: 404 File not found");
  await is("SyntaxError is checked before the generic case",
           () => describeError(new SyntaxError("Unexpected token '<'")),
           "The server sent something that was not JSON.",
           "a SyntaxError IS an Error — order matters");

  group("6 · withState — all four outcomes");
  const trace = async (url) => {
    const seen = [];
    const state = await withState(url, {
      onLoading: () => seen.push("loading"),
      onLoaded: (t) => seen.push("loaded:" + t.length),
      onEmpty: () => seen.push("empty"),
      onError: () => seen.push("error"),
    });
    return [state, seen];
  };
  await is("good file",  () => trace("data/trails.json"), ["loaded", ["loading", "loaded:6"]]);
  await is("empty file", () => trace("data/empty.json"),  ["empty",  ["loading", "empty"]]);
  await is("404",        () => trace("data/nope.json"),   ["error",  ["loading", "error"]]);
  await is("bad JSON",   () => trace("data/broken.json"), ["error",  ["loading", "error"]]);
  // An async function runs synchronously until its first await. So if
  // onLoading is called before anything is awaited, the flag is already
  // set on the line after the call — no waiting needed. Checking the
  // ORDER of the callbacks would not catch a loading call placed after
  // the await, because it would still come first.
  await is("onLoading fires before anything is awaited",
           async () => {
             let fired = false;
             const running = withState("data/trails.json", {
               onLoading: () => { fired = true; },
               onLoaded: () => {}, onEmpty: () => {}, onError: () => {},
             });
             const firedSynchronously = fired;
             await running;
             return firedSynchronously;
           }, true,
           "the spinner has to appear during the request, not after it");

  /* ---- jQuery ---- */
  const $ = window.jQuery;
  group("7 · jQuery — the object is not an element");
  await is("jQuery is loaded", () => typeof $, "function");
  await is("$('#jq-list') finds one", () => $("#jq-list").length, 1);
  await is("$('.missing') has length 0", () => $(".missing").length, 0);
  await is("…but is still truthy", () => Boolean($(".missing")), true,
           "this is why if ($(...)) always runs");
  await is("querySelector returns null instead",
           () => document.querySelector(".missing"), null);
  await is("jqExists uses .length",
           () => [window.jqExists("#jq-list"), window.jqExists(".missing")],
           [true, false]);

  group("8 · jQuery — rendering");
  await is("renders one item per trail", () => {
    window.jqRenderTrails(
      [{ name: "A", km: 1, rating: "easy" }, { name: "B", km: 2, rating: "hard" }],
      $("#jq-list"));
    return $("#jq-list li").length;
  }, 2);
  await is("uses list-group-item", () => $("#jq-list li").first().hasClass("list-group-item"), true);
  await is("the name goes in as text", () => {
    window.jqRenderTrails([{ name: '<img src=x onerror="alert(1)">', km: 1, rating: "x" }],
                          $("#jq-list"));
    return $("#jq-list img").length;
  }, 0, ".text() not .html() — the Lab 7 rule has not changed");
  await is("empties before rendering", () => {
    window.jqRenderTrails([{ name: "A", km: 1, rating: "easy" }], $("#jq-list"));
    window.jqRenderTrails([{ name: "B", km: 2, rating: "hard" }], $("#jq-list"));
    return $("#jq-list li").length;
  }, 1);

  group("9 · jQuery — loading and errors");
  await is("jqLoadTrails returns the array",
           async () => (await window.jqLoadTrails("data/trails.json")).length, 6);
  await is("jqDescribeError, offline",
           () => window.jqDescribeError({ status: 0, statusText: "" }, "error"),
           "Could not reach the server. Check your connection.");
  await is("jqDescribeError, bad JSON",
           () => window.jqDescribeError({ status: 200, statusText: "OK" }, "parsererror"),
           "The server sent something that was not JSON.");
  await is("jqDescribeError, 404",
           () => window.jqDescribeError({ status: 404, statusText: "Not Found" }, "error"),
           "Request failed: 404 Not Found");

  return { pass, fail, results };
}

const out = typeof document !== "undefined" && document.querySelector("#output");
if (out) {
  runTests().then(({ pass, fail, results }) => {
    for (const r of results) {
      if (r.group) {
        const h = document.createElement("h2");
        h.textContent = r.group;
        out.append(h);
        continue;
      }
      const p = document.createElement("p");
      p.className = "res " + (r.ok ? "pass" : "fail");
      p.textContent = `${r.ok ? "PASS" : "FAIL"}  ${r.label}` +
                      (r.detail ? `  — ${r.detail}` : "");
      out.append(p);
      if (!r.ok && r.note) {
        const n = document.createElement("p");
        n.className = "hint";
        n.textContent = r.note;
        out.append(n);
      }
    }
    const s = document.createElement("p");
    s.className = "summary";
    s.textContent = `${pass} passed, ${fail} to fix.`;
    out.append(s);
  });
}
