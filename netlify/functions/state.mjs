import {
  getRoomKey,
  hasStateShape,
  jsonResponse,
  readJson,
  readState,
  writeState,
} from "./lib/common.mjs";
import { hasAdminSession } from "./lib/session.mjs";

export default async function handler(request) {
  if (request.method === "OPTIONS") {
    return new Response(null, { status: 204 });
  }
  if (request.method !== "GET" && request.method !== "POST") {
    return jsonResponse({ error: "Method tidak didukung." }, 405, { allow: "GET, POST, OPTIONS" });
  }

  const room = getRoomKey(request);
  try {
    if (request.method === "GET") {
      const current = await readState(room);
      return jsonResponse({ ...current.state, _version: current.version });
    }

    if (!hasAdminSession(request, room)) {
      return jsonResponse({ error: "Silakan login admin terlebih dahulu." }, 401);
    }

    const parsed = await readJson(request);
    if (parsed.error) return jsonResponse({ error: parsed.error }, parsed.status);
    if (!hasStateShape(parsed.value)) {
      return jsonResponse({ error: "Struktur state tidak sesuai." }, 400);
    }

    const current = await readState(room);
    const state = { ...parsed.value };
    delete state._version;
    delete state.room;
    const version = current.version + 1;
    await writeState(room, state, version);
    return jsonResponse({ status: "ok", room, version });
  } catch (error) {
    console.error("State function failed:", error);
    return jsonResponse({ error: "Gagal membaca atau menyimpan state." }, 500);
  }
}
