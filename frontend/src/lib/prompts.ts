import {
  useMutation,
  useQuery,
  useQueryClient,
} from "@tanstack/react-query";
import { api } from "@/lib/api";

export type PromptStatus = "pending" | "posted";

export type Prompt = {
  id: number;
  title: string;
  content: string;
  image_url: string | null;
  status: PromptStatus;
  created_at: string | null;
  updated_at: string | null;
};

export type PostLog = {
  id: number;
  prompt_id: number;
  platform: string;
  status: "success" | "failed";
  response: string | null;
  created_at: string | null;
};

type PageMeta = {
  current_page: number;
  last_page: number;
  per_page: number;
  total: number;
};

export function usePrompts() {
  return useQuery({
    queryKey: ["prompts"],
    queryFn: async () => {
      const res = await api.get<{ data: Prompt[]; meta: PageMeta }>("/prompts");
      return res.data;
    },
  });
}

export function usePrompt(id: number | null) {
  return useQuery({
    queryKey: ["prompt", id],
    enabled: id != null,
    queryFn: async () => {
      const res = await api.get<{ data: Prompt; logs: PostLog[] }>(
        `/prompts/${id}`
      );
      return res.data;
    },
  });
}

export function useGeneratePrompt() {
  const qc = useQueryClient();
  return useMutation({
    mutationFn: async (topic: string) => {
      const res = await api.post<{ data: Prompt }>("/prompts", { topic });
      return res.data.data;
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: ["prompts"] });
      qc.invalidateQueries({ queryKey: ["dashboard"] });
    },
  });
}

export function useDeletePrompt() {
  const qc = useQueryClient();
  return useMutation({
    mutationFn: async (id: number) => {
      await api.delete(`/prompts/${id}`);
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: ["prompts"] });
      qc.invalidateQueries({ queryKey: ["dashboard"] });
    },
  });
}
