import { createHash, randomBytes, randomUUID, timingSafeEqual } from "node:crypto";
import {
  getRoomKey,
  getSecurityStore,
  jsonResponse,
  readJson,
  readState,
  writeState,
} from "./lib/common.mjs";
import characters from "../../api/characters_data.json" with { type: "json" };

const PAYMENT_METHODS = new Set(["tiktok", "sociabuzz"]);
const TIERS = new Set(["FREE", "VIP", "SROBOT"]);
const MODES = new Set(["1V1", "DUO", "TIM", "TRIO"]);
const BANNED_CHARACTER_IDS = new Set([25]);
const FREE_LOCKED_CHARACTER_IDS = new Set([
  8, 9, 12, 19, 21, 26, 30, 34, 48, 51, 53, 72, 82, 83, 86, 116, 118, 120, 133, 134, 145, 146, 148, 152, 155,
]);

function normalizeCharacter(name) {
  return String(name || "").toLocaleLowerCase("id").replace(/[^a-z0-9]/g, "");
}

const VALID_CHARACTER_NAMES = new Set(
  characters
    .flatMap((character) => [character.name, character.short1v1])
    .map(normalizeCharacter),
);
const BANNED_CHARACTER_NAMES = new Set(
  characters
    .filter((character) => BANNED_CHARACTER_IDS.has(character.id))
    .flatMap((character) => [character.name, character.short1v1])
    .map(normalizeCharacter),
);
const FREE_LOCKED_CHARACTER_NAMES = new Set(
  characters
    .filter((character) => FREE_LOCKED_CHARACTER_IDS.has(character.id))
    .flatMap((character) => [character.name, character.short1v1])
    .map((name) => String(name || "").toLocaleLowerCase("id").replace(/[^a-z0-9]/g, "")),
);

function normalizeName(name) {
  return String(name || "").trim().toLocaleLowerCase("id");
}

function activePlayers(state) {
  const players = [state.p1, state.p2];
  for (const key of ["arena1v1", "arenaDuo", "arenaTim"]) {
    const arena = state[key];
    if (arena && typeof arena === "object") players.push(arena.p1, arena.p2);
  }
  for (const key of ["queue", "saved", "pendingApprovals"]) {
    if (Array.isArray(state[key])) players.push(...state[key]);
  }
  return players.filter((player) => player && typeof player.name === "string");
}

function hashToken(token) {
  return createHash("sha256").update(token).digest("hex");
}

function tokensMatch(left, right) {
  const a = Buffer.from(String(left || ""));
  const b = Buffer.from(String(right || ""));
  return a.length === b.length && timingSafeEqual(a, b);
}

async function registerPlayer(room, body) {
  const input = body.player;
  if (!input || typeof input !== "object" || Array.isArray(input)) {
    return { error: "Data pendaftaran tidak valid.", status: 400 };
  }

  const name = String(input.name || "").trim();
  const submittedChar = String(input.char || "");
  const tier = String(input.type || "FREE").trim().toUpperCase();
  const ticketMode = String(input.ticketMode || "1v1").trim().toUpperCase();
  const note = String(input.note == null ? "" : input.note);
  const hasCharNames = Object.prototype.hasOwnProperty.call(input, "charNames");
  if (hasCharNames && (!Array.isArray(input.charNames) || input.charNames.some((entry) => typeof entry !== "string"))) {
    return { error: "Nama karakter tidak valid.", status: 400 };
  }
  const submittedCharNames = hasCharNames ? input.charNames : [];
  const wholeCharacter = characters.find((character) =>
    [character.name, character.short1v1].some((candidate) => normalizeCharacter(candidate) === normalizeCharacter(submittedChar)),
  );
  const legacyCharacters = wholeCharacter
    ? [submittedChar]
    : submittedChar.split("/").map((character) => character.trim()).filter(Boolean);
  const selectedCharacters = hasCharNames ? submittedCharNames : legacyCharacters;
  const charNames = hasCharNames
    ? submittedCharNames
    : selectedCharacters.map((selected) => {
      const normalized = normalizeCharacter(selected);
      return characters.find((character) =>
        [character.name, character.short1v1].some((candidate) => normalizeCharacter(candidate) === normalized),
      )?.name || selected;
    });
  const char = ticketMode === "1V1"
    ? (submittedChar || charNames[0] || "")
    : charNames.join(" / ");
  const hasCharNotes = Object.prototype.hasOwnProperty.call(input, "charNotes");
  const charNotes = hasCharNotes && Array.isArray(input.charNotes)
    ? input.charNotes.map((entry) => typeof entry === "string" ? entry : "")
    : [];
  const matchesLeft = Number(input.matchesLeft || 1);
  if (!name || name.length > 120 || !char || char.length > 255 || submittedChar.length > 255 || note.length > 500) {
    return { error: "Nama, karakter, atau catatan tidak valid.", status: 400 };
  }
  if (!TIERS.has(tier) || !MODES.has(ticketMode) || !Number.isInteger(matchesLeft) || matchesLeft < 1 || matchesLeft > 20) {
    return { error: "Tier, mode, atau jumlah match tidak valid.", status: 400 };
  }
  const requiredCharacterCount = ticketMode === "1V1" ? [1] : ticketMode === "DUO" ? [2] : [2, 3];
  if (
    !requiredCharacterCount.includes(selectedCharacters.length) ||
    selectedCharacters.some((character) =>
      !character.trim() || !VALID_CHARACTER_NAMES.has(normalizeCharacter(character)),
    )
  ) {
    return { error: "Karakter tidak sesuai dengan roster atau mode pertandingan.", status: 400 };
  }
  if (
    (hasCharNotes && (!Array.isArray(input.charNotes) || input.charNotes.some((entry) => typeof entry !== "string"))) ||
    (hasCharNotes && charNotes.length !== selectedCharacters.length) ||
    charNotes.some((entry) => entry.length > 300)
  ) {
    return { error: "Catatan per karakter tidak valid.", status: 400 };
  }
  if (selectedCharacters.some((character) => BANNED_CHARACTER_NAMES.has(normalizeCharacter(character)))) {
    return { error: "Karakter tersebut tidak dapat dipilih.", status: 400 };
  }
  if (
    tier === "FREE" &&
    selectedCharacters.some((character) => FREE_LOCKED_CHARACTER_NAMES.has(normalizeCharacter(character)))
  ) {
    return { error: "Karakter tersebut hanya tersedia untuk VIP/SROBOT.", status: 400 };
  }

  const current = await readState(room);
  const state = current.state;
  const normalizedName = normalizeName(name);
  const duplicate = activePlayers(state).some((player) => normalizeName(player.name) === normalizedName);
  if (duplicate) {
    return { error: `Nama "${name}" sudah terdaftar atau sedang menunggu.`, status: 409 };
  }

  const now = Date.now();
  if (tier === "FREE") {
    const freeLastReq = state.freeLastReq && typeof state.freeLastReq === "object"
      ? Number(state.freeLastReq[normalizedName] || 0)
      : 0;
    const lastMs = freeLastReq > 1e11 ? freeLastReq : freeLastReq * 1000;
    if (lastMs && now - lastMs < 30 * 60 * 1000) {
      return { error: "Nama ini baru saja mendaftar jalur FREE. Coba lagi setelah 30 menit.", status: 429 };
    }
  }

  const player = {
    id: `${tier === "FREE" ? "pl" : "pnd"}_${randomUUID()}`,
    name,
    char,
    charNames,
    note,
    charNotes,
    matchesLeft,
    ws: 0,
    type: tier,
    ticketMode,
    registeredAt: now,
    queueEnteredAt: now,
    status: tier === "FREE" ? "APPROVED" : "PENDING",
  };

  if (!Array.isArray(state.registeredUsers)) state.registeredUsers = [];
  if (!state.registeredUsers.some((entry) => normalizeName(typeof entry === "string" ? entry : entry?.name) === normalizedName)) {
    state.registeredUsers.push(name);
  }

  let paymentToken;
  if (tier === "FREE") {
    if (!Array.isArray(state.queue)) state.queue = [];
    state.queue.push(player);
    if (!state.freeLastReq || typeof state.freeLastReq !== "object") state.freeLastReq = {};
    state.freeLastReq[normalizedName] = Math.floor(now / 1000);
  } else {
    if (!Array.isArray(state.pendingApprovals)) state.pendingApprovals = [];
    player.giftConfirmed = false;
    player.paymentMethod = "";
    state.pendingApprovals.push(player);
    paymentToken = randomBytes(32).toString("base64url");
    await getSecurityStore().set(`payment:${room}:${player.id}`, hashToken(paymentToken));
  }

  const version = current.version + 1;
  await writeState(room, state, version);
  return {
    state: { ...state, _version: version },
    player,
    paymentToken,
  };
}

async function updatePayment(room, body) {
  const playerId = String(body.playerId || "");
  const paymentToken = String(body.paymentToken || "");
  if (!playerId || !paymentToken || typeof body.giftConfirmed !== "boolean") {
    return { error: "Data pembayaran tidak valid.", status: 400 };
  }

  const savedTokenHash = await getSecurityStore().get(`payment:${room}:${playerId}`);
  const suppliedTokenHash = hashToken(paymentToken);
  if (!savedTokenHash || !tokensMatch(savedTokenHash, suppliedTokenHash)) {
    return { error: "Token pendaftaran tidak valid atau sudah kedaluwarsa." , status: 403 };
  }

  const method = String(body.paymentMethod || "");
  if (method && !PAYMENT_METHODS.has(method)) {
    return { error: "Metode pembayaran tidak valid.", status: 400 };
  }

  const current = await readState(room);
  const state = current.state;
  const player = Array.isArray(state.pendingApprovals)
    ? state.pendingApprovals.find((entry) => entry && entry.id === playerId)
    : null;
  if (!player) return { error: "Pendaftaran tidak ditemukan.", status: 404 };

  player.giftConfirmed = body.giftConfirmed;
  if (method) player.paymentMethod = method;
  else if (!body.giftConfirmed) player.paymentMethod = "";

  const version = current.version + 1;
  await writeState(room, state, version);
  return { state: { ...state, _version: version } };
}

export default async function handler(request) {
  if (request.method === "OPTIONS") {
    return new Response(null, { status: 204 });
  }
  if (request.method !== "POST") {
    return jsonResponse({ error: "Method tidak didukung." }, 405, { allow: "POST, OPTIONS" });
  }

  const parsed = await readJson(request, 16_384);
  if (parsed.error) return jsonResponse({ error: parsed.error }, parsed.status);
  const body = parsed.value;
  if (!body || typeof body !== "object" || Array.isArray(body)) {
    return jsonResponse({ error: "Payload JSON tidak valid." }, 400);
  }
  const room = getRoomKey(request, body);

  try {
    let result;
    if (body.action === "register") {
      result = await registerPlayer(room, body);
    } else if (body.action === "payment") {
      result = await updatePayment(room, body);
    } else {
      return jsonResponse({ error: "Action tidak didukung." }, 400);
    }
    if (result.error) {
      const { error, status } = result;
      return jsonResponse({ error }, status);
    }
    return jsonResponse(result);
  } catch (error) {
    console.error("Registration function failed:", error);
    return jsonResponse({ error: "Gagal menyimpan pendaftaran." }, 500);
  }
}
