import {
  keepPreviousData,
  useMutation,
  useQuery,
  useQueryClient,
} from "@tanstack/react-query";
import { api } from "@/lib/api";
import type { Prompt, PostLog } from "@/lib/prompts";
import type { Schedule } from "@/lib/scheduling";

/** Derived workspace status for a piece of content. */
export type ContentStatus = "draft" | "scheduled" | "published";

/** Prompt enriched with Phase 3 derived fields (added to PromptResource). */
export type ContentItem = Prompt & {
  content_status?: ContentStatus;
};

type PageMeta = {
  current_page: number;
  last_page: number;
  per_page: number;
  total: number;
};

export type ContentStatusFilter = "all" | ContentStatus;
export type ContentSort = "newest" | "oldest";

export type ContentQuery = {
  search?: string;
  status?: ContentStatusFilter;
  sort?: ContentSort;
  page?: number;
};

/** Content Library list — reuses GET /prompts with optional params. */
export function useContent(params: ContentQuery = {}) {
  return useQuery({
    queryKey: ["content", params],
    queryFn: async () => {
      const res = await api.get<{ data: ContentItem[]; meta: PageMeta }>(
        "/prompts",
        { params }
      );
      return res.data;
    },
    // Keep the current page visible while the next query loads.
    placeholderData: keepPreviousData,
  });
}

/** Single content item with its publish logs + schedules (for the detail page). */
export function useContentItem(id: number | null) {
  return useQuery({
    queryKey: ["content", id],
    enabled: id != null,
    queryFn: async () => {
      const res = await api.get<{
        data: ContentItem;
        logs: PostLog[];
        schedules: Schedule[];
      }>(`/prompts/${id}`);
      return res.data;
    },
  });
}

/**
 * AI editing presets. Each maps a one-click action to a natural-language
 * instruction the backend's GeminiService.refine() understands. "custom"
 * lets the user type their own instruction.
 */
export const AI_EDIT_PRESETS: { key: string; label: string; instruction: string }[] = [
  { key: "rewrite", label: "Rewrite", instruction: "Rewrite this post while keeping the same meaning." },
  { key: "professional", label: "More professional", instruction: "Rewrite this post in a more professional, polished tone." },
  { key: "casual", label: "More casual", instruction: "Rewrite this post in a more casual, friendly tone." },
  { key: "shorter", label: "Make shorter", instruction: "Make this post noticeably shorter and more concise while keeping the key message." },
  { key: "longer", label: "Make longer", instruction: "Expand this post with more useful detail and context." },
  { key: "improve", label: "Improve", instruction: "Improve the clarity, flow, and impact of this post." },
  { key: "grammar", label: "Fix grammar", instruction: "Fix all spelling, grammar, and punctuation mistakes in this post." },
];

/** AI edit (preview-only): returns revised text, does not persist. */
export function useRefineContent() {
  return useMutation({
    mutationFn: async (vars: {
      id: number;
      instruction: string;
      content?: string;
      action?: string;
    }) => {
      const res = await api.post<{ data: { content: string } }>(
        `/prompts/${vars.id}/refine`,
        { instruction: vars.instruction, content: vars.content, action: vars.action }
      );
      return res.data.data.content;
    },
  });
}

/** Edit content fields (title/content/image_url). */
export function useUpdateContent() {
  const qc = useQueryClient();
  return useMutation({
    mutationFn: async ({
      id,
      ...body
    }: {
      id: number;
      title?: string | null;
      content?: string;
      image_url?: string | null;
    }) => {
      const res = await api.put<{ data: Prompt }>(`/prompts/${id}`, body);
      return res.data.data;
    },
    onSuccess: (data) => {
      qc.invalidateQueries({ queryKey: ["prompts"] });
      qc.invalidateQueries({ queryKey: ["content"] });
      qc.invalidateQueries({ queryKey: ["prompt", data.id] });
      qc.invalidateQueries({ queryKey: ["content", data.id] });
      qc.invalidateQueries({ queryKey: ["dashboard"] });
    },
  });
}

/** Duplicate content as a fresh draft. */
export function useDuplicateContent() {
  const qc = useQueryClient();
  return useMutation({
    mutationFn: async (id: number) => {
      const res = await api.post<{ data: Prompt }>(`/prompts/${id}/duplicate`, {});
      return res.data.data;
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: ["prompts"] });
      qc.invalidateQueries({ queryKey: ["content"] });
      qc.invalidateQueries({ queryKey: ["dashboard"] });
    },
  });
}
