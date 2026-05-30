"use client";

import { useState } from "react";
import { Plus, Share2, Pencil, Trash2, CheckCircle2 } from "lucide-react";
import { toast } from "sonner";
import { Button } from "@/components/ui/button";
import { Badge } from "@/components/ui/badge";
import { Card } from "@/components/ui/card";
import { Skeleton } from "@/components/ui/skeleton";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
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
import { apiErrorMessage } from "@/lib/api";
import { PLATFORMS, platformMeta, type Platform } from "@/lib/platforms";
import {
  useAccounts,
  useCreateAccount,
  useUpdateAccount,
  useDeleteAccount,
  type SocialAccount,
} from "@/lib/accounts";

function formatDate(iso: string | null): string {
  if (!iso) return "—";
  return new Date(iso).toLocaleString(undefined, {
    month: "short",
    day: "numeric",
    year: "numeric",
    hour: "2-digit",
    minute: "2-digit",
  });
}

function PlatformIcon({ platform }: { platform: Platform }) {
  const meta = platformMeta(platform);
  if (!meta) return null;
  const Icon = meta.icon;
  return (
    <span
      className={`flex size-10 shrink-0 items-center justify-center rounded-lg ${meta.chipClass}`}
    >
      <Icon className="size-5" />
    </span>
  );
}

function AccountCard({
  account,
  onEdit,
  onDelete,
}: {
  account: SocialAccount;
  onEdit: () => void;
  onDelete: () => void;
}) {
  const meta = platformMeta(account.platform);
  return (
    <Card className="gap-3 p-4">
      <div className="flex items-start gap-3">
        <PlatformIcon platform={account.platform} />
        <div className="min-w-0 flex-1">
          <div className="flex items-center gap-2">
            <p className="font-medium">{meta?.label ?? account.platform}</p>
            {account.has_token ? (
              <Badge
                variant="secondary"
                className="bg-success/10 text-success"
              >
                <CheckCircle2 className="size-3" /> Connected
              </Badge>
            ) : (
              <Badge variant="secondary" className="bg-warning/10 text-warning">
                Incomplete
              </Badge>
            )}
          </div>
          <div className="mt-1 space-y-0.5 text-xs text-muted-foreground">
            {account.platform === "linkedin" ? (
              <p className="truncate">
                Author URN: {account.author_urn || "—"}
              </p>
            ) : (
              <p className="truncate">Page ID: {account.page_id || "—"}</p>
            )}
            <p>Last updated {formatDate(account.updated_at)}</p>
          </div>
        </div>
      </div>
      <div className="flex justify-end gap-2">
        <Button variant="outline" size="sm" onClick={onEdit} className="gap-1.5">
          <Pencil className="size-3.5" /> Edit
        </Button>
        <Button
          variant="destructive"
          size="sm"
          onClick={onDelete}
          className="gap-1.5"
        >
          <Trash2 className="size-3.5" /> Delete
        </Button>
      </div>
    </Card>
  );
}

type FormState = {
  platform: Platform;
  access_token: string;
  page_id: string;
  author_urn: string;
};

function emptyForm(): FormState {
  return { platform: "linkedin", access_token: "", page_id: "", author_urn: "" };
}

function AccountFormDialog({
  open,
  onOpenChange,
  account,
}: {
  open: boolean;
  onOpenChange: (open: boolean) => void;
  account: SocialAccount | null;
}) {
  const isEdit = account !== null;
  const create = useCreateAccount();
  const update = useUpdateAccount();
  const [form, setForm] = useState<FormState>(emptyForm);

  // Seed the form whenever the dialog opens for a given account.
  const [seededFor, setSeededFor] = useState<number | "new" | null>(null);
  const key = account ? account.id : "new";
  if (open && seededFor !== key) {
    setSeededFor(key);
    setForm(
      account
        ? {
            platform: account.platform,
            access_token: "",
            page_id: account.page_id ?? "",
            author_urn: account.author_urn ?? "",
          }
        : emptyForm()
    );
  }
  if (!open && seededFor !== null) {
    setSeededFor(null);
  }

  const pending = create.isPending || update.isPending;
  const needsAuthorUrn = form.platform === "linkedin";

  async function handleSubmit(e: React.FormEvent) {
    e.preventDefault();

    if (!isEdit && form.access_token.trim().length < 10) {
      toast.error("Access token must be at least 10 characters.");
      return;
    }
    if (needsAuthorUrn && form.author_urn.trim() === "") {
      toast.error("LinkedIn accounts require an author URN.");
      return;
    }

    try {
      if (isEdit && account) {
        await update.mutateAsync({
          id: account.id,
          ...(form.access_token.trim() !== ""
            ? { access_token: form.access_token.trim() }
            : {}),
          page_id: needsAuthorUrn ? null : form.page_id.trim() || null,
          author_urn: needsAuthorUrn ? form.author_urn.trim() : null,
        });
        toast.success("Account updated.");
      } else {
        await create.mutateAsync({
          platform: form.platform,
          access_token: form.access_token.trim(),
          page_id: needsAuthorUrn ? null : form.page_id.trim() || null,
          author_urn: needsAuthorUrn ? form.author_urn.trim() : null,
        });
        toast.success("Account connected.");
      }
      onOpenChange(false);
    } catch (err) {
      toast.error(apiErrorMessage(err, "Couldn't save the account."));
    }
  }

  return (
    <Dialog open={open} onOpenChange={onOpenChange}>
      <DialogContent>
        <DialogHeader>
          <DialogTitle>
            {isEdit ? "Edit account" : "Connect an account"}
          </DialogTitle>
          <DialogDescription>
            {isEdit
              ? "Update the credentials for this connected account."
              : "Add a social account to publish your generated content to."}
          </DialogDescription>
        </DialogHeader>

        <form onSubmit={handleSubmit} className="space-y-4">
          <div className="space-y-1.5">
            <Label htmlFor="platform">Platform</Label>
            <Select
              value={form.platform}
              onValueChange={(v) =>
                setForm((f) => ({ ...f, platform: v as Platform }))
              }
              disabled={isEdit}
            >
              <SelectTrigger id="platform">
                <SelectValue placeholder="Select a platform" />
              </SelectTrigger>
              <SelectContent>
                {PLATFORMS.map((p) => (
                  <SelectItem key={p.value} value={p.value}>
                    {p.label}
                  </SelectItem>
                ))}
              </SelectContent>
            </Select>
            {isEdit && (
              <p className="text-xs text-muted-foreground">
                Platform can&apos;t be changed after connecting.
              </p>
            )}
          </div>

          <div className="space-y-1.5">
            <Label htmlFor="access_token">Access token</Label>
            <Input
              id="access_token"
              type="password"
              autoComplete="off"
              value={form.access_token}
              onChange={(e) =>
                setForm((f) => ({ ...f, access_token: e.target.value }))
              }
              placeholder={
                isEdit ? "Leave blank to keep current token" : "Paste token"
              }
            />
          </div>

          {needsAuthorUrn ? (
            <div className="space-y-1.5">
              <Label htmlFor="author_urn">Author URN</Label>
              <Input
                id="author_urn"
                value={form.author_urn}
                onChange={(e) =>
                  setForm((f) => ({ ...f, author_urn: e.target.value }))
                }
                placeholder="urn:li:person:abc123"
              />
            </div>
          ) : (
            <div className="space-y-1.5">
              <Label htmlFor="page_id">Page ID</Label>
              <Input
                id="page_id"
                value={form.page_id}
                onChange={(e) =>
                  setForm((f) => ({ ...f, page_id: e.target.value }))
                }
                placeholder="Optional"
              />
            </div>
          )}

          <DialogFooter>
            <Button
              type="button"
              variant="outline"
              onClick={() => onOpenChange(false)}
            >
              Cancel
            </Button>
            <Button type="submit" disabled={pending}>
              {pending
                ? "Saving…"
                : isEdit
                  ? "Save changes"
                  : "Connect account"}
            </Button>
          </DialogFooter>
        </form>
      </DialogContent>
    </Dialog>
  );
}

function DeleteAccountDialog({
  account,
  onOpenChange,
}: {
  account: SocialAccount | null;
  onOpenChange: (open: boolean) => void;
}) {
  const del = useDeleteAccount();
  const meta = account ? platformMeta(account.platform) : undefined;

  async function handleDelete() {
    if (!account) return;
    try {
      await del.mutateAsync(account.id);
      toast.success("Account disconnected.");
      onOpenChange(false);
    } catch (err) {
      toast.error(apiErrorMessage(err, "Couldn't disconnect the account."));
    }
  }

  return (
    <Dialog open={account !== null} onOpenChange={onOpenChange}>
      <DialogContent>
        <DialogHeader>
          <DialogTitle>Disconnect account</DialogTitle>
          <DialogDescription>
            Are you sure you want to disconnect your {meta?.label ?? ""} account?
            Scheduled and future posts to it will stop. This can&apos;t be
            undone.
          </DialogDescription>
        </DialogHeader>
        <DialogFooter>
          <Button
            type="button"
            variant="outline"
            onClick={() => onOpenChange(false)}
          >
            Cancel
          </Button>
          <Button
            type="button"
            variant="destructive"
            onClick={handleDelete}
            disabled={del.isPending}
          >
            {del.isPending ? "Disconnecting…" : "Disconnect"}
          </Button>
        </DialogFooter>
      </DialogContent>
    </Dialog>
  );
}

export default function AccountsPage() {
  const { data: accounts, isLoading, isError } = useAccounts();
  const [formOpen, setFormOpen] = useState(false);
  const [editing, setEditing] = useState<SocialAccount | null>(null);
  const [deleting, setDeleting] = useState<SocialAccount | null>(null);

  function openAdd() {
    setEditing(null);
    setFormOpen(true);
  }

  function openEdit(account: SocialAccount) {
    setEditing(account);
    setFormOpen(true);
  }

  return (
    <div className="mx-auto max-w-4xl">
      <div className="mb-6 flex items-center justify-between">
        <div>
          <h1 className="text-xl font-semibold tracking-tight">Accounts</h1>
          <p className="text-sm text-muted-foreground">
            Connect the social platforms you want to publish to.
          </p>
        </div>
        <Button className="gap-2" onClick={openAdd}>
          <Plus className="size-4" /> Connect account
        </Button>
      </div>

      {isLoading ? (
        <div className="grid gap-4 sm:grid-cols-2">
          {Array.from({ length: 4 }).map((_, i) => (
            <Skeleton key={i} className="h-40 w-full rounded-xl" />
          ))}
        </div>
      ) : isError ? (
        <Card className="p-8 text-center text-sm text-muted-foreground">
          Couldn&apos;t load your accounts. Please refresh.
        </Card>
      ) : (accounts?.length ?? 0) === 0 ? (
        <Card className="flex flex-col items-center gap-4 p-12 text-center">
          <span className="flex size-12 items-center justify-center rounded-full bg-accent-soft text-primary">
            <Share2 className="size-6" />
          </span>
          <div className="space-y-1">
            <p className="font-medium">No accounts connected</p>
            <p className="text-sm text-muted-foreground">
              Connect LinkedIn, Facebook, or Instagram to start publishing.
            </p>
          </div>
          <Button className="gap-2" onClick={openAdd}>
            <Plus className="size-4" /> Connect account
          </Button>
        </Card>
      ) : (
        <div className="grid gap-4 sm:grid-cols-2">
          {accounts!.map((account) => (
            <AccountCard
              key={account.id}
              account={account}
              onEdit={() => openEdit(account)}
              onDelete={() => setDeleting(account)}
            />
          ))}
        </div>
      )}

      <AccountFormDialog
        open={formOpen}
        onOpenChange={setFormOpen}
        account={editing}
      />
      <DeleteAccountDialog
        account={deleting}
        onOpenChange={(open) => {
          if (!open) setDeleting(null);
        }}
      />
    </div>
  );
}
