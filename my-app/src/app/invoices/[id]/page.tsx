import { notFound } from "next/navigation";
import { getServerSession } from "next-auth";
import Link from "next/link";
import { Badge } from "@/components/ui/badge";
import { Card, CardContent } from "@/components/ui/card";
import { authOptions } from "@/lib/auth/authOptions";
import { connectDB } from "@/lib/mongodb";
import { fetchBrandingSettings } from "@/lib/appSettings";
import Invoice from "@/models/Invoice";
import Subscription from "@/models/Subscription";
import { InvoicePrintButton } from "./InvoicePrintButton";

type InvoicePageProps = {
  params: { id: string };
};

const shortId = (value: string) => value.slice(-6).toUpperCase();
const currencyFormatter = (currency?: string) =>
  new Intl.NumberFormat("en-US", {
    style: "currency",
    currency: (currency || "USD").toUpperCase(),
  });

const scrubPlanLabel = (value?: string | null) => {
  const text = (value || "").trim();
  if (!text) return "";
  return text
    .replace(/ip[-\s]?tv/gi, "workspace")
    .replace(/web\s?tv/gi, "workspace")
    .replace(/wordpress/gi, "workspace")
    .replace(/strong\s?8k/gi, "workspace")
    .replace(/store/gi, "workspace");
};

const statusClasses: Record<string, string> = {
  paid: "bg-emerald-100 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-200",
  pending: "bg-amber-100 text-amber-700 dark:bg-amber-500/20 dark:text-amber-200",
  failed: "bg-rose-100 text-rose-700 dark:bg-rose-500/20 dark:text-rose-200",
  cancelled: "bg-slate-200 text-slate-700 dark:bg-slate-600/40 dark:text-slate-200",
};

export default async function InvoicePage({ params }: InvoicePageProps) {
  const { id } = params;
  const session = await getServerSession(authOptions);

  await connectDB();
  const invoice = await Invoice.findById(id).lean();

  if (!invoice) {
    notFound();
  }

  if (session?.user?.role !== "admin" && session?.user?.email !== invoice.customer_email) {
    notFound();
  }

  const subscription = await Subscription.findOne({ invoice: id }).lean();

  const branding = await fetchBrandingSettings();
  const brandName = branding.brand_name || "SassAI Control";
  const companyAddress = branding.company_address || "SassAI Control\n92 Adelaide St. E Suite 200\nToronto, Ontario";
  const supportEmail = branding.support_email || "support@sassai.tv";

  const reference = shortId(invoice._id.toString());
  const amountDisplay = currencyFormatter(invoice.currency).format((invoice.amount || 0) / 100);
  const planName =
    scrubPlanLabel(invoice.plan_name) ||
    scrubPlanLabel(invoice.plan_slug) ||
    scrubPlanLabel(invoice.plan_id) ||
    brandName;
  const planDescriptor =
    scrubPlanLabel(invoice.plan_slug || invoice.plan_id) ||
    "Workspace subscription";
  const createdDate = invoice.createdAt ? new Date(invoice.createdAt) : new Date();
  const issuedDate = createdDate.toLocaleDateString(undefined, {
    month: "long",
    day: "numeric",
    year: "numeric",
  });
  const dueDate = invoice.due_date
    ? new Date(invoice.due_date).toLocaleDateString(undefined, {
        month: "long",
        day: "numeric",
        year: "numeric",
      })
    : null;

  const lineItems = [
    {
      title: planName || "Subscription",
      description: planDescriptor || "Recurring workspace license",
      amount: amountDisplay,
    },
  ];

  return (
    <div className="px-4 py-10">
      <div className="mx-auto max-w-4xl space-y-6">
        <Link
          href="/user?tab=invoices"
          className="inline-flex items-center gap-2 text-sm text-muted-foreground hover:text-foreground"
        >
          <span aria-hidden="true">?</span>
          Back to billing
        </Link>

        <section className="rounded-[32px] border border-border/60 bg-card/95 shadow-[0_40px_120px_rgba(15,23,42,0.12)] dark:border-white/10 dark:bg-[#090216]/95">
          <div className="flex flex-wrap items-start justify-between gap-6 border-b border-border/60 px-8 py-10 dark:border-white/10">
            <div className="space-y-2">
              <p className="text-xs uppercase tracking-[0.55em] text-muted-foreground">Invoice</p>
              <h1 className="text-3xl font-semibold text-foreground">{brandName}</h1>
              <p className="text-sm text-muted-foreground">Reference #{reference}</p>
            </div>
            <div className="space-y-2 text-right">
              <Badge className={statusClasses[invoice.status] || "bg-slate-200 text-slate-700"}>
                {invoice.status === "paid"
                  ? "Paid"
                  : invoice.status === "failed"
                  ? "Failed"
                  : invoice.status === "cancelled"
                  ? "Cancelled"
                  : "Pending"}
              </Badge>
              <div className="text-sm text-muted-foreground">
                <p>
                  Issued{" "}
                  <span className="block text-base font-semibold text-foreground">{issuedDate}</span>
                </p>
                {dueDate && (
                  <p className="pt-2">
                    Due{" "}
                    <span className="block text-base font-semibold text-foreground">{dueDate}</span>
                  </p>
                )}
              </div>
            </div>
          </div>

          <div className="grid gap-6 border-b border-border/60 px-8 py-8 dark:border-white/10 lg:grid-cols-2">
            <div className="space-y-2">
              <p className="text-xs uppercase tracking-[0.45em] text-muted-foreground">Billed to</p>
              <p className="text-lg font-semibold text-foreground">{invoice.customer_name}</p>
              <p className="text-sm text-muted-foreground">{invoice.customer_email}</p>
            </div>
            <div className="space-y-2">
              <p className="text-xs uppercase tracking-[0.45em] text-muted-foreground">From</p>
              <p className="whitespace-pre-line text-sm text-muted-foreground">{companyAddress}</p>
              <p className="text-sm text-muted-foreground">Support - {supportEmail}</p>
            </div>
          </div>

          <div className="px-8 py-8">
            <div className="mb-6 flex items-center justify-between">
              <div>
                <p className="text-xs uppercase tracking-[0.45em] text-muted-foreground">Plan summary</p>
                <p className="text-sm text-muted-foreground">
                  {subscription?.status
                    ? `Subscription ${subscription.status}`
                    : "Manage subscription details inside your workspace."}
                </p>
              </div>
              <p className="text-3xl font-semibold text-foreground">{amountDisplay}</p>
            </div>

            <div className="overflow-hidden rounded-2xl border border-border/70">
              <table className="min-w-full divide-y divide-border/70 text-sm">
                <thead className="bg-muted/40 text-muted-foreground">
                  <tr>
                    <th className="px-4 py-3 text-left font-semibold">Description</th>
                    <th className="px-4 py-3 text-right font-semibold">Amount</th>
                  </tr>
                </thead>
                <tbody className="divide-y divide-border/70">
                  {lineItems.map((item) => (
                    <tr key={item.title} className="bg-background/70">
                      <td className="px-4 py-4">
                        <p className="font-semibold text-foreground">{item.title}</p>
                        <p className="text-xs text-muted-foreground">{item.description}</p>
                      </td>
                      <td className="px-4 py-4 text-right font-semibold text-foreground">{item.amount}</td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>

            <div className="mt-6 grid gap-4 lg:grid-cols-2">
              <Card className="border border-border/60 bg-background/80 shadow-none dark:border-white/10">
                <CardContent className="space-y-1 px-5 py-4 text-sm text-muted-foreground">
                  <p className="text-xs uppercase tracking-[0.45em]">Payment details</p>
                  <p>
                    Method: <span className="font-medium text-foreground">{invoice.payment_method || "Stripe"}</span>
                  </p>
                  <p>
                    Provisioning:{" "}
                    <span className="font-medium text-foreground">
                      {invoice.provisioning_status || "pending"}
                    </span>
                  </p>
                  {invoice.payment_intent_id && (
                    <p className="font-mono text-xs text-muted-foreground/80">
                      Intent: {invoice.payment_intent_id}
                    </p>
                  )}
                </CardContent>
              </Card>
              <Card className="border border-border/60 bg-background/80 shadow-none dark:border-white/10">
                <CardContent className="space-y-1 px-5 py-4 text-sm text-muted-foreground">
                  <p className="text-xs uppercase tracking-[0.45em]">Subscription</p>
                  <p>
                    Plan: <span className="font-medium text-foreground">{planName}</span>
                  </p>
                  {subscription?.expires_at && (
                    <p>
                      Renews:{" "}
                      <span className="font-medium text-foreground">
                        {new Date(subscription.expires_at).toLocaleDateString()}
                      </span>
                    </p>
                  )}
                  <p>
                    Invoice #: <span className="font-mono">{reference}</span>
                  </p>
                </CardContent>
              </Card>
            </div>

            <p className="mt-8 text-sm text-muted-foreground">
              Manage invoices from your {brandName} workspace billing portal or download the PDF included with your
              onboarding email. Need help? Reach out at {supportEmail}.
            </p>

            <div className="mt-8 flex justify-end">
              <InvoicePrintButton />
            </div>
          </div>
        </section>
      </div>
    </div>
  );
}


