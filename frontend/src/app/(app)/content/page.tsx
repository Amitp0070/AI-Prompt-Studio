"use client";

import { useEffect, useState } from "react";
import Link from "next/link";
import {
  Library,
  Sparkles,
  Search,
  LayoutGrid,
  List,
  MoreVertical,
  Eye,
  Pencil,
  Copy,
  Trash2,
  Send,
  CalendarClock,
} from "lucide-react";
import { toast } from "sonner";
import { Button } from "@/components/ui/button";
import { Badge } from "@/components/ui/badge";
import { Card } from "@/components/ui/card";
import { Skeleton } from "@/components/ui/skeleton";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { Textarea } from "@/components/ui/textarea";
import {
  Dialog,
  DialogContent,
  DialogDescription,
  DialogFooter,
  DialogHeader,
  DialogTitle,
} from "@/components/ui/dialog";
import {
  Select,
  SelectContent,
  SelectItem,
  SelectTrigger,
  SelectValue,
} from "@/components/ui/select";
import {
  DropdownMenu,
  DropdownMenuContent,
  DropdownMenuItem,
  DropdownMenuSeparator,
  DropdownMenuTrigger,
} from "@/components/ui/dropdown-menu";
import { apiErrorMessage } from "@/lib/api";
import { useDeletePrompt } from "@/lib/prompts";
import {
  useContent,
  useUpdateContent,
  useDuplicateContent,
  type ContentItem,
  type ContentStatusFilter,
  type ContentSort,
} from "@/lib/content";

function formatDate(iso: string | null): string {
  if (!iso) return "";
  return new Date(iso).toLocaleDateString(undefined, {
    month: "short",
    day: "numeric",
    year: "numeric",
  });
}

function StatusBadge({ status }: { status?: string }) {
  const map: Record<string, string> = {
    published: "bg-success/10 text-success",
    scheduled: "bg-primary/10 text-primary",
    draft: "bg-warning/10 text-warning",
  };
  const label = status ? status[0].toUpperCase() + status.slice(1) : "Draft";
  return (
    <Badge variant="secondary" className={map[status ?? "draft"] ?? ""}>
      {label}
    </Badge>
  );
}

const STATUS_FILTERS: { value: ContentStatusFilter; label: string }[] = [
  { value: "all", label: "All" },
  { value: "draft", label: "Draft" },
  { value: "published", label: "Published" },
  { value: "scheduled", label: "Scheduled" },
];

function EditDialog({
  item,
  onOpenChange,
}: {
  item: ContentItem | null;
  onOpenChange: (open: boolean) => void;
}) {
  const update = useUpdateContent();
  const [title, setTitle] = useState("");
  const [content, setContent] = useState("");
  const [seeded, setSeeded] = useState<number | null>(null);

  if (item && seeded !== item.id) {
    setSeeded(item.id);
    setTitle(item.title ?? "");
    setContent(item.content ?? "");
  }
  if (!item && seeded !== null) setSeeded(null);

  async function save(e: React.FormEvent) {
    e.preventDefault();
    if (!item) return;
    try {
      await update.mutateAsync({ id: item.id, title, content });
      toast.success("Content updated.");
      onOpenChange(false);
    } catch (err) {
      toast.error(apiErrorMessage(err, "Couldn't save."));
    }
  }

  return (
    <Dialog open={item !== null} onOpenChange={onOpenChange}>
      <DialogContent className="max-w-lg">
        <DialogHeader>
          <DialogTitle>Edit content</DialogTitle>
          <DialogDescription>Update the title and body.</DialogDescription>
        </DialogHeader>
        <form onSubmit={save} className="space-y-4">
          <div className="space-y-1.5">
            <Label htmlFor="edit-title">Title</Label>
            <Input
              id="edit-title"
              value={title}
              onChange={(e) => setTitle(e.target.value)}
            />
          </div>
          <div className="space-y-1.5">
            <Label htmlFor="edit-content">Content</Label>
            <Textarea
              id="edit-content"
              value={content}
              onChange={(e) => setContent(e.target.value)}
              className="min-h-48 text-sm leading-relaxed"
            />
          </div>
          <DialogFooter>
            <Button type="button" variant="outline" onClick={() => onOpenChange(false)}>
              Cancel
            </Button>
            <Button type="submit" disabled={update.isPending}>
              {update.isPending ? "Saving…" : "Save changes"}
            </Button>
          </DialogFooter>
        </form>
      </DialogContent>
    </Dialog>
  );
}

export default function ContentLibraryPage() {
  const [search, setSearch] = useState("");
  const [debounced, setDebounced] = useState("");
  const [status, setStatus] = useState<ContentStatusFilter>("all");
  const [sort, setSort] = useState<ContentSort>("newest");
  const [view, setView] = useState<"grid" | "list">("grid");
  const [page, setPage] = useState(1);
  const [editing, setEditing] = useState<ContentItem | null>(null);
  const [deleting, setDeleting] = useState<ContentItem | null>(null);

  // Debounce search → also reset to the first page (in the callback, not a
  // bare effect setState). Status/sort reset the page in their handlers.
  useEffect(() => {
    const t = setTimeout(() => {
      setDebounced(search);
      setPage(1);
    }, 300);
    return () => clearTimeout(t);
  }, [search]);

  const { data, isLoading, isError, isFetching } = useContent({
    search: debounced || undefined,
    status,
    sort,
    page,
  });
  const duplicate = useDuplicateContent();
  const del = useDeletePrompt();

  const items = data?.data ?? [];
  const meta = data?.meta;

  async function onDuplicate(item: ContentItem) {
    try {
      await duplicate.mutateAsync(item.id);
      toast.success("Duplicated as a new draft.");
    } catch (err) {
      toast.error(apiErrorMessage(err, "Couldn't duplicate."));
    }
  }

  async function onConfirmDelete() {
    if (!deleting) return;
    try {
      await del.mutateAsync(deleting.id);
      toast.success("Content deleted.");
      setDeleting(null);
    } catch (err) {
      toast.error(apiErrorMessage(err, "Couldn't delete."));
    }
  }

  return (
    <div className="mx-auto max-w-5xl">
      <div className="mb-6 flex items-center justify-between">
        <div>
          <h1 className="text-xl font-semibold tracking-tight">Content Library</h1>
          <p className="text-sm text-muted-foreground">
            Everything you&apos;ve created — search, filter, and manage it.
          </p>
        </div>
        <Button asChild className="gap-2">
          <Link href="/studio">
            <Sparkles className="size-4" /> New
          </Link>
        </Button>
      </div>

      {/* Toolbar */}
      <div className="mb-4 flex flex-col gap-3">
        <div className="flex flex-wrap items-center gap-2">
          <div className="relative min-w-48 flex-1">
            <Search className="pointer-events-none absolute top-1/2 left-2.5 size-4 -translate-y-1/2 text-muted-foreground" />
            <Input
              value={search}
              onChange={(e) => setSearch(e.target.value)}
              placeholder="Search content…"
              className="pl-8"
            />
          </div>
          <Select
            value={sort}
            onValueChange={(v) => {
              setSort(v as ContentSort);
              setPage(1);
            }}
          >
            <SelectTrigger className="w-36">
              <SelectValue />
            </SelectTrigger>
            <SelectContent>
              <SelectItem value="newest">Newest</SelectItem>
              <SelectItem value="oldest">Oldest</SelectItem>
            </SelectContent>
          </Select>
          <div className="flex overflow-hidden rounded-lg border border-border">
            <button
              type="button"
              aria-label="Grid view"
              onClick={() => setView("grid")}
              className={`flex size-8 items-center justify-center ${view === "grid" ? "bg-secondary text-foreground" : "text-muted-foreground"}`}
            >
              <LayoutGrid className="size-4" />
            </button>
            <button
              type="button"
              aria-label="List view"
              onClick={() => setView("list")}
              className={`flex size-8 items-center justify-center ${view === "list" ? "bg-secondary text-foreground" : "text-muted-foreground"}`}
            >
              <List className="size-4" />
            </button>
          </div>
        </div>
        <div className="flex flex-wrap gap-2">
          {STATUS_FILTERS.map((f) => (
            <Button
              key={f.value}
              variant={status === f.value ? "default" : "outline"}
              size="sm"
              onClick={() => {
                setStatus(f.value);
                setPage(1);
              }}
            >
              {f.label}
            </Button>
          ))}
        </div>
      </div>

      {/* Results */}
      {isLoading ? (
        <div className={view === "grid" ? "grid gap-4 sm:grid-cols-2" : "space-y-3"}>
          {Array.from({ length: 4 }).map((_, i) => (
            <Skeleton key={i} className="h-32 w-full rounded-xl" />
          ))}
        </div>
      ) : isError ? (
        <Card className="p-8 text-center text-sm text-muted-foreground">
          Couldn&apos;t load your content. Please refresh.
        </Card>
      ) : items.length === 0 ? (
        <Card className="flex flex-col items-center gap-4 p-12 text-center">
          <span className="flex size-12 items-center justify-center rounded-full bg-accent-soft text-primary">
            <Library className="size-6" />
          </span>
          <div className="space-y-1">
            <p className="font-medium">
              {debounced || status !== "all" ? "No matching content" : "No content yet"}
            </p>
            <p className="text-sm text-muted-foreground">
              {debounced || status !== "all"
                ? "Try a different search or filter."
                : "Generate your first piece in the AI Studio."}
            </p>
          </div>
          {!debounced && status === "all" && (
            <Button asChild className="gap-2">
              <Link href="/studio">
                <Sparkles className="size-4" /> Open AI Studio
              </Link>
            </Button>
          )}
        </Card>
      ) : (
        <div
          className={`${isFetching ? "opacity-70 transition-opacity" : ""} ${view === "grid" ? "grid gap-4 sm:grid-cols-2" : "space-y-3"}`}
        >
          {items.map((item) => (
            <Card key={item.id} className="gap-3 p-4">
              <div className="flex items-start justify-between gap-2">
                <Link href={`/content/${item.id}`} className="min-w-0 flex-1">
                  <p className="truncate font-medium hover:text-primary">
                    {item.title || "Untitled"}
                  </p>
                </Link>
                <div className="flex shrink-0 items-center gap-1.5">
                  <StatusBadge status={item.content_status} />
                  <DropdownMenu>
                    <DropdownMenuTrigger asChild>
                      <Button variant="ghost" size="icon-sm" aria-label="Actions">
                        <MoreVertical className="size-4" />
                      </Button>
                    </DropdownMenuTrigger>
                    <DropdownMenuContent align="end">
                      <DropdownMenuItem asChild>
                        <Link href={`/content/${item.id}`}>
                          <Eye className="size-4" /> View
                        </Link>
                      </DropdownMenuItem>
                      <DropdownMenuItem onClick={() => setEditing(item)}>
                        <Pencil className="size-4" /> Edit
                      </DropdownMenuItem>
                      <DropdownMenuItem onClick={() => onDuplicate(item)}>
                        <Copy className="size-4" /> Duplicate
                      </DropdownMenuItem>
                      <DropdownMenuSeparator />
                      <DropdownMenuItem asChild>
                        <Link href="/publish">
                          <Send className="size-4" /> Publish
                        </Link>
                      </DropdownMenuItem>
                      <DropdownMenuItem asChild>
                        <Link href="/schedule">
                          <CalendarClock className="size-4" /> Schedule
                        </Link>
                      </DropdownMenuItem>
                      <DropdownMenuSeparator />
                      <DropdownMenuItem
                        variant="destructive"
                        onClick={() => setDeleting(item)}
                      >
                        <Trash2 className="size-4" /> Delete
                      </DropdownMenuItem>
                    </DropdownMenuContent>
                  </DropdownMenu>
                </div>
              </div>
              <Link href={`/content/${item.id}`}>
                <p className="line-clamp-2 text-sm text-muted-foreground">
                  {item.content}
                </p>
              </Link>
              <p className="text-xs text-muted-foreground">
                {formatDate(item.created_at)}
              </p>
            </Card>
          ))}
        </div>
      )}

      {/* Pagination */}
      {meta && meta.last_page > 1 && (
        <div className="mt-6 flex items-center justify-center gap-3">
          <Button
            variant="outline"
            size="sm"
            disabled={page <= 1}
            onClick={() => setPage((p) => Math.max(1, p - 1))}
          >
            Previous
          </Button>
          <span className="text-sm text-muted-foreground">
            Page {meta.current_page} of {meta.last_page}
          </span>
          <Button
            variant="outline"
            size="sm"
            disabled={page >= meta.last_page}
            onClick={() => setPage((p) => p + 1)}
          >
            Next
          </Button>
        </div>
      )}

      <EditDialog item={editing} onOpenChange={(o) => !o && setEditing(null)} />

      <Dialog open={deleting !== null} onOpenChange={(o) => !o && setDeleting(null)}>
        <DialogContent>
          <DialogHeader>
            <DialogTitle>Delete content</DialogTitle>
            <DialogDescription>
              This permanently deletes “{deleting?.title || "Untitled"}”. This can&apos;t be undone.
            </DialogDescription>
          </DialogHeader>
          <DialogFooter>
            <Button variant="outline" onClick={() => setDeleting(null)}>
              Cancel
            </Button>
            <Button variant="destructive" onClick={onConfirmDelete} disabled={del.isPending}>
              {del.isPending ? "Deleting…" : "Delete"}
            </Button>
          </DialogFooter>
        </DialogContent>
      </Dialog>
    </div>
  );
}
