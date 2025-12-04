"use client";

import { useState, useEffect } from "react";
import { Button } from "@/components/ui/button";
import {
  Dialog,
  DialogContent,
  DialogHeader,
  DialogTitle,
  DialogFooter,
  DialogDescription,
} from "@/components/ui/dialog";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { Loader2, Plus, X } from "lucide-react";
import { toast } from "sonner";
import { PanelRecord } from "@/types/panel";

interface PanelFormProps {
  open: boolean;
  onOpenChange: (open: boolean) => void;
  initialData?: PanelRecord | null;
  onSuccess: () => void;
}

type PanelMeta = {
  _id: string;
  provider_key?: string;
  name: string;
  api_url: string;
  api_key?: string;
  settings?: PanelRecord["settings"];
};

type ManualBouquet = {
  id: string;
  name: string;
};

export function PanelForm({ open, onOpenChange, initialData, onSuccess }: PanelFormProps) {
  const [loading, setLoading] = useState(false);
  const [fetching, setFetching] = useState(false);
  const [panelMeta, setPanelMeta] = useState<PanelMeta | null>(null);
  const [apiKey, setApiKey] = useState("");
  const [manualBouquets, setManualBouquets] = useState<ManualBouquet[]>([]);

  const normalizeManualBouquets = (source?: PanelRecord["settings"]) => {
    if (!source?.manual_bouquets || !Array.isArray(source.manual_bouquets)) {
      setManualBouquets([]);
      return;
    }
    setManualBouquets(
      source.manual_bouquets.map((entry) => ({
        id: entry?.id?.toString() || "",
        name: entry?.name?.toString() || "",
      })),
    );
  };

  useEffect(() => {
    if (!open || !initialData?._id) return;
    let isMounted = true;

    const loadPanel = async () => {
      try {
        setFetching(true);
        const res = await fetch(`/api/panels/${initialData._id}`, {
          credentials: "include",
        });
        const data = await res.json();
        if (!res.ok) {
          throw new Error(data.error || "Unable to load provider");
        }
        if (isMounted) {
          setPanelMeta({
            _id: data.panel._id,
            provider_key: data.panel.provider_key,
            name: data.panel.name,
            api_url: data.panel.api_url,
            api_key: data.panel.api_key,
            settings: data.panel.settings,
          });
          setApiKey(data.panel.api_key || "");
          normalizeManualBouquets(data.panel.settings);
        }
      } catch (error) {
        console.error("[PanelForm] load error:", error);
        toast.error(error instanceof Error ? error.message : "Failed to load provider");
        if (isMounted && initialData) {
          setPanelMeta({
            _id: initialData._id,
            provider_key: initialData.provider_key,
            name: initialData.name,
            api_url: initialData.api_url,
            settings: initialData.settings,
          });
          setApiKey("");
          normalizeManualBouquets(initialData.settings);
        }
      } finally {
        if (isMounted) setFetching(false);
      }
    };

    loadPanel();
    return () => {
      isMounted = false;
    };
  }, [open, initialData]);

  if (!initialData) return null;

  const addManualBouquet = () => {
    setManualBouquets((prev) => [...prev, { id: "", name: "" }]);
  };

  const updateManualBouquet = (index: number, field: keyof ManualBouquet, value: string) => {
    setManualBouquets((prev) =>
      prev.map((entry, idx) => (idx === index ? { ...entry, [field]: value } : entry)),
    );
  };

  const removeManualBouquet = (index: number) => {
    setManualBouquets((prev) => prev.filter((_, idx) => idx !== index));
  };

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault();
    setLoading(true);

    try {
      const trimmedBouquets = manualBouquets
        .map((entry) => ({
          id: entry.id.trim(),
          name: entry.name.trim(),
        }))
        .filter((entry) => entry.id && entry.name);

      const payload: Record<string, unknown> = {
        api_key: apiKey,
      };
      const providerKey = panelMeta?.provider_key || initialData.provider_key;
      if (providerKey) {
        payload.provider_key = providerKey;
      }
      const hadManualBouquets = Boolean(panelMeta?.settings?.manual_bouquets?.length);
      if (trimmedBouquets.length > 0 || hadManualBouquets) {
        const nextSettings = panelMeta?.settings ? { ...panelMeta.settings } : {};
        nextSettings.manual_bouquets = trimmedBouquets;
        payload.settings = nextSettings;
      }

      const url = `/api/panels/${initialData._id}`;
      const res = await fetch(url, {
        method: "PUT",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify(payload),
        credentials: "include",
      });

      const responseData = await res.json();
      if (!res.ok) {
        throw new Error(responseData.error || "Failed to save panel");
      }

      toast.success("Provider updated successfully");
      onSuccess();
    } catch (error) {
      console.error("[PanelForm] Error:", error);
      toast.error(error instanceof Error ? error.message : "Failed to save panel");
    } finally {
      setLoading(false);
    }
  };

  return (
    <Dialog open={open} onOpenChange={onOpenChange}>
      <DialogContent className="sm:max-w-[500px]" style={{ backgroundColor: "hsl(var(--background))" }}>
        <DialogHeader>
          <DialogTitle>Edit Strong 8K Provider</DialogTitle>
          <DialogDescription>
            Add or update your reseller API key. The name and API endpoint are managed automatically.
          </DialogDescription>
        </DialogHeader>
        {fetching || !panelMeta ? (
          <div className="flex min-h-[200px] items-center justify-center">
            <Loader2 className="h-6 w-6 animate-spin text-muted-foreground" />
          </div>
        ) : (
          <form onSubmit={handleSubmit} className="space-y-4">
            <div className="grid gap-2">
              <Label htmlFor="name">Provider</Label>
              <Input id="name" value={panelMeta.name} readOnly />
            </div>

            <div className="grid gap-2">
              <Label htmlFor="api_url">API URL</Label>
              <Input id="api_url" value={panelMeta.api_url} readOnly />
            </div>

            <div className="grid gap-2">
              <Label htmlFor="api_key">API Key (Reseller)</Label>
              <Input
                id="api_key"
                type="password"
                value={apiKey}
                onChange={(e) => setApiKey(e.target.value)}
                placeholder="Enter your reseller API key"
                required
              />
              <p className="text-xs text-muted-foreground">
                Find this in your Strong 8K reseller dashboard under API settings.
              </p>
            </div>

            <div className="grid gap-2">
              <Label>Manual Bouquets (optional)</Label>
              <p className="text-xs text-muted-foreground">
                Add fallback package names and IDs. We will serve these instantly to the WordPress checkout if the
                Strong 8K bouquet API is slow.
              </p>

              {manualBouquets.length === 0 && (
                <div className="rounded-md border border-dashed border-border/60 px-3 py-2 text-xs text-muted-foreground">
                  No manual bouquets configured. The system will continue to fetch live packages from the panel.
                </div>
              )}

              <div className="space-y-2">
                {manualBouquets.map((bouquet, index) => (
                  <div
                    key={`manual-bouquet-${index}`}
                    className="grid gap-2 sm:grid-cols-[1fr_0.6fr_auto]"
                  >
                    <Input
                      placeholder="Package name (e.g. Premium Sports)"
                      value={bouquet.name}
                      onChange={(event) => updateManualBouquet(index, "name", event.target.value)}
                    />
                    <Input
                      placeholder="Panel ID (e.g. 12345)"
                      value={bouquet.id}
                      onChange={(event) => updateManualBouquet(index, "id", event.target.value)}
                    />
                    <Button
                      type="button"
                      variant="ghost"
                      size="icon"
                      onClick={() => removeManualBouquet(index)}
                      aria-label="Remove bouquet"
                    >
                      <X className="h-4 w-4" />
                    </Button>
                  </div>
                ))}
              </div>

              <Button
                type="button"
                variant="outline"
                size="sm"
                className="w-fit"
                onClick={addManualBouquet}
              >
                <Plus className="mr-2 h-4 w-4" />
                Add bouquet
              </Button>
            </div>

            <DialogFooter className="mt-6">
              <Button type="button" variant="outline" onClick={() => onOpenChange(false)}>
                Cancel
              </Button>
              <Button type="submit" disabled={loading}>
                {loading && <Loader2 className="mr-2 h-4 w-4 animate-spin" />}
                Save Provider
              </Button>
            </DialogFooter>
          </form>
        )}
      </DialogContent>
    </Dialog>
  );
}


