"use client";

import {
  createContext,
  useCallback,
  useContext,
  useEffect,
  useState,
  type ReactNode,
} from "react";
import { api } from "@/lib/api";
import { clearToken, getToken, setToken } from "@/lib/token";

export type User = {
  id: number;
  name: string;
  email: string;
  created_at: string | null;
};

type AuthContextValue = {
  user: User | null;
  loading: boolean;
  login: (email: string, password: string) => Promise<void>;
  register: (
    name: string,
    email: string,
    password: string,
    passwordConfirmation: string
  ) => Promise<void>;
  logout: () => Promise<void>;
};

const AuthContext = createContext<AuthContextValue | null>(null);

export function AuthProvider({ children }: { children: ReactNode }) {
  const [user, setUser] = useState<User | null>(null);
  const [loading, setLoading] = useState(true);

  useEffect(() => {
    let active = true;

    // Bootstrap auth from a persisted token. Kept inside an async helper
    // (not the effect body) so the state updates happen in a callback,
    // and guarded by `active` to avoid setting state after unmount.
    async function bootstrap() {
      const token = getToken();
      if (!token) {
        if (active) setLoading(false);
        return;
      }
      try {
        const res = await api.get<{ ok: boolean; data: User }>("/user");
        if (active) setUser(res.data.data);
      } catch {
        clearToken();
      } finally {
        if (active) setLoading(false);
      }
    }

    bootstrap();
    return () => {
      active = false;
    };
  }, []);

  const login = useCallback(async (email: string, password: string) => {
    const res = await api.post<{ data: { token: string; user: User } }>(
      "/login",
      { email, password }
    );
    setToken(res.data.data.token);
    setUser(res.data.data.user);
  }, []);

  const register = useCallback(
    async (
      name: string,
      email: string,
      password: string,
      passwordConfirmation: string
    ) => {
      const res = await api.post<{ data: { token: string; user: User } }>(
        "/register",
        {
          name,
          email,
          password,
          password_confirmation: passwordConfirmation,
        }
      );
      setToken(res.data.data.token);
      setUser(res.data.data.user);
    },
    []
  );

  const logout = useCallback(async () => {
    try {
      await api.post("/logout");
    } finally {
      clearToken();
      setUser(null);
    }
  }, []);

  return (
    <AuthContext.Provider value={{ user, loading, login, register, logout }}>
      {children}
    </AuthContext.Provider>
  );
}

export function useAuth(): AuthContextValue {
  const ctx = useContext(AuthContext);
  if (!ctx) throw new Error("useAuth must be used within AuthProvider");
  return ctx;
}
