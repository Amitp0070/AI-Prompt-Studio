import axios, { AxiosError } from "axios";
import { clearToken, getToken } from "@/lib/token";

const baseURL =
  process.env.NEXT_PUBLIC_API_URL ?? "http://localhost:8000/api/v1";

export const api = axios.create({
  baseURL,
  // Fail fast instead of hanging forever on a stalled network/server.
  timeout: 15000,
  headers: { Accept: "application/json" },
});

api.interceptors.request.use((config) => {
  const token = getToken();
  if (token) {
    config.headers.Authorization = `Bearer ${token}`;
  }
  return config;
});

api.interceptors.response.use(
  (response) => response,
  (error: AxiosError) => {
    if (error.response?.status === 401 && typeof window !== "undefined") {
      clearToken();
      // Avoid redirect loops while already on an auth page.
      if (!window.location.pathname.startsWith("/login")) {
        window.location.assign("/login");
      }
    }
    return Promise.reject(error);
  }
);

// Laravel `{ ok, error: { code, message } }` envelope + validation errors,
// plus user-friendly handling of timeout / offline / server-down cases.
export function apiErrorMessage(error: unknown, fallback = "Something went wrong."): string {
  if (axios.isAxiosError(error)) {
    // Timeout (request aborted by the client-side timeout).
    if (error.code === "ECONNABORTED") {
      return "That took too long. Check your connection and try again.";
    }
    // No response at all → network failure / server unreachable / offline.
    if (!error.response) {
      if (typeof navigator !== "undefined" && navigator.onLine === false) {
        return "You appear to be offline. Reconnect and try again.";
      }
      return "Can't reach the server. Please try again in a moment.";
    }
    const status = error.response.status;
    const data = error.response.data as
      | { error?: { message?: string }; message?: string; errors?: Record<string, string[]> }
      | undefined;
    if (data?.errors) {
      const first = Object.values(data.errors)[0];
      if (first?.[0]) return first[0];
    }
    if (status >= 500) {
      return data?.error?.message ?? "The server hit an error. Please try again shortly.";
    }
    return data?.error?.message ?? data?.message ?? fallback;
  }
  return fallback;
}
