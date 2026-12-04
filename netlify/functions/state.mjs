import {
  getRoomKey,
  hasStateShape,
  jsonResponse,
  readJson,
  readState,
  unwrapStatePayload,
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
  const url = new URL(request.url);
  try {
    if (request.method === "GET") {
      const current = await readState(room);
      if (url.searchParams.get("download") === "1") {
        const exportState = { ...current.state };
        delete exportState._version;
        delete exportState._ts;
        delete exportState._clientId;
        delete exportState.room;
        const dateStr = new Date().toISOString().slice(0, 10);
        return new Response(JSON.stringify(exportState, null, 2), {
          status: 200,
          headers: {
            "content-type": "application/json; charset=utf-8",
            "cache-control": "no-store",
            "content-disposition": `attachment; filename="naruto_koth_backup_${room}_${dateStr}.json"`,
          },
        });
      }
      return jsonResponse({ ...current.state, _version: current.version });
    }

    if (!hasAdminSession(request, room)) {
      return jsonResponse({ error: "Silakan login admin terlebih dahulu." }, 401);
    }

    const parsed = await readJson(request, 5_000_000);
    if (parsed.error) return jsonResponse({ error: parsed.error }, parsed.status);
    const incomingState = unwrapStatePayload(parsed.value);
    if (!hasStateShape(incomingState)) {
      return jsonResponse({ error: "Struktur state tidak sesuai." }, 400);
    }

    const current = await readState(room);
    const state = { ...incomingState };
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
