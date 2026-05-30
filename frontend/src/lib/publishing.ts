import {
  useMutation,
  useQuery,
  useQueryClient,
} from "@tanstack/react-query";
import { api } from "@/lib/api";
import type { PostLog } from "@/lib/prompts";

export type { PostLog };

export type PublishInput = {
  prompt_id: number;
  account_ids: number[];
  schedule_mode: "now" | "later";
  /** ISO date-time, required when schedule_mode === "later". */
  publish_at?: string | null;
};

export type PublishResult = {
  dispatched: number;
  scheduled: boolean;
  scheduled_for: string | null;
};

type PageMeta = {
  current_page: number;
  last_page: number;
  per_page: number;
  total: number;
};

export type PostLogFilters = {
  platform?: string;
  status?: "success" | "failed";
};

export function usePublish() {
  const qc = useQueryClient();
  return useMutation({
    mutationFn: async (input: PublishInput) => {
      const res = await api.post<{ data: PublishResult }>("/publish", input);
      return res.data.data;
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: ["post-logs"] });
      qc.invalidateQueries({ queryKey: ["prompts"] });
      qc.invalidateQueries({ queryKey: ["dashboard"] });
    },
  });
}

export function usePostLogs(filters: PostLogFilters = {}) {
  return useQuery({
    queryKey: ["post-logs", filters],
    queryFn: async () => {
      const res = await api.get<{ data: PostLog[]; meta: PageMeta }>(
        "/post-logs",
        { params: filters }
      );
      return res.data;
    },
  });
}
