import Link from "next/link";
import { Button } from "@/components/ui/button";
import { Badge } from "@/components/ui/badge";
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card";
import {
  Users,
  Ticket,
  CreditCard,
  BarChart4,
  Shield,
  Link2,
  Mail,
  PlaySquare,
  Settings,
  Repeat,
  FileText,
  Store,
  Sparkles,
  ShieldCheck,
  Activity,
  Wifi,
  Globe,
} from "lucide-react";
import { getRevenueDashboardData } from "@/lib/admin/dashboard";

type LifecycleStageKey = "acquire" | "activate" | "retain" | "expand";

type PillarConfig = {
  key: string;
  title: string;
  href: string;
  icon: typeof Users;
  items: string[];
  stage?: LifecycleStageKey;
};

const pillars: PillarConfig[] = [
  { key: "users", title: "Users", href: "/admin/users", icon: Users, items: ["Accounts", "Roles", "Auth sessions"], stage: "retain" },
  { key: "trials", title: "Trials", href: "/admin/trials", icon: PlaySquare, items: ["Requests", "Auto-convert", "Expiry cues"], stage: "acquire" },
  { key: "subscriptions", title: "Subscriptions", href: "/admin/subscriptions", icon: Repeat, items: ["Plans", "Renewals", "Cancellations"], stage: "retain" },
  { key: "stores", title: "Stores", href: "/admin/stores", icon: Store, items: ["Multi-store", "API keys", "Domains"], stage: "acquire" },
  { key: "invoices", title: "Invoices & Billing", href: "/admin/invoices", icon: FileText, items: ["Invoices", "Receipts", "Links"], stage: "expand" },
  { key: "payments", title: "Payments & Checkouts", href: "/admin/payments", icon: CreditCard, items: ["Checkout links", "Payment status"], stage: "activate" },
  { key: "iptv", title: "IPTV Providers", href: "/admin/iptv", icon: Link2, items: ["Strong 8K API", "Credentials", "Bouquet defaults"], stage: "activate" },
  { key: "email", title: "Email & Notifications", href: "/admin/email", icon: Mail, items: ["SMTP", "Templates", "Delays"] },
  { key: "abuse", title: "Abuse & Compliance", href: "/admin/abuse", icon: Shield, items: ["Usage monitoring", "IP/device flags", "Rate limits"] },
  { key: "analytics", title: "Revenue & Analytics", href: "/admin/revenue", icon: BarChart4, items: ["MRR/ARR", "Churn", "Plan mix"], stage: "expand" },
  { key: "tickets", title: "Support Tickets", href: "/admin/tickets", icon: Ticket, items: ["Queues", "SLAs", "Conversations"], stage: "retain" },
  { key: "settings", title: "Settings", href: "/admin/settings", icon: Settings, items: ["SMTP", "Telegram/WhatsApp", "Google Sheets", "Webhooks"] },
];

const formatCurrency = (value: number) =>
  new Intl.NumberFormat("en-US", { style: "currency", currency: "USD" }).format(value);
const formatCount = (value: number) => new Intl.NumberFormat("en-US").format(value);

export default async function AdminDashboardPage() {
  const dashboard = await getRevenueDashboardData();
  const weeklyRevenue = dashboard.weeklyRevenue ?? dashboard.series.reduce((sum, point) => sum + point.total, 0);
  const insights = dashboard.pageInsights ?? {};
  const lifecycle = dashboard.lifecycle ?? {};
  const acquireMetric = lifecycle.acquire?.metrics?.[0];
  const activateMetric = lifecycle.activate?.metrics?.[0];
  const expandMetric = lifecycle.expand?.metrics?.[0];

  const heroStats = [
    {
      label: acquireMetric?.label || "Trial requests (7d)",
      value: acquireMetric?.value || insights.trials?.display || formatCount(0),
      helper: acquireMetric?.helper || `${formatCount(insights.trials?.value || 0)} pending`,
      icon: PlaySquare,
    },
    {
      label: activateMetric?.label || "Provisioning queue",
      value: activateMetric?.value || formatCount(dashboard.totals.pendingProvisioning),
      helper: activateMetric?.helper || "Strong 8K & Stripe status",
      icon: Globe,
    },
    {
      label: expandMetric?.label || "Weekly revenue",
      value: expandMetric?.value || formatCurrency(weeklyRevenue),
      helper: expandMetric?.helper || "Live MRR",
      icon: Sparkles,
    },
  ];

  return (
    <section className="space-y-10">
      <div className="grid gap-6 xl:grid-cols-3">
        <Card className="col-span-2 border border-border/60 bg-[radial-gradient(circle_at_top,_rgba(99,102,241,0.08),_transparent_70%),_linear-gradient(135deg,_rgba(245,247,255,0.98),_rgba(236,238,250,0.9))] text-slate-900 shadow-[0_40px_100px_rgba(15,23,42,0.12)] dark:border-white/10 dark:bg-[radial-gradient(circle_at_top,_rgba(124,58,237,0.25),_transparent_60%),_linear-gradient(135deg,_rgba(18,11,34,0.95),_rgba(10,5,20,0.95))] dark:text-white dark:shadow-[0_25px_80px_rgba(124,58,237,0.25)]">
          <CardHeader>
            <div className="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
              <div>
                <p className="text-xs uppercase tracking-[0.55em] text-slate-500 dark:text-white/60">Command center</p>
                <CardTitle className="mt-2 text-3xl font-semibold text-slate-900 dark:text-white">SassAI IPTV Control</CardTitle>
                <p className="mt-3 max-w-2xl text-sm text-slate-600 dark:text-white/70">
                  Every automation, notification, invoice, and device lives here. Keep trials flowing, Stripe orders synced,
                  and Strong 8K provisioning instant.
                </p>
              </div>
              <div className="flex flex-shrink-0 flex-col gap-2 text-right text-sm text-slate-600 dark:text-white/70">
                <span>All systems operational</span>
                <Link href="/admin/iptv">
                  <Button
                    size="sm"
                    className="bg-slate-900/5 text-slate-900 hover:bg-slate-900/10 dark:bg-white/20 dark:text-white dark:hover:bg-white/30"
                  >
                    Configure IPTV API
                  </Button>
                </Link>
              </div>
            </div>
          </CardHeader>
          <CardContent>
            <div className="grid gap-4 md:grid-cols-3">
              {heroStats.map((stat) => {
                const Icon = stat.icon;
                return (
                  <div
                    key={stat.label}
                    className="rounded-2xl border border-slate-200/70 bg-white/70 p-4 dark:border-white/15 dark:bg-white/5"
                  >
                    <div className="mb-2 flex items-center gap-2 text-xs uppercase tracking-[0.4em] text-slate-500 dark:text-white/60">
                      <Icon className="h-4 w-4 text-primary dark:text-white" />
                      {stat.label}
                    </div>
                    <p className="text-2xl font-semibold text-slate-900 dark:text-white">{stat.value}</p>
                    {stat.helper ? (
                      <p className="text-xs text-slate-500 dark:text-white/70">{stat.helper}</p>
                    ) : null}
                  </div>
                );
              })}
            </div>
          </CardContent>
        </Card>
        <Card className="border border-border/60 bg-white/80 text-slate-900 shadow-[0_25px_80px_rgba(15,23,42,0.08)] dark:border-white/10 dark:bg-white/5 dark:text-white">
          <CardHeader>
            <CardTitle className="text-sm font-medium uppercase tracking-[0.4em] text-slate-500 dark:text-white/70">
              System health
            </CardTitle>
          </CardHeader>
          <CardContent className="space-y-3 text-sm text-slate-700 dark:text-white/80">
            <div className="flex items-center justify-between rounded-2xl border border-slate-200/70 bg-white/70 p-3 dark:border-white/10 dark:bg-white/5">
              <div className="flex items-center gap-2">
                <ShieldCheck className="h-4 w-4 text-emerald-500 dark:text-emerald-300" />
                <span>Firewall & abuse guard</span>
              </div>
              <Badge
                variant="outline"
                className="border-emerald-400/60 bg-emerald-500/10 text-emerald-600 dark:border-emerald-300/50 dark:text-emerald-200"
              >
                On
              </Badge>
            </div>
            <div className="flex items-center justify-between rounded-2xl border border-slate-200/70 bg-white/70 p-3 dark:border-white/10 dark:bg-white/5">
              <div className="flex items-center gap-2">
                <Activity className="h-4 w-4 text-sky-500 dark:text-sky-300" />
                <span>Stripe & Telegram webhooks</span>
              </div>
              <Badge
                variant="outline"
                className="border-sky-400/60 bg-sky-500/10 text-sky-600 dark:border-sky-300/60 dark:text-sky-100"
              >
                Synced
              </Badge>
            </div>
            <div className="flex items-center justify-between rounded-2xl border border-slate-200/70 bg-white/70 p-3 dark:border-white/10 dark:bg-white/5">
              <div className="flex items-center gap-2">
                <Sparkles className="h-4 w-4 text-amber-500 dark:text-amber-300" />
                <span>Automation queue</span>
              </div>
              <Badge
                variant="outline"
                className="border-amber-400/60 bg-amber-400/15 text-amber-600 dark:border-amber-300/60 dark:text-amber-100"
              >
                {dashboard.totals.pendingProvisioning === 0 ? "Clear" : `${dashboard.totals.pendingProvisioning} pending`}
              </Badge>
            </div>
          </CardContent>
        </Card>
      </div>

      <div className="grid gap-5 md:grid-cols-2 xl:grid-cols-3">
        {pillars.map((pillar) => {
          const Icon = pillar.icon;
          const stageMetric = pillar.stage ? lifecycle[pillar.stage]?.metrics?.[0] : null;
          const insightMetric = insights[pillar.key];
          const metricLabel = stageMetric?.label || insightMetric?.label;
          const metricValue = stageMetric?.value || insightMetric?.display || insightMetric?.value;
          const metricHelper = stageMetric?.helper || insightMetric?.helper;
          return (
            <Card
              key={pillar.title}
              className="group h-full border border-border/60 bg-[radial-gradient(circle_at_top,_rgba(255,255,255,0.05),_transparent_65%),_rgba(9,13,24,0.02)] shadow-[0_16px_40px_rgba(15,23,42,0.15)] transition duration-200 hover:-translate-y-0.5 dark:bg-[radial-gradient(circle_at_top,_rgba(255,255,255,0.05),_transparent_65%),_rgba(9,13,24,0.85)]"
            >
              <CardHeader className="flex flex-row items-center justify-between pb-3">
                <CardTitle className="flex items-center gap-2 text-base font-semibold text-foreground">
                  <span className="flex h-10 w-10 items-center justify-center rounded-2xl bg-primary/10 text-primary">
                    <Icon className="h-4 w-4" />
                  </span>
                  {pillar.title}
                </CardTitle>
              </CardHeader>
              <CardContent className="space-y-4">
                {(metricLabel || metricValue) && (
                  <div className="rounded-2xl border border-border/70 bg-card/80 p-4">
                    <p className="text-xs uppercase tracking-[0.4em] text-muted-foreground">
                      {metricLabel}
                    </p>
                    <p className="text-2xl font-semibold text-foreground">{metricValue}</p>
                    {metricHelper && (
                      <p className="text-xs text-muted-foreground">{metricHelper}</p>
                    )}
                  </div>
                )}
                <ul className="space-y-1 text-sm text-muted-foreground">
                  {pillar.items.map((item) => (
                    <li key={item} className="flex items-center gap-2">
                      <span aria-hidden className="text-primary">•</span>
                      <span>{item}</span>
                    </li>
                  ))}
                </ul>
                <Link
                  className="inline-flex items-center gap-2 text-sm font-semibold text-primary hover:text-primary/80"
                  href={pillar.href}
                >
                  Open {pillar.title}
                </Link>
              </CardContent>
            </Card>
          );
        })}
      </div>
    </section>
  );
}
