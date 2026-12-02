import { createHmac, timingSafeEqual } from "node:crypto";

const COOKIE_NAME = "koth_admin";
const SESSION_SECONDS = 24 * 60 * 60;

function getSecret() {
  const secret = process.env.KOTH_ADMIN_SESSION_SECRET;
  if (!secret || secret.length < 32) {
    throw new Error("KOTH_ADMIN_SESSION_SECRET harus diisi dengan minimal 32 karakter.");
  }
  return secret;
}

function sign(value) {
  return createHmac("sha256", getSecret()).update(value).digest("base64url");
}

export function createSessionCookie(room, request) {
  const payload = Buffer.from(
    JSON.stringify({ room, expiresAt: Math.floor(Date.now() / 1000) + SESSION_SECONDS }),
  ).toString("base64url");
  const token = `${payload}.${sign(payload)}`;
  const secure = new URL(request.url).protocol === "https:" ? "; Secure" : "";
  return `${COOKIE_NAME}=${token}; HttpOnly; SameSite=Lax; Path=/; Max-Age=${SESSION_SECONDS}${secure}`;
}

export function clearSessionCookie(request) {
  const secure = new URL(request.url).protocol === "https:" ? "; Secure" : "";
  return `${COOKIE_NAME}=; HttpOnly; SameSite=Lax; Path=/; Max-Age=0${secure}`;
}

export function hasAdminSession(request, room) {
  const cookieHeader = request.headers.get("cookie") || "";
  const cookie = cookieHeader
    .split(";")
    .map((part) => part.trim())
    .find((part) => part.startsWith(`${COOKIE_NAME}=`));
  if (!cookie) return false;

  const token = cookie.slice(COOKIE_NAME.length + 1);
  const separator = token.lastIndexOf(".");
  if (separator <= 0) return false;

  const payload = token.slice(0, separator);
  const suppliedSignature = Buffer.from(token.slice(separator + 1));
  const expectedSignature = Buffer.from(sign(payload));
  if (
    suppliedSignature.length !== expectedSignature.length ||
    !timingSafeEqual(suppliedSignature, expectedSignature)
  ) {
    return false;
  }

  try {
    const data = JSON.parse(Buffer.from(payload, "base64url").toString("utf8"));
    return data.room === room && Number(data.expiresAt) > Math.floor(Date.now() / 1000);
  } catch {
    return false;
  }
}
