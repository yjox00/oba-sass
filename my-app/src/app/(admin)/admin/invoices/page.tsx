
import Link from "next/link";
import { Badge } from "@/components/ui/badge";
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card";
import {
  Table,
  TableBody,
  TableCell,
  TableHead,
  TableHeader,
  TableRow,
} from "@/components/ui/table";
import { Button } from "@/components/ui/button";
import { getAdminInvoicesTable } from "@/lib/admin/dashboard";

const metricCard =
  "border border-border/50 bg-[radial-gradient(circle_at_top,_rgba(147,197,253,0.18),_transparent_60%),_linear-gradient(135deg,_rgba(247,250,255,0.96),_rgba(235,241,255,0.9))] text-slate-900 dark:border-border/40 dark:bg-[radial-gradient(circle_at_top,_rgba(147,197,253,0.2),_transparent_65%),_linear-gradient(135deg,_rgba(8,9,20,0.95),_rgba(3,4,14,0.95))] dark:text-white";

export default async function AdminInvoicesPage() {
  const data = await getAdminInvoicesTable();
  const currencyFormatter = new Intl.NumberFormat("en-US", {
    style: "currency",
    currency: "USD",
  });

  return (
    <section className="space-y-8">
      <div className="space-y-2">
        <p className="text-xs uppercase tracking-[0.45em] text-muted-foreground">
          Billing
        </p>
        <h1 className="text-4xl font-manrope font-bold text-foreground">
          Invoices
        </h1>
        <p className="text-sm text-muted-foreground">
          Monitor every paid IP-TV order, provisioning status, and open invoice.
        </p>
      </div>

      <div className="grid gap-4 md:grid-cols-2 lg:grid-cols-4">
        {[
          { label: "Total invoices", value: data.stats.totalInvoices },
          { label: "Paid", value: data.stats.paidInvoices },
          { label: "Pending", value: data.stats.pendingInvoices },
          { label: "Failed", value: data.stats.failedInvoices },
        ].map((metric) => (
          <Card key={metric.label} className={metricCard}>
            <CardHeader>
              <CardTitle className="text-xs uppercase tracking-[0.4em] text-muted-foreground">
                {metric.label}
              </CardTitle>
            </CardHeader>
            <CardContent>
              <p className="text-3xl font-semibold tracking-tight text-foreground">
                {metric.value}
              </p>
            </CardContent>
          </Card>
        ))}
      </div>

      <Card className="border border-border/60 bg-card/95">
        <CardHeader className="flex flex-col gap-1 sm:flex-row sm:items-center sm:justify-between">
          <div>
            <CardTitle className="text-base font-semibold text-foreground">
              Recent invoices
            </CardTitle>
            <p className="text-xs text-muted-foreground">
              Includes plan, bouquet, and provisioning details.
            </p>
          </div>
          <Badge variant="outline" className="bg-emerald-500/10 text-emerald-400">
            Revenue {currencyFormatter.format(data.stats.revenue)}
          </Badge>
        </CardHeader>
        <CardContent>
          <div className="rounded-lg border border-border/70 overflow-x-auto">
            <Table>
              <TableHeader>
                <TableRow>
                  <TableHead>Invoice</TableHead>
                  <TableHead>Customer</TableHead>
                  <TableHead>Store</TableHead>
                  <TableHead>Plan</TableHead>
                  <TableHead>Status</TableHead>
                  <TableHead>Provisioning</TableHead>
                  <TableHead className="text-right">Amount</TableHead>
                  <TableHead className="text-right">Actions</TableHead>
                </TableRow>
              </TableHeader>
              <TableBody>
                {data.invoices.map((invoice) => (
                  <TableRow key={invoice.id}>
                    <TableCell className="font-mono text-xs">
                      #{invoice.shortId}
                    </TableCell>
                    <TableCell>
                      <div className="font-semibold">{invoice.customer}</div>
                      <div className="text-xs text-muted-foreground">
                        {invoice.email}
                      </div>
                    </TableCell>
                    <TableCell>
                      <div className="font-semibold">
                        {invoice.store?.name || "WordPress / IPTV"}
                      </div>
                      <div className="text-xs text-muted-foreground">
                        {invoice.store?.domain || "Self-hosted"}
                      </div>
                    </TableCell>
                    <TableCell>
                      <div className="font-medium">{invoice.plan}</div>
                      <div className="text-xs text-muted-foreground">
                        {invoice.bouquet || "Bouquet TBD"}
                      </div>
                    </TableCell>
                    <TableCell>
                      <Badge
                        variant={invoice.status === "paid" ? "default" : "outline"}
                        className="capitalize"
                      >
                        {invoice.status}
                      </Badge>
                    </TableCell>
                    <TableCell>
                      <Badge
                        variant={invoice.provisioning === "completed" ? "default" : "outline"}
                        className="capitalize"
                      >
                        {invoice.provisioning || "pending"}
                      </Badge>
                    </TableCell>
                    <TableCell className="text-right text-sm font-semibold">
                      {currencyFormatter.format(invoice.amount)}
                    </TableCell>
                    <TableCell className="text-right space-y-1 text-sm">
                      <Button variant="ghost" size="sm" asChild>
                        <Link href={`/invoices/${invoice.id}`}>Print / Open</Link>
                      </Button>
                    </TableCell>
                  </TableRow>
                ))}
              </TableBody>
            </Table>
          </div>
        </CardContent>
      </Card>
    </section>
  );
}
