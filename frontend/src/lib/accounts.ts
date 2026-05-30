import {
  useMutation,
  useQuery,
  useQueryClient,
} from "@tanstack/react-query";
import { api } from "@/lib/api";
import type { Platform } from "@/lib/platforms";

/**
 * A connected social account. The access_token is a secret and is never
 * returned by the API -- `has_token` tells the UI the account is wired up.
 */
export type SocialAccount = {
  id: number;
  platform: Platform;
  page_id: string | null;
  author_urn: string | null;
  has_token: boolean;
  created_at: string | null;
  updated_at: string | null;
};

/** Payload for connecting a new account (matches StoreSocialAccountRequest). */
export type CreateAccountInput = {
  platform: Platform;
  access_token: string;
  page_id?: string | null;
  author_urn?: string | null;
};

/** Payload for editing an account (matches UpdateSocialAccountRequest). */
export type UpdateAccountInput = {
  id: number;
  // platform is immutable on the backend; the form keeps it disabled.
  access_token?: string;
  page_id?: string | null;
  author_urn?: string | null;
};

export function useAccounts() {
  return useQuery({
    queryKey: ["accounts"],
    queryFn: async () => {
      const res = await api.get<{ data: SocialAccount[] }>("/social-accounts");
      return res.data.data;
    },
  });
}

export function useCreateAccount() {
  const qc = useQueryClient();
  return useMutation({
    mutationFn: async (input: CreateAccountInput) => {
      const res = await api.post<{ data: SocialAccount }>(
        "/social-accounts",
        input
      );
      return res.data.data;
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: ["accounts"] });
      qc.invalidateQueries({ queryKey: ["dashboard"] });
    },
  });
}

export function useUpdateAccount() {
  const qc = useQueryClient();
  return useMutation({
    mutationFn: async ({ id, ...input }: UpdateAccountInput) => {
      const res = await api.put<{ data: SocialAccount }>(
        `/social-accounts/${id}`,
        input
      );
      return res.data.data;
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: ["accounts"] });
      qc.invalidateQueries({ queryKey: ["dashboard"] });
    },
  });
}

export function useDeleteAccount() {
  const qc = useQueryClient();
  return useMutation({
    mutationFn: async (id: number) => {
      await api.delete(`/social-accounts/${id}`);
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: ["accounts"] });
      qc.invalidateQueries({ queryKey: ["dashboard"] });
    },
  });
}
