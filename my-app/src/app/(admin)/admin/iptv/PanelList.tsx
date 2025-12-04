"use client";

import { useState, useEffect } from "react";
import { Button } from "@/components/ui/button";
import {
  Table,
  TableBody,
  TableCell,
  TableHead,
  TableHeader,
  TableRow,
} from "@/components/ui/table";
import { Badge } from "@/components/ui/badge";
import {
  Loader2,
  Edit,
  Star,
  RefreshCcw,
  AlertTriangle,
} from "lucide-react";
import { toast } from "sonner";
import { PanelRecord } from "@/types/panel";
import { PanelForm } from "./PanelForm";

export function PanelList() {
  const [panels, setPanels] = useState<PanelRecord[]>([]);
  const [loading, setLoading] = useState(true);
  const [isFormOpen, setIsFormOpen] = useState(false);
  const [editingPanel, setEditingPanel] = useState<PanelRecord | null>(null);
  const [error, setError] = useState<string>("");

  const fetchPanels = async () => {
    try {
      setError("");
      const res = await fetch("/api/panels", {
        credentials: "include",
      });
      if (!res.ok) {
        const data = await res.json().catch(() => ({}));
        throw new Error(data.error || "Failed to fetch panels");
      }
      const data = await res.json();
      setPanels(data);
    } catch (error: unknown) {
      console.error(error);
      setPanels([]);
      toast.error("Failed to load panels");
      setError(error instanceof Error ? error.message : "Unable to load providers");
    } finally {
      setLoading(false);
    }
  };

  useEffect(() => {
    fetchPanels();
  }, []);

  const handleMakeDefault = async (id: string) => {
    try {
      console.log('[PanelList] Making panel default:', id);
      const res = await fetch(`/api/panels/${id}`, {
        method: "PUT",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({ is_default: true }),
        credentials: "include",
      });
      
      const data = await res.json();
      console.log('[PanelList] Response:', { status: res.status, data });
      
      if (!res.ok) {
        throw new Error(data.error || "Failed to set default panel");
      }
      
      toast.success("Default panel updated");
      fetchPanels();
    } catch (error: unknown) {
      console.error('[PanelList] Error:', error);
      toast.error(error instanceof Error ? error.message : "Failed to set default panel");
    }
  };

  const handleEdit = (panel: PanelRecord) => {
    setEditingPanel(panel);
    setIsFormOpen(true);
  };

  const handleFormSuccess = () => {
    setIsFormOpen(false);
    fetchPanels();
  };

  if (loading) {
    return (
      <div className="flex justify-center p-8">
        <Loader2 className="h-8 w-8 animate-spin text-muted-foreground" />
      </div>
    );
  }

  return (
    <div className="space-y-5">
      <div className="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-border/50 bg-[radial-gradient(circle_at_top,_rgba(14,116,144,0.25),_transparent_55%),_rgba(6,11,25,0.85)] p-5">
        <div className="space-y-2">
          <p className="text-xs uppercase tracking-[0.45em] text-muted-foreground">
            Strong 8K Provider
          </p>
          <h2 className="text-2xl font-semibold text-foreground">
            IPTV Provisioning Bridge
          </h2>
          <p className="text-sm text-muted-foreground max-w-2xl">
            Drop in your reseller API key to sync bouquets and let SaaS auto-create M3U credentials immediately after Stripe payments clear.
          </p>
        </div>
        <div className="flex gap-2">
          <Button
            variant="default"
            size="sm"
            onClick={() => {
              if (panels[0]) {
                handleEdit(panels[0]);
              }
            }}
            disabled={!panels.length}
          >
            <Edit className="mr-2 h-4 w-4" />
            Manage Provider
          </Button>
          <Button variant="outline" size="sm" onClick={fetchPanels} disabled={loading}>
            <RefreshCcw className="mr-2 h-4 w-4" />
            Refresh
          </Button>
        </div>
      </div>

      {error && (
        <div className="flex items-center gap-3 rounded-xl border border-red-500/30 bg-red-500/5 p-4 text-sm text-red-200">
          <AlertTriangle className="h-4 w-4" />
          <span>{error}</span>
        </div>
      )}

      <div className="rounded-md border border-border/60 bg-card/95">
        <Table>
          <TableHeader>
            <TableRow>
              <TableHead>Name</TableHead>
              <TableHead>API URL</TableHead>
              <TableHead>Status</TableHead>
              <TableHead className="text-right">Actions</TableHead>
            </TableRow>
          </TableHeader>
          <TableBody>
            {panels.length === 0 ? (
              <TableRow>
                <TableCell colSpan={4} className="text-center h-24 text-muted-foreground">
                  {error || "Preparing Strong 8K provider..."}
                </TableCell>
              </TableRow>
            ) : (
              panels.map((panel) => (
                <TableRow key={panel._id}>
                  <TableCell className="font-medium">
                    <div className="flex items-center gap-2">
                      {panel.name}
                      {panel.is_default && (
                        <Badge variant="default" className="bg-yellow-500">
                          <Star className="h-3 w-3 mr-1" />
                          Default
                        </Badge>
                      )}
                    </div>
                  </TableCell>
                  <TableCell className="font-mono text-xs">{panel.api_url}</TableCell>
                  <TableCell>
                    {panel.has_api_key ? (
                      <Badge variant="default" className="bg-green-600">API Connected</Badge>
                    ) : (
                      <Badge variant="outline" className="text-amber-600 border-amber-200 bg-amber-50">
                        Missing API Key
                      </Badge>
                    )}
                  </TableCell>
                  <TableCell className="text-right">
                    <div className="flex justify-end gap-2">
                      {!panel.is_default && (
                        <Button 
                          variant="ghost" 
                          size="sm"
                          onClick={() => handleMakeDefault(panel._id)}
                        >
                          <Star className="h-4 w-4 mr-1" />
                          Make Default
                        </Button>
                      )}
                      <Button variant="ghost" size="icon" onClick={() => handleEdit(panel)}>
                        <Edit className="h-4 w-4" />
                      </Button>
                    </div>
                  </TableCell>
                </TableRow>
              ))
            )}
          </TableBody>
        </Table>
      </div>

      {isFormOpen && editingPanel && (
        <PanelForm
          open={isFormOpen}
          onOpenChange={setIsFormOpen}
          initialData={editingPanel}
          onSuccess={handleFormSuccess}
        />
      )}
    </div>
  );
}

