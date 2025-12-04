"use client";

import { useEffect, useMemo, useState } from "react";
import useSWR from "swr";
import { ChevronDown, RotateCw } from "lucide-react";
import { toast } from "sonner";

import { Badge } from "@/components/ui/badge";
import { Button } from "@/components/ui/button";
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card";
import {
  Table,
  TableBody,
  TableCell,
  TableHead,
  TableHeader,
  TableRow,
} from "@/components/ui/table";
import { Skeleton } from "@/components/ui/skeleton";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { cn } from "@/lib/utils";

type Store = {
  _id?: string;
  store_id?: string;
  store_name?: string;
  domain: string;
  api_key?: string;
  language?: string;
  createdAt?: string;
  created_at?: string;
  active?: boolean;
};

type StoreSettings = {
  store_id: string;
  storeName: string;
  smtpHost: string;
  smtpPort: number;
  smtpSecure: boolean;
  smtpUsername: string;
  smtpPassword: string;
  adminEmail: string;
  whatsappSupport: string;
  setupGuideSlug: string;
  telegramEnabled: boolean;
  telegramBotToken: string;
  telegramChatIds: string;
};

const fetcher = (url: string) =>
  fetch(url, { cache: "no-store" }).then((res) => {
    if (!res.ok) throw new Error("Failed to fetch stores");
    return res.json();
  });

export default function StoresPage() {
  const { data, isLoading, mutate, error } = useSWR<Store[]>("/api/stores", fetcher);
  const stores = data ?? [];

  const renderSkeleton = () => (
    <>
      {Array.from({ length: 2 }).map((_, index) => (
        <TableRow key={`store-skeleton-${index}`}>
          {Array.from({ length: 5 }).map((__, cell) => (
            <TableCell key={`store-skeleton-${index}-${cell}`}>
              <Skeleton className="h-4 w-full" />
            </TableCell>
          ))}
        </TableRow>
      ))}
    </>
  );

  return (
    <div className="space-y-6">
      <div className="flex flex-wrap items-center justify-between gap-3">
        <div>
          <h1 className="text-3xl font-manrope font-bold text-foreground">Stores</h1>
          <p className="text-muted-foreground">
            Manage your connected IPTV stores registered via the WordPress plugin.
          </p>
        </div>
        <Button
          variant="secondary"
          onClick={() => mutate()}
          className="gap-2 bg-muted text-foreground hover:bg-muted/80"
        >
          <RotateCw className="h-4 w-4" />
          Refresh
        </Button>
      </div>

      <Card className="bg-card shadow-lg ring-1 ring-border">
        <CardHeader>
          <CardTitle className="text-sm font-semibold text-foreground">Active Stores</CardTitle>
        </CardHeader>
        <CardContent className="p-0">
          <Table>
            <TableHeader>
              <TableRow>
                <TableHead>Domain</TableHead>
                <TableHead>Store ID</TableHead>
                  <TableHead>Status</TableHead>
                  <TableHead>Language</TableHead>
                  <TableHead>Created</TableHead>
                </TableRow>
              </TableHeader>
              <TableBody>
              {isLoading
                ? renderSkeleton()
                : error
                ? (
                    <TableRow>
                      <TableCell colSpan={4} className="py-6 text-center text-destructive">
                        Failed to load stores. Retry.
                      </TableCell>
                    </TableRow>
                  )
                : stores.length === 0
                ? (
                    <TableRow>
                      <TableCell colSpan={4} className="py-6 text-center text-muted-foreground">
                        No stores found. Activate the WordPress plugin to sync your first store.
                      </TableCell>
                    </TableRow>
                  )
                : stores.map((store) => (
                    <TableRow key={store._id || store.store_id || store.domain}>
                      <TableCell className="font-medium text-foreground">
                        {store.store_name || store.domain}
                        <p className="text-xs text-muted-foreground">{store.domain}</p>
                      </TableCell>
                      <TableCell className="text-xs text-muted-foreground">
                        {store.store_id || store._id || "n/a"}
                      </TableCell>
                      <TableCell>
                        <Badge variant={store.active === false ? "warning" : "success"}>
                          {store.active === false ? "Inactive" : "Active"}
                        </Badge>
                      </TableCell>
                      <TableCell className="text-sm text-muted-foreground capitalize">
                        {store.language ?? "english"}
                      </TableCell>
                      <TableCell className="text-xs text-muted-foreground">
                        {store.createdAt || store.created_at || "—"}
                      </TableCell>
                    </TableRow>
                  ))}
            </TableBody>
          </Table>
        </CardContent>
      </Card>

      <div className="space-y-4">
        <div>
          <h2 className="text-2xl font-semibold text-foreground">Store notification settings</h2>
          <p className="text-sm text-muted-foreground">
            Configure SMTP and Telegram alerts per store. Each panel saves only that store’s configuration.
          </p>
        </div>
        {stores.length === 0 ? (
          <Card className="bg-card/80 shadow-inner">
            <CardContent className="py-8 text-sm text-muted-foreground">
              Add a store via the WordPress plugin to manage its notifications.
            </CardContent>
          </Card>
        ) : (
          stores.map((store) => (
            <StoreSettingsCard key={store.store_id ?? store._id ?? store.domain} store={store} />
          ))
        )}
      </div>

    </div>
  );
}

type StoreSettingsCardProps = {
  store: Store;
};

const StoreSettingsCard = ({ store }: StoreSettingsCardProps) => {
  const storeId = store.store_id ?? "";
  const [expanded, setExpanded] = useState(false);
  const [saving, setSaving] = useState(false);

  const blankSettings = useMemo(
    () => ({
      storeName: "",
      smtpHost: "",
      smtpPort: "587",
      smtpSecure: "no",
      smtpUsername: "",
      smtpPassword: "",
      adminEmail: "",
      whatsappSupport: "",
      setupGuideSlug: "",
      telegramEnabled: "no",
      telegramBotToken: "",
      telegramChatIds: "",
    }),
    [],
  );

  const [formState, setFormState] = useState(blankSettings);

  const { data, isLoading, mutate } = useSWR<StoreSettings>(
    expanded && storeId ? `/api/stores/settings?store_id=${storeId}` : null,
    fetcher,
  );

  useEffect(() => {
    if (!expanded) return;
    if (data) {
      setFormState({
        storeName: data.storeName ?? "",
        smtpHost: data.smtpHost ?? "",
        smtpPort: String(data.smtpPort ?? 587),
        smtpSecure: data.smtpSecure ? "yes" : "no",
        smtpUsername: data.smtpUsername ?? "",
        smtpPassword: data.smtpPassword ?? "",
        adminEmail: data.adminEmail ?? "",
        whatsappSupport: data.whatsappSupport ?? "",
        setupGuideSlug: data.setupGuideSlug ?? "",
        telegramEnabled: data.telegramEnabled ? "yes" : "no",
        telegramBotToken: data.telegramBotToken ?? "",
        telegramChatIds: data.telegramChatIds ?? "",
      });
    } else if (!isLoading) {
      setFormState(blankSettings);
    }
  }, [data, expanded, isLoading, blankSettings]);

  const handleFieldChange = (field: keyof typeof formState, value: string) => {
    setFormState((prev) => ({ ...prev, [field]: value }));
  };

  const handleSave = async () => {
    if (!storeId) {
      toast.error("Store has no ID yet. Sync WordPress first.");
      return;
    }
    if (!formState.smtpHost || !formState.smtpUsername || !formState.smtpPassword || !formState.adminEmail) {
      toast.error("SMTP host, username, password, and admin email are required.");
      return;
    }
    if (
      formState.telegramEnabled === "yes" &&
      (!formState.telegramBotToken || !formState.telegramChatIds.trim())
    ) {
      toast.error("Provide a Telegram bot token and at least one chat ID or disable Telegram alerts.");
      return;
    }

    setSaving(true);
    try {
      const response = await fetch("/api/stores/settings", {
        method: "PUT",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({
          store_id: storeId,
          storeName: formState.storeName,
          smtpHost: formState.smtpHost,
          smtpPort: Number(formState.smtpPort),
          smtpSecure: formState.smtpSecure === "yes",
          smtpUsername: formState.smtpUsername,
          smtpPassword: formState.smtpPassword,
          adminEmail: formState.adminEmail,
          whatsappSupport: formState.whatsappSupport,
          setupGuideSlug: formState.setupGuideSlug,
          telegramEnabled: formState.telegramEnabled === "yes",
          telegramBotToken: formState.telegramBotToken,
          telegramChatIds: formState.telegramChatIds,
        }),
      });
      if (!response.ok) {
        const payload = await response.json().catch(() => ({}));
        throw new Error(payload.error || "Failed to save settings");
      }
      toast.success("Notification settings updated");
      mutate();
    } catch (error) {
      toast.error(error instanceof Error ? error.message : "Unable to save settings");
    } finally {
      setSaving(false);
    }
  };

  const handleReset = () => {
    if (data) {
      setFormState({
        storeName: data.storeName ?? "",
        smtpHost: data.smtpHost ?? "",
        smtpPort: String(data.smtpPort ?? 587),
        smtpSecure: data.smtpSecure ? "yes" : "no",
        smtpUsername: data.smtpUsername ?? "",
        smtpPassword: data.smtpPassword ?? "",
        adminEmail: data.adminEmail ?? "",
        whatsappSupport: data.whatsappSupport ?? "",
        setupGuideSlug: data.setupGuideSlug ?? "",
        telegramEnabled: data.telegramEnabled ? "yes" : "no",
        telegramBotToken: data.telegramBotToken ?? "",
        telegramChatIds: data.telegramChatIds ?? "",
      });
    } else {
      setFormState(blankSettings);
    }
  };

  return (
    <Card className="bg-card shadow-lg ring-1 ring-border">
      <CardHeader
        className="flex cursor-pointer items-center justify-between gap-4"
        onClick={() => setExpanded((prev) => !prev)}
      >
        <div>
          <CardTitle className="text-lg font-semibold text-foreground">{store.domain}</CardTitle>
          <p className="text-xs text-muted-foreground">Store ID: {store.store_id ?? "pending"}</p>
        </div>
        <ChevronDown
          className={cn(
            "h-5 w-5 text-muted-foreground transition-transform",
            expanded ? "rotate-180" : "",
          )}
        />
      </CardHeader>
      {expanded && (
        <CardContent className="space-y-5">
          {!storeId ? (
            <p className="text-sm text-muted-foreground">
              This store has not finished registration yet. Once the WordPress plugin syncs it, you can configure notifications.
            </p>
          ) : isLoading ? (
            <div className="space-y-3">
              {Array.from({ length: 6 }).map((_, idx) => (
                <Skeleton key={idx} className="h-10 w-full" />
              ))}
            </div>
          ) : (
            <>
              <section className="rounded-2xl border border-border/60 bg-muted/5 p-4 space-y-4">
                <div>
                  <p className="text-sm font-semibold text-foreground">SMTP configuration</p>
                  <p className="text-xs text-muted-foreground">
                    Used for admin and customer emails whenever a trial is assigned.
                  </p>
                </div>
                <div className="grid gap-2">
                  <Label htmlFor={`store-name-${storeId}`}>Store display name</Label>
                  <Input
                    id={`store-name-${storeId}`}
                    value={formState.storeName}
                    onChange={(event) => handleFieldChange("storeName", event.target.value)}
                    placeholder="Ex: NeonIPTV"
                  />
                </div>
                <div className="grid gap-2">
                  <Label htmlFor={`smtp-host-${storeId}`}>SMTP Host</Label>
                  <Input
                    id={`smtp-host-${storeId}`}
                    value={formState.smtpHost}
                    onChange={(event) => handleFieldChange("smtpHost", event.target.value)}
                  />
                </div>
                <div className="grid gap-4 md:grid-cols-2">
                  <div className="grid gap-2">
                    <Label htmlFor={`smtp-port-${storeId}`}>Port</Label>
                    <Input
                      id={`smtp-port-${storeId}`}
                      type="number"
                      value={formState.smtpPort}
                      onChange={(event) => handleFieldChange("smtpPort", event.target.value)}
                    />
                  </div>
                  <div className="grid gap-2">
                    <Label htmlFor={`smtp-secure-${storeId}`}>Secure (TLS)</Label>
                    <select
                      id={`smtp-secure-${storeId}`}
                      className="h-10 rounded-md border border-border bg-background px-3 text-sm text-foreground"
                      value={formState.smtpSecure}
                      onChange={(event) => handleFieldChange("smtpSecure", event.target.value)}
                    >
                      <option value="no">No</option>
                      <option value="yes">Yes</option>
                    </select>
                  </div>
                </div>
                <div className="grid gap-2">
                  <Label htmlFor={`smtp-username-${storeId}`}>SMTP Username</Label>
                  <Input
                    id={`smtp-username-${storeId}`}
                    value={formState.smtpUsername}
                    onChange={(event) => handleFieldChange("smtpUsername", event.target.value)}
                  />
                </div>
                <div className="grid gap-2">
                  <Label htmlFor={`smtp-password-${storeId}`}>SMTP Password</Label>
                  <Input
                    id={`smtp-password-${storeId}`}
                    type="password"
                    value={formState.smtpPassword}
                    onChange={(event) => handleFieldChange("smtpPassword", event.target.value)}
                  />
                </div>
                <div className="grid gap-2">
                  <Label htmlFor={`admin-email-${storeId}`}>Admin notification email</Label>
                  <Input
                    id={`admin-email-${storeId}`}
                    type="email"
                    value={formState.adminEmail}
                    onChange={(event) => handleFieldChange("adminEmail", event.target.value)}
                  />
                </div>
                <div className="grid gap-2">
                  <Label htmlFor={`whatsapp-support-${storeId}`}>WhatsApp support number</Label>
                  <Input
                    id={`whatsapp-support-${storeId}`}
                    value={formState.whatsappSupport}
                    onChange={(event) => handleFieldChange("whatsappSupport", event.target.value)}
                    placeholder="+1 555 555 5555"
                  />
                  <p className="text-xs text-muted-foreground">
                    Displayed in customer emails so they can reach you instantly.
                  </p>
                </div>
                <div className="grid gap-2">
                  <Label htmlFor={`setup-guide-${storeId}`}>Setup guide slug</Label>
                  <Input
                    id={`setup-guide-${storeId}`}
                    value={formState.setupGuideSlug}
                    onChange={(event) => handleFieldChange("setupGuideSlug", event.target.value)}
                    placeholder="/support/setup"
                  />
                  <p className="text-xs text-muted-foreground">
                    Appended to your store domain and linked in onboarding emails.
                  </p>
                </div>
              </section>

              <section className="rounded-2xl border border-border/60 bg-muted/5 p-4 space-y-4">
                <div>
                  <p className="text-sm font-semibold text-foreground">Telegram configuration</p>
                  <p className="text-xs text-muted-foreground">
                    Optional bot notifications sent to your team when trials are assigned.
                  </p>
                </div>
                <div className="grid gap-2">
                  <Label htmlFor={`telegram-enabled-${storeId}`}>Send Telegram alerts</Label>
                  <select
                    id={`telegram-enabled-${storeId}`}
                    className="h-10 rounded-md border border-border bg-background px-3 text-sm text-foreground"
                    value={formState.telegramEnabled}
                    onChange={(event) => handleFieldChange("telegramEnabled", event.target.value)}
                  >
                    <option value="no">Disabled</option>
                    <option value="yes">Enabled</option>
                  </select>
                </div>
                {formState.telegramEnabled === "yes" && (
                  <>
                    <div className="grid gap-2">
                      <Label htmlFor={`telegram-bot-${storeId}`}>Bot token</Label>
                      <Input
                        id={`telegram-bot-${storeId}`}
                        value={formState.telegramBotToken}
                        onChange={(event) => handleFieldChange("telegramBotToken", event.target.value)}
                        placeholder="123456789:ABC-xyz"
                      />
                    </div>
                    <div className="grid gap-2">
                      <Label htmlFor={`telegram-chats-${storeId}`}>Chat ID(s)</Label>
                      <Input
                        id={`telegram-chats-${storeId}`}
                        value={formState.telegramChatIds}
                        onChange={(event) => handleFieldChange("telegramChatIds", event.target.value)}
                        placeholder="123456789, -987654321"
                      />
                      <p className="text-xs text-muted-foreground">
                        Use commas to separate multiple IDs. Include the negative sign for channels.
                      </p>
                    </div>
                  </>
                )}
              </section>

              <div className="flex flex-wrap gap-3">
                <Button onClick={handleSave} disabled={saving}>
                  {saving ? "Saving..." : "Save changes"}
                </Button>
                <Button type="button" variant="outline" onClick={handleReset} disabled={saving}>
                  Reset
                </Button>
              </div>
            </>
          )}
        </CardContent>
      )}
    </Card>
  );
};
