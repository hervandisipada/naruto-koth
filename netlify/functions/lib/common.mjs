import { getStore } from "@netlify/blobs";
import defaultStateTemplate from "./default-state.json" with { type: "json" };

export function jsonResponse(body, status = 200, extraHeaders = {}) {
  return new Response(JSON.stringify(body), {
    status,
    headers: {
      "content-type": "application/json; charset=utf-8",
      "cache-control": "no-store",
      ...extraHeaders,
    },
  });
}

export function getRoomKey(request, body = {}) {
  const url = new URL(request.url);
  const bodyRoom = body && typeof body === "object" && !Array.isArray(body) ? body.room : null;
  const raw = url.searchParams.get("room") || url.searchParams.get("key") || bodyRoom || "hervandisipada";
  return String(raw).replace(/[^a-zA-Z0-9_-]/g, "").slice(0, 64) || "hervandisipada";
}

export async function readJson(request, maxBytes = 1_000_000) {
  const contentLength = Number(request.headers.get("content-length") || 0);
  if (contentLength > maxBytes) {
    return { error: "Ukuran request terlalu besar.", status: 413 };
  }

  const raw = await request.text();
  if (new TextEncoder().encode(raw).byteLength > maxBytes) {
    return { error: "Ukuran request terlalu besar.", status: 413 };
  }
  try {
    return { value: raw ? JSON.parse(raw) : {} };
  } catch {
    return { error: "Payload JSON tidak valid.", status: 400 };
  }
}

export function defaultState() {
  return structuredClone(defaultStateTemplate);
}

function getStateStore() {
  return getStore("naruto-koth-state");
}

export async function readState(room) {
  const stored = await getStateStore().get(room, { type: "json" });
  if (stored && stored.state && typeof stored.state === "object") {
    return {
      state: stored.state,
      version: Number.isInteger(stored.version) ? stored.version : 0,
    };
  }
  return { state: defaultState(), version: 0 };
}

export async function writeState(room, state, version) {
  await getStateStore().setJSON(room, { state, version });
}

export function unwrapStatePayload(value) {
  if (
    value &&
    typeof value === "object" &&
    !Array.isArray(value) &&
    value.state &&
    typeof value.state === "object" &&
    !Array.isArray(value.state) &&
    !("p1" in value) &&
    !("queue" in value) &&
    !("saved" in value) &&
    !("tierStatus" in value)
  ) {
    return value.state;
  }
  return value;
}

export function hasStateShape(value) {
  return Boolean(
    value &&
      typeof value === "object" &&
      !Array.isArray(value) &&
      ("p1" in value ||
        "queue" in value ||
        "saved" in value ||
        "tierStatus" in value ||
        "masterMode" in value ||
        "arena1v1" in value),
  );
}

export function getSecurityStore() {
  return getStore("naruto-koth-security");
}
