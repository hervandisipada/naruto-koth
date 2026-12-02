import { promisify } from "node:util";
import {
  createHash,
  randomBytes,
  scrypt as scryptCallback,
  timingSafeEqual,
} from "node:crypto";
import { getRoomKey, getSecurityStore, jsonResponse, readJson } from "./lib/common.mjs";
import {
  clearSessionCookie,
  createSessionCookie,
  hasAdminSession,
} from "./lib/session.mjs";

const scrypt = promisify(scryptCallback);

async function createPinRecord(pin) {
  const salt = randomBytes(16);
  const hash = await scrypt(pin, salt, 64);
  return { salt: salt.toString("base64"), hash: Buffer.from(hash).toString("base64") };
}

async function verifyPin(pin, record) {
  if (!record || typeof record.salt !== "string" || typeof record.hash !== "string") return false;
  const salt = Buffer.from(record.salt, "base64");
  const expected = Buffer.from(record.hash, "base64");
  const actual = Buffer.from(await scrypt(pin, salt, expected.length));
  return expected.length === actual.length && timingSafeEqual(expected, actual);
}

function pinStoreKey(room) {
  return `pin:${room}`;
}

async function readPinRecord(room) {
  return getSecurityStore().get(pinStoreKey(room), { type: "json" });
}

async function checkPin(room, pin) {
  const stored = await readPinRecord(room);
  if (stored) return verifyPin(pin, stored);

  const configuredPin = process.env.KOTH_ADMIN_PIN;
  if (!configuredPin || !/^\d{4}$/.test(configuredPin)) {
    throw new Error("KOTH_ADMIN_PIN harus diatur sebagai PIN 4 digit.");
  }
  const supplied = Buffer.from(pin);
  const expected = Buffer.from(configuredPin);
  return supplied.length === expected.length && timingSafeEqual(supplied, expected);
}

async function savePin(room, pin) {
  await getSecurityStore().setJSON(pinStoreKey(room), await createPinRecord(pin));
}

function loginAttemptKey(request, room) {
  const address =
    request.headers.get("x-nf-client-connection-ip") ||
    request.headers.get("x-forwarded-for")?.split(",")[0].trim() ||
    "unknown";
  const fingerprint = createHash("sha256").update(address).digest("hex");
  return `login-attempts:${room}:${fingerprint}`;
}

export default async function handler(request) {
  if (request.method === "OPTIONS") {
    return new Response(null, { status: 204 });
  }
  if (request.method !== "GET" && request.method !== "POST") {
    return jsonResponse({ error: "Method tidak didukung." }, 405, { allow: "GET, POST, OPTIONS" });
  }

  let body = {};
  if (request.method === "POST") {
    const parsed = await readJson(request, 16_384);
    if (parsed.error) return jsonResponse({ error: parsed.error }, parsed.status);
    body = parsed.value;
    if (!body || typeof body !== "object" || Array.isArray(body)) {
      return jsonResponse({ error: "Payload JSON tidak valid." }, 400);
    }
  }
  const room = getRoomKey(request, body);
  const action = request.method === "GET"
    ? new URL(request.url).searchParams.get("action") || "status"
    : String(body.action || "");

  try {
    if (request.method === "GET" && action === "status") {
      const authenticated = hasAdminSession(request, room);
      return jsonResponse({ authenticated, room, username: authenticated ? "admin" : null });
    }

    if (request.method === "POST" && action === "login") {
      const pin = String(body.pin || "").trim();
      if (!/^\d{4}$/.test(pin)) {
        return jsonResponse({ authenticated: false, error: "PIN harus tepat 4 digit angka." }, 400);
      }
      const store = getSecurityStore();
      const attemptKey = loginAttemptKey(request, room);
      const attempts = await store.get(attemptKey, { type: "json" });
      if (attempts && Number(attempts.lockedUntil) > Date.now()) {
        return jsonResponse({ authenticated: false, error: "Terlalu banyak percobaan. Coba lagi dalam 15 menit." }, 429);
      }
      if (!(await checkPin(room, pin))) {
        const now = Date.now();
        const windowStartedAt =
          attempts && now - Number(attempts.windowStartedAt) < 15 * 60 * 1000
            ? Number(attempts.windowStartedAt)
            : now;
        const count =
          attempts && windowStartedAt === Number(attempts.windowStartedAt)
            ? Number(attempts.count || 0) + 1
            : 1;
        await store.setJSON(attemptKey, {
          count,
          windowStartedAt,
          lockedUntil: count >= 5 ? now + 15 * 60 * 1000 : 0,
        });
        if (count >= 5) {
          return jsonResponse({ authenticated: false, error: "Terlalu banyak percobaan. Coba lagi dalam 15 menit." }, 429);
        }
        return jsonResponse({ authenticated: false, error: "PIN SALAH!" }, 401);
      }
      await store.delete(attemptKey);
      if (!(await readPinRecord(room))) await savePin(room, pin);
      return jsonResponse(
        { authenticated: true, room, username: "admin" },
        200,
        { "set-cookie": createSessionCookie(room, request) },
      );
    }

    if (request.method === "POST" && action === "logout") {
      return jsonResponse(
        { authenticated: false, room },
        200,
        { "set-cookie": clearSessionCookie(request) },
      );
    }

    if (request.method === "POST" && action === "change_pin") {
      if (!hasAdminSession(request, room)) {
        return jsonResponse({ error: "Silakan login admin terlebih dahulu." }, 401);
      }
      const oldPin = String(body.old_pin || "").trim();
      const newPin = String(body.new_pin || "").trim();
      if (!/^\d{4}$/.test(newPin)) {
        return jsonResponse({ error: "PIN baru harus tepat 4 digit angka." }, 400);
      }
      if (!(await checkPin(room, oldPin))) {
        return jsonResponse({ error: "PIN lama tidak sesuai." }, 403);
      }
      await savePin(room, newPin);
      return jsonResponse({ status: "ok", message: "PIN admin berhasil diperbarui." });
    }

    return jsonResponse({ error: "Action tidak didukung." }, 400);
  } catch (error) {
    console.error("Auth function failed:", error);
    return jsonResponse({ error: error.message || "Konfigurasi autentikasi belum siap." }, 500);
  }
}
