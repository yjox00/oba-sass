"use client";

import useSWR from "swr";
import { useEffect, useMemo, useState } from "react";
import { motion } from "framer-motion";
import { toast } from "sonner";
import {
  CheckCircle2,
  Copy,
  MoreVertical,
  RefreshCw,
  Trash2,
  Play,
  XCircle,
  Loader2,
  Inbox,
} from "lucide-react";

import { Badge } from "@/components/ui/badge";
import { Button } from "@/components/ui/button";
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { Skeleton } from "@/components/ui/skeleton";
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from "@/components/ui/table";
import { Textarea } from "@/components/ui/textarea";
import { cn } from "@/lib/utils";
import {
  DropdownMenu,
  DropdownMenuContent,
  DropdownMenuItem,
  DropdownMenuTrigger,
} from "@/components/ui/dropdown-menu";

type TrialStatus = "available" | "active" | "expired";
type TrialFilter = "all" | TrialStatus;

type ApiTrial = {
  _id: string;
  trial_id: string;
  link: string;
  host: string;
  duration_hours: number;
  status: TrialStatus;
  username: string;
  password: string;
  contact: string;
  whatsapp: string;
  assigned_to?: string;
  expires_at: string | null;
  activated_at?: string | null;
  createdAt: string;
  updatedAt: string;
};

type ApiTrialRequest = {
  _id: string;
  name: string;
  email: string;
  plan_requested: string;
  store_domain: string;
  ip_address?: string;
  whatsapp?: string;
  notes?: string;
  device?: string;
  site_url?: string;
  createdAt: string;
};

type DerivedTrial = ApiTrial & {
  expiresText: string;
  progressValue: number;
  status: TrialStatus;
};

const fetcher = (url: string) =>
  fetch(url).then((res) => {
    if (!res.ok) throw new Error("Failed to load trials");
    return res.json();
  });

const statusStyles: Record<TrialStatus, { label: string; badge: "default" | "secondary" | "destructive" }> = {
  available: { label: "Available", badge: "secondary" },
  active: { label: "Active", badge: "default" },
  expired: { label: "Expired", badge: "destructive" },
};

const UNASSIGNED_CONTACT = "unassigned@sassai.tv";

const summaryConfig = [
  {
    label: "Total",
    key: "total",
    icon: Play,
    chipBg: "bg-slate-900/90",
    gradient: "from-slate-700/90 via-slate-800/90 to-slate-900/80",
  },
  {
    label: "Available",
    key: "available",
    icon: CheckCircle2,
    chipBg: "bg-emerald-600",
    gradient: "from-emerald-500/90 via-emerald-600/90 to-green-700/80",
  },
  {
    label: "Active",
    key: "active",
    icon: RefreshCw,
    chipBg: "bg-sky-600",
    gradient: "from-sky-500/90 via-blue-600/90 to-indigo-700/80",
  },
  {
    label: "Expired",
    key: "expired",
    icon: XCircle,
    chipBg: "bg-rose-600",
    gradient: "from-rose-500/90 via-rose-600/90 to-red-700/80",
  },
] as const;

type SummaryKey = (typeof summaryConfig)[number]["key"];
type Summary = Record<SummaryKey, number>;
const filterTabs: { label: string; value: TrialFilter }[] = [
  { label: "All", value: "all" },
  { label: "Available", value: "available" },
  { label: "Active", value: "active" },
  { label: "Expired", value: "expired" },
];
const durationOptions = ["6", "12", "24", "48", "72", "120"];

const formatWhatsappHref = (value: string) => {
  const digits = value.replace(/\D/g, "");
  return digits ? `https://wa.me/${digits}` : undefined;
};

export default function TrialsPage() {
  const [filter, setFilter] = useState<TrialFilter>("all");
  const [link, setLink] = useState("");
  const [duration, setDuration] = useState("24");
  const [bulkInput, setBulkInput] = useState("");
  const [assignedUser, setAssignedUser] = useState("");
  const [selectedRequestId, setSelectedRequestId] = useState("");
  const [search, setSearch] = useState("");
  const [now, setNow] = useState(() => Date.now());
  const [isSubmitting, setIsSubmitting] = useState(false);
  const [isBulkSubmitting, setIsBulkSubmitting] = useState(false);
  const [assigningRequestId, setAssigningRequestId] = useState("");
  const [assigningTrialId, setAssigningTrialId] = useState("");

  const { data, isLoading, mutate } = useSWR<ApiTrial[]>("/api/trials/inventory", fetcher, {
    refreshInterval: 60_000,
  });
  const {
    data: requestData,
    isLoading: isRequestsLoading,
    mutate: mutateRequests,
  } = useSWR<ApiTrialRequest[]>("/api/trials", fetcher, { refreshInterval: 60_000 });

  useEffect(() => {
    const ticker = setInterval(() => setNow(Date.now()), 60_000);
    return () => clearInterval(ticker);
  }, []);

  const trials = useMemo(() => data ?? [], [data]);
  const requestRows = useMemo(() => requestData ?? [], [requestData]);
  const selectedRequest = useMemo(
    () => requestRows.find((request) => request._id === selectedRequestId),
    [requestRows, selectedRequestId],
  );

  useEffect(() => {
    if (selectedRequest) {
      setAssignedUser(selectedRequest.email);
    }
  }, [selectedRequest]);

  useEffect(() => {
    if (selectedRequestId && !requestRows.some((request) => request._id === selectedRequestId)) {
      setSelectedRequestId("");
    }
  }, [selectedRequestId, requestRows]);

  const summary = useMemo<Summary>(() => {
    const counts: Summary = { total: 0, available: 0, active: 0, expired: 0 };
    trials.forEach((trial) => {
      counts.total += 1;
      counts[trial.status] += 1;
    });
    return counts;
  }, [trials]);

  const derivedTrials = useMemo<DerivedTrial[]>(() => {
    return trials.map((trial) => {
      const createdMs = new Date(trial.createdAt).getTime();
      const expiresMs = trial.expires_at ? new Date(trial.expires_at).getTime() : null;
      const totalMs =
        expiresMs !== null
          ? Math.max(expiresMs - createdMs, trial.duration_hours * 3_600_000)
          : trial.duration_hours * 3_600_000;
      const remaining = expiresMs !== null ? Math.max(0, expiresMs - now) : null;
      const expired = remaining !== null ? remaining <= 0 : false;
      const progressValue =
        remaining === null
          ? trial.status === "active"
            ? 100
            : 0
          : expired
            ? 0
            : Math.max(0, Math.min(100, (remaining / totalMs) * 100));
      let expiresText = "Not activated";
      if (remaining !== null) {
        if (expired) {
          expiresText = "Expired";
        } else {
          const hours = Math.floor(remaining / 3_600_000);
          const minutes = Math.floor((remaining % 3_600_000) / 60_000);
          expiresText = `Expires in ${hours}h ${minutes}m`;
        }
      } else if (trial.status === "available") {
        expiresText = "Available";
      }
      if (trial.status === "expired") {
        expiresText = "Expired";
      }
      return {
        ...trial,
        status: expired ? "expired" : trial.status,
        progressValue,
        expiresText,
      };
    });
  }, [now, trials]);

  const filteredTrials = useMemo(() => {
    const query = search.trim().toLowerCase();
    return derivedTrials.filter((trial) => {
      const matchesFilter = filter === "all" || trial.status === filter;
      const matchesQuery =
        !query ||
        trial.link.toLowerCase().includes(query) ||
        trial.trial_id.toLowerCase().includes(query) ||
        trial.username.toLowerCase().includes(query) ||
        trial.contact.toLowerCase().includes(query) ||
        trial.whatsapp.toLowerCase().includes(query) ||
        trial.host.toLowerCase().includes(query);
      return matchesFilter && matchesQuery;
    });
  }, [derivedTrials, filter, search]);

  const cardVariants = {
    hidden: { opacity: 0, y: 14 },
    show: { opacity: 1, y: 0 },
  };
  const summaryContainer = {
    show: {
      transition: {
        staggerChildren: 0.08,
        delayChildren: 0.05,
      },
    },
  };

  const addTrial = async (event: React.FormEvent<HTMLFormElement>) => {
    event.preventDefault();
    if (!link.trim()) return;
    const hours = Math.max(1, Number(duration) || 24);
    setIsSubmitting(true);
    try {
      const response = await fetch("/api/trials/inventory", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({
          link: link.trim(),
          duration: hours,
          contact: assignedUser || undefined,
          request_id: selectedRequestId || undefined,
        }),
      });
      if (!response.ok) {
        throw new Error("Unable to create trial");
      }
      toast.success("Trial link created");
      setLink("");
      setAssignedUser("");
      setDuration("24");
      setSelectedRequestId("");
      mutate();
      mutateRequests();
    } catch (error) {
      toast.error(error instanceof Error ? error.message : "Unable to create trial");
    } finally {
      setIsSubmitting(false);
    }
  };

  const addBulkTrials = async () => {
    if (!bulkInput.trim()) return;
    const items = bulkInput
      .split("\n")
      .map((line) => line.trim())
      .filter(Boolean)
      .map((line) => {
        const [rawUrl, rawDuration] = line.split(",").map((part) => part?.trim() ?? "");
        if (!rawUrl) return null;
        return {
          link: rawUrl,
          duration: Math.max(1, Number(rawDuration) || 24),
        };
      })
      .filter((value): value is { link: string; duration: number } => Boolean(value));

    if (items.length === 0) return;

    setIsBulkSubmitting(true);
    try {
      const response = await fetch("/api/trials/inventory", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({ items }),
      });
      if (!response.ok) {
        throw new Error("Bulk creation failed");
      }
      toast.success(`Added ${items.length} trial${items.length > 1 ? "s" : ""}`);
      setBulkInput("");
      mutate();
    } catch (error) {
      toast.error(error instanceof Error ? error.message : "Unable to add trials");
    } finally {
      setIsBulkSubmitting(false);
    }
  };

  const toggleStatus = async (trial: DerivedTrial) => {
    if (trial.status === "expired" || !trial._id) return;
    const nextStatus: TrialStatus = trial.status === "available" ? "active" : "available";
    try {
      const response = await fetch(`/api/trials/inventory/${trial._id}`, {
        method: "PATCH",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({ status: nextStatus }),
      });
      if (!response.ok) throw new Error("Unable to update trial");
      toast.success(`Marked trial as ${nextStatus}`);
      mutate();
    } catch (error) {
      toast.error(error instanceof Error ? error.message : "Unable to update trial");
    }
  };

  const removeTrial = async (id?: string) => {
    if (!id) return;
    try {
      const response = await fetch(`/api/trials/inventory/${id}`, { method: "DELETE" });
      if (!response.ok) throw new Error("Unable to delete trial");
      toast.success("Trial removed");
      mutate();
    } catch (error) {
      toast.error(error instanceof Error ? error.message : "Unable to delete trial");
    }
  };

  const removeAllTrials = async () => {
    try {
      const response = await fetch("/api/trials/inventory?scope=all", { method: "DELETE" });
      if (!response.ok) throw new Error("Unable to remove trials");
      setFilter("all");
      setLink("");
      setDuration("24");
      setBulkInput("");
      setSearch("");
      toast.success("Cleared trial inventory");
      mutate();
    } catch (error) {
      toast.error(error instanceof Error ? error.message : "Unable to clear inventory");
    }
  };

  const archiveRequest = async (id: string) => {
    if (!id) return;
    try {
      const response = await fetch(`/api/trials/${id}`, { method: "DELETE" });
      if (!response.ok) {
        const payload = await response.json().catch(() => ({}));
        throw new Error(payload.error || "Unable to remove request");
      }
      toast.success("Request removed");
      mutateRequests();
    } catch (error) {
      toast.error(error instanceof Error ? error.message : "Unable to remove request");
    }
  };

  const assignRequest = async (request: ApiTrialRequest) => {
    setAssigningRequestId(request._id);
    try {
      const response = await fetch("/api/trials/assign", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({ request_id: request._id }),
      });
      if (!response.ok) {
        const payload = await response.json().catch(() => ({}));
        throw new Error(payload.error || "Unable to assign trial");
      }
      toast.success(`Assigned trial to ${request.email}`);
      mutate();
      mutateRequests();
    } catch (error) {
      toast.error(error instanceof Error ? error.message : "Unable to assign trial");
    } finally {
      setAssigningRequestId("");
    }
  };

  const assignTrialToSelectedRequest = async (trialId: string, trialLabel: string) => {
    if (!selectedRequestId) {
      toast.error("Select an incoming request first.");
      return;
    }
    setAssigningTrialId(trialId);
    try {
      const response = await fetch(`/api/trials/inventory/${trialId}`, {
        method: "PATCH",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({ status: "active", request_id: selectedRequestId }),
      });
      if (!response.ok) {
        const payload = await response.json().catch(() => ({}));
        throw new Error(payload.error || "Unable to assign trial");
      }
      toast.success(`Assigned ${trialLabel} to selected request`);
      setSelectedRequestId("");
      setAssignedUser("");
      mutate();
      mutateRequests();
    } catch (error) {
      toast.error(error instanceof Error ? error.message : "Unable to assign trial");
    } finally {
      setAssigningTrialId("");
    }
  };

  const renderTableSkeleton = () => (
    <>
      {Array.from({ length: 3 }).map((_, rowIndex) => (
        <TableRow key={`skeleton-${rowIndex}`}>
          {Array.from({ length: 9 }).map((__, cellIndex) => (
            <TableCell key={`skeleton-${rowIndex}-${cellIndex}`}>
              <Skeleton className="h-4 w-full" />
            </TableCell>
          ))}
        </TableRow>
      ))}
    </>
  );

  const renderRequestsSkeleton = () => (
    <>
      {Array.from({ length: 3 }).map((_, rowIndex) => (
        <TableRow key={`request-skeleton-${rowIndex}`}>
          {Array.from({ length: 7 }).map((__, cellIndex) => (
            <TableCell key={`request-skeleton-${rowIndex}-${cellIndex}`}>
              <Skeleton className="h-4 w-full" />
            </TableCell>
          ))}
        </TableRow>
      ))}
    </>
  );

  const copyToClipboard = async (text: string) => {
    try {
      await navigator.clipboard.writeText(text);
      toast.success("Copied to clipboard");
    } catch (error) {
      toast.error(error instanceof Error ? error.message : "Unable to copy");
    }
  };

  return (
    <section className="space-y-8">
      <div className="flex flex-wrap items-center justify-between gap-4">
        <div className="space-y-2">
          <h1 className="text-4xl font-manrope font-bold text-foreground">Trials Management</h1>
          <p className="text-muted-foreground">Manage IPTV trial accounts, allocations, and conversions.</p>
        </div>
        <Button
          variant="outline"
          className="rounded-full border border-border/60 bg-card px-5 text-sm font-semibold text-foreground shadow-sm transition hover:bg-muted dark:bg-card dark:text-foreground dark:hover:bg-muted/70"
          onClick={removeAllTrials}
        >
          Remove all trials
        </Button>
      </div>

      <motion.div
        className="grid gap-4 md:grid-cols-2 xl:grid-cols-4"
        variants={summaryContainer}
        initial="hidden"
        animate="show"
      >
        {summaryConfig.map((card) => {
          const Icon = card.icon;
          const value = summary[card.key as SummaryKey];
          return (
            <motion.div
              key={card.label}
              variants={cardVariants}
              className={cn(
                "relative overflow-hidden rounded-3xl border border-border/40 bg-card p-5 shadow-lg dark:bg-card",
                "transition hover:-translate-y-0.5 hover:shadow-xl"
              )}
            >
              <div className={cn("absolute inset-0 opacity-70 blur-xl", `bg-gradient-to-br ${card.gradient}`)} />
              <div className="relative flex items-center justify-between">
                <div>
                  <p className="text-xs font-semibold uppercase tracking-[0.4em] text-muted-foreground">
                    {card.label}
                  </p>
                  <p className="text-3xl font-semibold text-foreground">{value}</p>
                </div>
                <div className={cn("flex h-12 w-12 items-center justify-center rounded-2xl text-white shadow-md", card.chipBg)}>
                  <Icon className="h-5 w-5" />
                </div>
              </div>
            </motion.div>
          );
        })}
      </motion.div>

      <Card className="border border-border/40 bg-card shadow-xl dark:bg-card/80">
        <CardHeader>
          <CardTitle className="text-lg font-semibold text-foreground">Incoming trial requests</CardTitle>
          <p className="text-sm text-muted-foreground">
            Leads collected from every connected IPTV store. Assign a trial link once you verify the request.
          </p>
        </CardHeader>
        <CardContent className="px-0">
          <div className="overflow-hidden rounded-[28px] border border-border/40 bg-background/40">
            <Table className="min-w-full">
              <TableHeader>
                <TableRow className="bg-slate-50 text-slate-600 dark:bg-slate-900/70 dark:text-slate-200">
                  <TableHead>Requester</TableHead>
                  <TableHead>Email</TableHead>
                  <TableHead>Store</TableHead>
                  <TableHead>IP address</TableHead>
                  <TableHead>Plan</TableHead>
                  <TableHead>Notes</TableHead>
                  <TableHead>Received</TableHead>
                  <TableHead className="text-right">Actions</TableHead>
                </TableRow>
              </TableHeader>
              <TableBody>
                {isRequestsLoading
                  ? renderRequestsSkeleton()
                  : requestRows.length === 0
                  ? (
                      <TableRow>
                        <TableCell colSpan={8} className="py-10 text-center text-sm text-muted-foreground">
                          No trial requests yet.
                        </TableCell>
                      </TableRow>
                    )
                  : requestRows.map((request) => (
                      <TableRow
                        key={request._id}
                        className="border-b border-border/30 last:border-0 hover:bg-slate-50 dark:hover:bg-slate-900/40"
                      >
                        <TableCell>
                          <div>
                            <p className="font-semibold text-foreground">{request.name}</p>
                            <p className="text-xs text-muted-foreground">
                              {request.whatsapp || request.device || "-"}
                            </p>
                          </div>
                        </TableCell>
                        <TableCell className="text-sm text-muted-foreground">{request.email}</TableCell>
                        <TableCell className="text-sm text-muted-foreground">
                          {request.store_domain || request.site_url || "-"}
                        </TableCell>
                        <TableCell className="text-sm text-muted-foreground">{request.ip_address || "-"}</TableCell>
                        <TableCell className="text-sm font-medium text-foreground">{request.plan_requested}</TableCell>
                        <TableCell className="max-w-xs text-sm text-muted-foreground">
                          {request.notes ? (
                            <span title={request.notes}>{request.notes}</span>
                          ) : (
                            "-"
                          )}
                        </TableCell>
                        <TableCell className="text-sm text-muted-foreground">
                          {new Date(request.createdAt).toLocaleString()}
                        </TableCell>
                        <TableCell className="text-right">
                          <div className="flex flex-wrap justify-end gap-2">
                            <Button
                              variant="secondary"
                              size="sm"
                              className="rounded-full"
                              disabled={assigningRequestId === request._id}
                              onClick={() => assignRequest(request)}
                            >
                              {assigningRequestId === request._id ? (
                                <Loader2 className="h-3.5 w-3.5 animate-spin" />
                              ) : (
                                "Assign"
                              )}
                            </Button>
                            <Button
                              variant="outline"
                              size="sm"
                              className="rounded-full hover:bg-primary/10"
                              onClick={() => {
                                setSelectedRequestId(request._id);
                                setAssignedUser(request.email);
                                toast.info(`Ready to create a new trial for ${request.email}`);
                              }}
                            >
                              Prefill
                            </Button>
                            <Button
                              variant="outline"
                              size="sm"
                              className="rounded-full"
                              onClick={() => copyToClipboard(request.email)}
                            >
                              Copy email
                            </Button>
                            <Button
                              variant="destructive"
                              size="sm"
                              className="rounded-full"
                              onClick={() => archiveRequest(request._id)}
                            >
                              Archive
                            </Button>
                          </div>
                        </TableCell>
                      </TableRow>
                    ))}
              </TableBody>
            </Table>
          </div>
        </CardContent>
      </Card>

      <div className="flex flex-col gap-3 rounded-[28px] border border-border/40 bg-card p-5 shadow-inner dark:bg-card/70 md:flex-row md:items-center md:justify-between">
        <div className="flex flex-wrap gap-2">
          {filterTabs.map((tab) => (
            <button
              key={tab.value}
              type="button"
              onClick={() => setFilter(tab.value)}
              className={cn(
                "rounded-full px-5 py-2 text-sm font-semibold transition shadow-sm",
                filter === tab.value
                  ? "bg-gradient-to-r from-orange-500 to-rose-500 text-white dark:from-violet-500 dark:to-indigo-500"
                  : "bg-muted text-foreground hover:bg-muted/80 dark:bg-muted/50 dark:text-foreground dark:hover:bg-muted/70"
              )}
            >
              {tab.label}
            </button>
          ))}
        </div>
        <Input
          className="w-full rounded-full border border-border/40 bg-background text-sm shadow-sm focus-visible:ring-0 focus-visible:border-primary dark:bg-slate-900/60 dark:text-white md:w-80"
          placeholder="Search by link, ID, username, contact, or host..."
          value={search}
          onChange={(event) => setSearch(event.target.value)}
        />
      </div>

      <div className="rounded-[28px] border border-border/40 bg-card p-5 shadow-inner space-y-3 dark:bg-card/70">
        <Label htmlFor="selected-request">Selected request for manual assignment</Label>
        <select
          id="selected-request"
          value={selectedRequestId}
          onChange={(event) => setSelectedRequestId(event.target.value)}
          className="h-11 w-full rounded-2xl border border-border/40 bg-background px-4 text-sm shadow-sm focus:border-primary focus:outline-none dark:bg-slate-900/60 dark:text-white"
        >
          <option value="">None - assign ad hoc</option>
          {requestRows.map((request) => (
            <option key={request._id} value={request._id}>
              {request.name} - {request.email} ({request.store_domain || request.site_url || "-"})
            </option>
          ))}
        </select>
        {selectedRequest && (
          <p className="text-xs text-muted-foreground">
            Creating or assigning a trial will mark <span className="font-medium text-foreground">{selectedRequest.email}</span> as
            handled.
          </p>
        )}
      </div>

      <Card className="border-none bg-transparent shadow-none dark:border-none">
        <CardHeader className="px-0">
          <CardTitle className="text-lg font-semibold text-foreground">Trials inventory</CardTitle>
        </CardHeader>
        <CardContent className="space-y-3 px-0">
          <motion.div
            initial={{ opacity: 0, y: 20 }}
            animate={{ opacity: 1, y: 0 }}
            transition={{ duration: 0.25 }}
            className="overflow-hidden rounded-[32px] border border-border/40 bg-card shadow-xl"
          >
            <Table className="min-w-full">
              <TableHeader>
                <TableRow className="bg-slate-50 text-slate-600 dark:bg-slate-900/70 dark:text-slate-200">
                  <TableHead>ID</TableHead>
                  <TableHead>Host</TableHead>
                  <TableHead>Username</TableHead>
                  <TableHead>Password</TableHead>
                  <TableHead>Status</TableHead>
                  <TableHead>Assigned to</TableHead>
                  <TableHead>WhatsApp</TableHead>
                  <TableHead>Expires</TableHead>
                  <TableHead className="text-right">Actions</TableHead>
                </TableRow>
              </TableHeader>
              <TableBody>
                {isLoading
                  ? renderTableSkeleton()
                  : filteredTrials.length === 0
                  ? (
                      <TableRow>
                        <TableCell colSpan={10} className="py-10">
                          <div className="flex flex-col items-center gap-2 text-center">
                            <Inbox className="h-10 w-10 text-muted-foreground" />
                            <p className="text-base font-semibold text-foreground">No trials yet</p>
                            <p className="text-sm text-muted-foreground">
                              Add a trial link to get started.
                            </p>
                          </div>
                        </TableCell>
                      </TableRow>
                    )
                  : filteredTrials.map((trial) => {
                      const badge = statusStyles[trial.status];
                      const whatsappHref = formatWhatsappHref(trial.whatsapp);
                      return (
                        <TableRow
                          key={trial._id}
                          className="border-b border-border/30 last:border-0 hover:bg-slate-50 dark:hover:bg-slate-900/40"
                        >
                          <TableCell className="font-semibold text-primary">{trial.trial_id}</TableCell>
                          <TableCell>{trial.host}</TableCell>
                          <TableCell>{trial.username}</TableCell>
                          <TableCell>{trial.password}</TableCell>
                          <TableCell>
                            <Badge variant={badge.badge}>{badge.label}</Badge>
                          </TableCell>
                          <TableCell className="text-sm text-muted-foreground">
                            {trial.contact === UNASSIGNED_CONTACT ? (
                              <span className="text-amber-600 dark:text-amber-400">Available</span>
                            ) : (
                              trial.contact
                            )}
                          </TableCell>
                          <TableCell>
                            {whatsappHref ? (
                              <a
                                href={whatsappHref}
                                target="_blank"
                                rel="noreferrer"
                                className="text-primary underline-offset-4 hover:underline"
                              >
                                {trial.whatsapp || "Message"}
                              </a>
                            ) : (
                              "-"
                            )}
                          </TableCell>
                          <TableCell className="w-56">
                            <div className="space-y-1">
                              <p className="text-sm text-muted-foreground">{trial.expiresText}</p>
                              <div className="h-2 w-full rounded-full bg-muted">
                                <div
                                  className="h-full rounded-full bg-gradient-to-r from-sky-500 to-blue-600 transition-all"
                                  style={{ width: `${trial.progressValue}%` }}
                                />
                              </div>
                            </div>
                          </TableCell>
                          <TableCell className="text-right">
                            <DropdownMenu>
                              <DropdownMenuTrigger asChild>
                                <Button variant="outline" size="icon" className="rounded-full border border-[hsl(var(--border))]">
                                  <MoreVertical className="h-4 w-4" />
                                </Button>
                              </DropdownMenuTrigger>
                              <DropdownMenuContent
                                align="end"
                                className="z-50 min-w-[220px] rounded-xl border border-border bg-white/95 p-1 shadow-xl animate-in fade-in-0 slide-in-from-top-2 dark:border-slate-800 dark:bg-slate-900/90"
                              >
                                <DropdownMenuItem
                                  disabled={!selectedRequestId || trial.status !== "available" || assigningTrialId === trial._id}
                                  onClick={() => assignTrialToSelectedRequest(trial._id, trial.trial_id)}
                                  className="gap-2"
                                >
                                  {assigningTrialId === trial._id ? (
                                    <Loader2 className="h-3.5 w-3.5 animate-spin" />
                                  ) : (
                                    <Play className="h-3.5 w-3.5" />
                                  )}
                                  Assign to selected request
                                </DropdownMenuItem>
                                <DropdownMenuItem
                                  onClick={() => copyToClipboard(trial.link)}
                                  className="gap-2"
                                >
                                  <Copy className="h-3.5 w-3.5" />
                                  Copy M3U link
                                </DropdownMenuItem>
                                <DropdownMenuItem
                                  onClick={() =>
                                    copyToClipboard(
                                      `Host=${trial.host}\nUsername=${trial.username}\nPassword=${trial.password}`
                                    )
                                  }
                                  className="gap-2"
                                >
                                  <Copy className="h-3.5 w-3.5" />
                                  Copy Xtream codes
                                </DropdownMenuItem>
                                <DropdownMenuItem
                                  disabled={trial.status === "expired"}
                                  onClick={() => toggleStatus(trial)}
                                  className="gap-2"
                                >
                                  <RefreshCw className="h-3.5 w-3.5" />
                                  {trial.status === "active" ? "Mark available" : "Mark active"}
                                </DropdownMenuItem>
                                <DropdownMenuItem
                                  onClick={() => removeTrial(trial._id ?? trial.trial_id)}
                                  className="gap-2 text-destructive focus:text-destructive"
                                >
                                  <Trash2 className="h-3.5 w-3.5" />
                                  Remove
                                </DropdownMenuItem>
                              </DropdownMenuContent>
                            </DropdownMenu>
                          </TableCell>
                        </TableRow>
                      );
                    })}
              </TableBody>
            </Table>
          </motion.div>
          <p className="text-xs text-muted-foreground">
            {isLoading
              ? "Loading trial inventory..."
              : `Showing ${filteredTrials.length} of ${trials.length} entries`}
          </p>
        </CardContent>
      </Card>

      <div className="rounded-[32px] border border-border/40 bg-card p-8 shadow-xl dark:bg-card/80">
        <h3 className="text-lg font-semibold text-foreground">Add trial link</h3>
        <p className="text-sm text-muted-foreground">
          Paste an M3U or drop multiple credentials below to expand your trial inventory.
        </p>
        <div className="mt-6 space-y-6">
          <form onSubmit={addTrial} className="grid gap-4 md:grid-cols-4">
            <div className="space-y-2 md:col-span-2">
              <Label htmlFor="trial-link-form">M3U URL</Label>
              <Input
                id="trial-link-form"
                placeholder="http://example.com/get.php?username=demo&password=123456&type=m3u"
                value={link}
                onChange={(event) => setLink(event.target.value)}
                className="border border-border/40 bg-background shadow-sm focus-visible:ring-0 focus-visible:border-primary dark:bg-slate-900/60 dark:text-white"
                required
              />
            </div>
            <div className="space-y-2">
              <Label htmlFor="trial-duration-form">Duration (hours)</Label>
              <select
                id="trial-duration-form"
                value={duration}
                onChange={(event) => setDuration(event.target.value)}
                className="h-11 w-full rounded-2xl border border-border/40 bg-background px-4 text-sm shadow-sm focus:border-primary focus:outline-none dark:bg-slate-900/60 dark:text-white"
              >
                {durationOptions.map((value) => (
                  <option key={value} value={value}>
                    {value} hours
                  </option>
                ))}
              </select>
            </div>
            <div className="space-y-2">
              <Label htmlFor="trial-assigned-form">Assign to (optional)</Label>
              <Input
                id="trial-assigned-form"
                placeholder="john@sassai.tv"
                value={assignedUser}
                onChange={(event) => setAssignedUser(event.target.value)}
                className="border border-border/40 bg-background shadow-sm focus-visible:ring-0 focus-visible:border-primary dark:bg-slate-900/60 dark:text-white"
              />
            </div>
            <div className="md:col-span-4 flex justify-end">
              <Button
                type="submit"
                disabled={isSubmitting}
                className="flex items-center gap-2 rounded-full bg-gradient-to-r from-blue-500 to-indigo-600 px-6 text-white shadow-lg hover:opacity-90 disabled:opacity-70"
              >
                {isSubmitting && <Loader2 className="h-4 w-4 animate-spin" />}
                {isSubmitting ? "Creating..." : "Create trial"}
              </Button>
            </div>
          </form>

          <div className="space-y-2">
            <Label htmlFor="trial-bulk">Bulk add (one per line, format: url,durationHours)</Label>
            <Textarea
              id="trial-bulk"
              placeholder="http://example.com/get.php?username=demo&password=123456,24"
              value={bulkInput}
              onChange={(event) => setBulkInput(event.target.value)}
              rows={4}
              className="border border-border/40 bg-background shadow-sm focus-visible:ring-0 focus-visible:border-primary dark:bg-slate-900/60 dark:text-white"
            />
            <p className="text-xs text-muted-foreground">
              Format: `url,durationHours`. Omit the duration to use 24h by default. Each line becomes an available trial ready to
              assign later.
            </p>
            <div className="flex justify-end gap-2">
              <Button
                type="button"
                variant="secondary"
                className="rounded-full bg-muted text-foreground hover:bg-muted/80"
                onClick={() => setBulkInput("")}
                disabled={!bulkInput}
              >
                Clear
              </Button>
              <Button
                type="button"
                disabled={isBulkSubmitting}
                className="flex items-center gap-2 rounded-full bg-gradient-to-r from-orange-500 to-red-500 px-6 text-white shadow-lg hover:opacity-90 disabled:opacity-70"
                onClick={addBulkTrials}
              >
                {isBulkSubmitting && <Loader2 className="h-4 w-4 animate-spin" />}
                {isBulkSubmitting ? "Adding..." : "Add bulk trials"}
              </Button>
            </div>
          </div>
        </div>
      </div>
    </section>
  );
}


