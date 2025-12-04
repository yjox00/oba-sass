"use client";

import { useMemo, useState } from "react";

import type { ClientAreaSnapshot } from "@/lib/clientArea";
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card";
import { Badge } from "@/components/ui/badge";
import { TrialCredentialsCard } from "./TrialCredentialsCard";

type TabId = "overview" | "subscriptions" | "invoices" | "trial";

const tabs: Array<{ id: TabId; label: string; hint: string }> = [
  { id: "overview", label: "Overview", hint: "Stats & summary" },
  { id: "subscriptions", label: "Subscriptions", hint: "Active plans" },
  { id: "invoices", label: "Invoices", hint: "Billing history" },
  { id: "trial", label: "Trials", hint: "Credentials & expiration" },
];

const buildInvoiceFilename = (identifier?: string | null) => {
  if (!identifier) return "invoice.pdf";
  const normalized = identifier.toString().toLowerCase().replace(/[^a-z0-9_-]+/gi, "");
  return `invoice-${normalized || "receipt"}.pdf`;
};

const formatDate = (value?: Date | string | null) => {
  if (!value) return "-";
  const date = value instanceof Date ? value : new Date(value);
  if (Number.isNaN(date.getTime())) return "-";
  return new Intl.DateTimeFormat("en-US", {
    month: "short",
    day: "numeric",
    year: "numeric",
  }).format(date);
};

const formatCurrency = (amount: number, currency: string) =>
  new Intl.NumberFormat("en-US", {
    style: "currency",
    currency,
  }).format(amount);

const buildTrialDisplay = (trial: ClientAreaSnapshot["trial"]) => {
  if (!trial) return null;
  const expiresMs = trial.expiresAt ? new Date(trial.expiresAt).getTime() : null;
  const totalMs = Math.max(3_600_000, (trial.durationHours ?? 24) * 3_600_000);
  let progressValue = trial.status === "active" ? 100 : 0;
  let expiresText = "Awaiting activation";

  if (expiresMs) {
    const remaining = Math.max(0, expiresMs - Date.now());
    if (remaining <= 0) {
      progressValue = 0;
      expiresText = "Expired";
    } else {
      progressValue = Math.max(0, Math.min(100, (remaining / totalMs) * 100));
      const hours = Math.floor(remaining / 3_600_000);
      const minutes = Math.floor((remaining % 3_600_000) / 60_000);
      expiresText = `Expires in ${hours}h ${minutes}m`;
    }
  }

  return {
    host: trial.host,
    username: trial.username,
    password: trial.password,
    link: trial.link,
    status: trial.status,
    expiresText,
    progressValue,
  };
};

function CopyField({ label, value }: { label: string; value?: string | null }) {
  const [copied, setCopied] = useState(false);
  if (!value) return null;

  const handleCopy = async () => {
    try {
      if (typeof navigator !== "undefined" && navigator.clipboard?.writeText) {
        await navigator.clipboard.writeText(value);
        setCopied(true);
        setTimeout(() => setCopied(false), 1800);
      }
    } catch (error) {
      console.error("[CopyField] Failed to copy value", error);
    }
  };

  return (
    <div className="space-y-2">
      <p className="text-[11px] uppercase tracking-[0.35em] text-white/45">{label}</p>
      <div className="flex items-center gap-2 rounded-2xl border border-white/15 bg-white/5 px-3 py-2 backdrop-blur">
        <code className="flex-1 break-all text-xs text-white/90" title={value}>
          {value}
        </code>
        <button
          type="button"
          onClick={handleCopy}
          className={[
            "rounded-full px-3 py-1 text-[10px] font-semibold uppercase tracking-[0.3em]",
            copied ? "bg-emerald-500/90 text-white" : "bg-white/10 text-white hover:bg-white/20",
          ].join(" ")}
        >
          {copied ? "Copied" : "Copy"}
        </button>
      </div>
    </div>
  );
}

export function UserDashboardClient({
  snapshot,
  initialTab,
}: {
  snapshot: ClientAreaSnapshot;
  initialTab?: TabId;
}) {
  const allowedTabs: TabId[] = ["trial", "overview", "subscriptions", "invoices"];
  const fallbackTab: TabId = snapshot.subscriptions.length > 0 ? "subscriptions" : "trial";
  const startingTab =
    initialTab && allowedTabs.includes(initialTab) ? initialTab : fallbackTab;
  const [activeTab, setActiveTab] = useState<TabId>(startingTab);
  const trialDisplay = useMemo(() => buildTrialDisplay(snapshot.trial), [snapshot.trial]);
  const goToInvoicesTab = () => {
    setActiveTab("invoices");
    if (typeof window !== "undefined") {
      window.requestAnimationFrame(() => {
        document
          .getElementById("dashboard-tab-invoices")
          ?.scrollIntoView({ behavior: "smooth", block: "start" });
      });
    }
  };

  const renderOverview = () => (
    <section className="space-y-5">
      <div className="rounded-3xl border border-white/10 bg-white/5 p-6 shadow-2xl backdrop-blur">
        <p className="text-xs uppercase tracking-[0.5em] text-white/50">Overview</p>
        <h2 className="mt-3 text-2xl font-semibold text-white">
          Welcome back, {snapshot.customer.name || "Customer"}
        </h2>
        <p className="mt-2 max-w-3xl text-sm text-white/70">
          Keep streaming without interruptions. Everything you need for trials, subscriptions, and billing lives here.
        </p>
      </div>
      <div className="grid gap-4 md:grid-cols-3">
        <div className="rounded-2xl border border-white/10 bg-gradient-to-br from-[#6d4aff] to-[#4a1dff] p-4 shadow-lg">
          <p className="text-xs uppercase tracking-[0.4em] text-white/70">Active plans</p>
          <p className="mt-2 text-3xl font-semibold text-white">{snapshot.stats.activeSubscriptions}</p>
          <p className="mt-3 text-sm text-white/70">
            {snapshot.stats.activeSubscriptions > 0
              ? "Subscriptions currently streaming."
              : "No subscriptions are active yet."}
          </p>
        </div>
        <div className="rounded-2xl border border-white/10 bg-white/5 p-4 shadow-lg backdrop-blur">
          <p className="text-xs uppercase tracking-[0.4em] text-white/60">Billing</p>
          <p className="mt-2 text-3xl font-semibold text-white">
            {formatCurrency(snapshot.stats.totalDue, snapshot.stats.currency)}
          </p>
          <p className="mt-3 text-sm text-white/70">Total invoiced across your account.</p>
        </div>
        <div className="rounded-2xl border border-white/10 bg-white/5 p-4 shadow-lg backdrop-blur">
          <p className="text-xs uppercase tracking-[0.4em] text-white/60">Trial status</p>
          <p className="mt-2 text-3xl font-semibold text-white">
            {snapshot.trial ? snapshot.trial.status.toUpperCase() : "NONE"}
          </p>
          <p className="mt-3 text-sm text-white/70">
            {snapshot.trial ? `Expires ${formatDate(snapshot.trial.expiresAt)}` : "No active IPTV trial assigned."}
          </p>
        </div>
      </div>
    </section>
  );

  const renderSubscriptions = () => (
    <Card className="border border-white/10 bg-[#090214]/80 text-white shadow-2xl">
      <CardHeader>
        <CardTitle className="text-lg font-semibold text-white">Active subscriptions</CardTitle>
      </CardHeader>
      <CardContent className="space-y-4">
        {snapshot.subscriptions.length === 0 ? (
          <div className="rounded-2xl border border-dashed border-white/20 p-6 text-center text-sm text-white/70">
            You do not have any subscriptions yet.
          </div>
        ) : (
          snapshot.subscriptions.map((sub) => (
            <div
              key={sub.id}
              className="space-y-5 rounded-3xl border border-white/10 bg-gradient-to-br from-white/10 to-white/5 p-5 shadow-lg backdrop-blur"
            >
              <div className="flex flex-wrap items-start justify-between gap-4">
                <div>
                  <p className="text-[11px] uppercase tracking-[0.45em] text-white/60">
                    Device {sub.deviceNumber ?? 1}
                  </p>
                  <h3 className="mt-1 text-lg font-semibold text-white">{sub.plan}</h3>
                  {sub.packageName && <p className="text-sm text-white/70">{sub.packageName}</p>}
                </div>
                <div className="text-right">
                  <p className="text-xs text-white/60">Expires {formatDate(sub.expiresAt)}</p>
                  <Badge
                    variant={sub.status === "active" ? "default" : "secondary"}
                    className={[
                      "mt-2 rounded-full px-3 py-1 text-[10px] uppercase tracking-[0.25em]",
                      sub.status === "active" ? "bg-emerald-500 text-white" : "",
                    ].join(" ")}
                  >
                    {sub.status}
                  </Badge>
                </div>
              </div>

              <div className="grid gap-5 lg:grid-cols-2">
                <CopyField label="M3U playlist url" value={sub.m3uUrl} />
                <CopyField label="Xtream host" value={sub.xtreamHost} />
                <CopyField label="Xtream username" value={sub.xtreamUsername} />
                <CopyField label="Xtream password" value={sub.xtreamPassword} />
              </div>

              <div className="flex flex-wrap items-center gap-3 text-[11px] uppercase tracking-[0.4em] text-white/45">
                <span>Invoice {sub.invoiceDisplayId ?? sub.invoiceId ?? "\u2014"}</span>
                <span>&bull;</span>
                <span>Plan {sub.plan}</span>
                {sub.packageName && (
                  <>
                    <span>&bull;</span>
                    <span>{sub.packageName}</span>
                  </>
                )}
              </div>

              {(sub.invoicePdfUrl || sub.invoiceUrl) && (
                <div className="flex flex-wrap gap-3">
                  {sub.invoicePdfUrl && (
                    <a
                      href={sub.invoicePdfUrl}
                      target="_blank"
                      rel="noreferrer"
                      className="inline-flex items-center rounded-full border border-white/20 px-4 py-2 text-xs font-semibold uppercase tracking-[0.35em] text-white transition hover:-translate-y-0.5 hover:bg-white/10"
                      download={buildInvoiceFilename(sub.invoiceDisplayId ?? sub.invoiceId)}
                    >
                      Download invoice PDF
                    </a>
                  )}
                  {sub.invoiceUrl && (
                    <button
                      type="button"
                      onClick={goToInvoicesTab}
                      className="inline-flex items-center rounded-full bg-white/15 px-4 py-2 text-xs font-semibold uppercase tracking-[0.35em] text-white transition hover:-translate-y-0.5 hover:bg-white/25"
                    >
                      View billing record
                    </button>
                  )}
                </div>
              )}
            </div>
          ))
        )}
      </CardContent>
    </Card>
  );

  const renderInvoices = () => (
    <Card className="border border-white/10 bg-[#090214]/80 text-white shadow-2xl">
      <CardHeader>
        <CardTitle className="text-lg font-semibold text-white">Recent invoices</CardTitle>
      </CardHeader>
      <CardContent>
        {snapshot.invoices.length === 0 ? (
          <div className="rounded-2xl border border-dashed border-white/20 p-6 text-center text-sm text-white/70">
            No invoices have been generated for this account yet.
          </div>
        ) : (
          <div className="overflow-hidden rounded-2xl border border-white/10">
            <table className="min-w-full divide-y divide-white/10 text-sm">
              <thead className="bg-white/5 text-white/70">
                <tr>
                  <th className="px-4 py-3 text-left font-semibold">Invoice</th>
                  <th className="px-4 py-3 text-left font-semibold">Date</th>
                  <th className="px-4 py-3 text-left font-semibold">Amount</th>
                  <th className="px-4 py-3 text-left font-semibold">Status</th>
                  <th className="px-4 py-3 text-left font-semibold">Action</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-white/5">
                {snapshot.invoices.map((invoice) => (
                  <tr key={invoice.id} className="bg-white/5">
                    <td className="px-4 py-3 font-semibold">{invoice.displayId ?? invoice.id}</td>
                    <td className="px-4 py-3 text-white/70">{formatDate(invoice.date)}</td>
                    <td className="px-4 py-3 font-semibold">
                      {formatCurrency(invoice.amount, invoice.currency)}
                    </td>
                    <td className="px-4 py-3">
                      <Badge
                        variant={invoice.status === 'paid' ? 'default' : invoice.status === 'failed' ? 'destructive' : 'secondary'}
                        className={invoice.status === 'paid' ? 'bg-green-600' : ''}
                      >
                        {invoice.status === 'paid' ? 'Paid' : invoice.status === 'failed' ? 'Failed' : 'Unpaid'}
                      </Badge>
                    </td>
                    <td className="px-4 py-3">
                      {invoice.invoicePdfUrl || invoice.invoiceUrl || invoice.payUrl ? (
                        <a
                          href={
                            invoice.status === "paid"
                              ? invoice.invoicePdfUrl || invoice.invoiceUrl || "#"
                              : invoice.payUrl || invoice.invoiceUrl || "#"
                          }
                          target="_blank"
                          rel="noreferrer"
                          className={[
                            'inline-flex items-center rounded-full px-4 py-1 text-xs font-semibold uppercase tracking-[0.35em]',
                            invoice.status === 'paid'
                              ? 'border border-white/30 text-white hover:bg-white/15'
                              : 'bg-indigo-600 text-white hover:bg-indigo-500',
                          ].join(' ')}
                          download={
                            invoice.status === "paid" && invoice.invoicePdfUrl
                              ? buildInvoiceFilename(invoice.displayId ?? invoice.id)
                              : undefined
                          }
                        >
                          {invoice.status === "paid" ? 'Download PDF' : 'Pay now'}
                        </a>
                      ) : (
                        <span className="text-white/50">-</span>
                      )}
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        )}
      </CardContent>
    </Card>
  );

  const renderContent = () => {
    switch (activeTab) {
      case "overview":
        return renderOverview();
      case "subscriptions":
        return renderSubscriptions();
      case "invoices":
        return renderInvoices();
      case "trial":
      default:
        return <TrialCredentialsCard trial={trialDisplay} />;
    }
  };

  return (
    <section className="space-y-8 text-white/90">
      <div className="flex flex-wrap justify-center gap-3">
        {tabs.map((tab) => {
          const isActive = activeTab === tab.id;
          return (
            <button
              key={tab.id}
              type="button"
              aria-pressed={isActive}
              aria-controls={`dashboard-tab-${tab.id}`}
              onClick={() => setActiveTab(tab.id)}
              className={[
                "rounded-full px-5 py-2 text-xs font-semibold uppercase tracking-[0.25em] transition",
                "border backdrop-blur focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#a78bfa]",
                isActive
                  ? "border-transparent bg-gradient-to-r from-[#7c3aed] to-[#5f21d3] text-white shadow-lg"
                  : "border-white/10 bg-white/5 text-white/70 hover:bg-white/10",
              ].join(" ")}
            >
              <span>{tab.label}</span>
              <span className="ml-2 hidden text-[10px] font-normal tracking-normal text-white/60 sm:inline">
                {tab.hint}
              </span>
            </button>
          );
        })}
      </div>
      <div id={`dashboard-tab-${activeTab}`} className="space-y-8">
        {renderContent()}
      </div>
    </section>
  );
}
