const STORAGE_KEY = "ai_prompt_token";

// Passport bearer token persistence. Kept in localStorage so the
// session survives reloads; the API client reads it on every request.
// Tradeoff: localStorage is readable by any script on the origin (XSS
// surface) — acceptable here since the SPA has no third-party embeds and
// the team has standardized on Passport bearer tokens (not Sanctum cookies).
export function getToken(): string | null {
  if (typeof window === "undefined") return null;
  return window.localStorage.getItem(STORAGE_KEY);
}

export function setToken(token: string): void {
  if (typeof window === "undefined") return;
  window.localStorage.setItem(STORAGE_KEY, token);
}

export function clearToken(): void {
  if (typeof window === "undefined") return;
  window.localStorage.removeItem(STORAGE_KEY);
}
