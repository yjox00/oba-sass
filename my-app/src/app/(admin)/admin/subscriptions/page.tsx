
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
import { getAdminSubscriptionsTable } from "@/lib/admin/dashboard";

const highlightCard =
  "border border-border/50 bg-[radial-gradient(circle_at_top,_rgba(236,72,153,0.18),_transparent_60%),_linear-gradient(135deg,_rgba(252,247,255,0.96),_rgba(245,238,252,0.92))] text-slate-900 dark:border-border/40 dark:bg-[radial-gradient(circle_at_top,_rgba(236,72,153,0.22),_transparent_60%),_linear-gradient(135deg,_rgba(13,6,23,0.95),_rgba(6,3,12,0.95))] dark:text-white";

export default async function SubscriptionsPage() {
  const data = await getAdminSubscriptionsTable();
  const currencyFormatter = new Intl.NumberFormat("en-US", {
    style: "currency",
    currency: "USD",
  });

  return (
    <section className="space-y-8">
      <div className="space-y-2">
        <p className="text-xs uppercase tracking-[0.45em] text-muted-foreground">
          Fleet health
        </p>
        <h1 className="text-4xl font-manrope font-bold text-foreground">
          Subscriptions
        </h1>
        <p className="text-sm text-muted-foreground">
          Strong 8K provisioning activity, renewals, and expiring devices.
        </p>
      </div>

      <div className="grid gap-4 md:grid-cols-2 lg:grid-cols-3">
        {[
          {
            label: "Active devices",
            body: data.stats.activeCount,
            sub: "Currently streaming",
          },
          {
            label: "Expiring soon",
            body: data.stats.expiringSoon,
            sub: "Within 7 days",
          },
          {
            label: "Expired",
            body: data.stats.expiredCount,
            sub: "Need renewal",
          },
        ].map((metric, idx) => (
          <Card
            key={metric.label}
            className={`${highlightCard} ${idx === 1 ? "bg-[radial-gradient(circle_at_top,_rgba(14,165,233,0.2),_transparent_60%),_linear-gradient(135deg,_rgba(5,10,25,0.95),_rgba(3,5,16,0.95))]" : ""}`}
          >
            <CardHeader>
              <CardTitle className="text-xs uppercase tracking-[0.4em] text-muted-foreground">
                {metric.label}
              </CardTitle>
            </CardHeader>
            <CardContent>
              <p className="text-3xl font-semibold tracking-tight text-foreground">
                {metric.body}
              </p>
              <p className="text-xs text-muted-foreground">{metric.sub}</p>
            </CardContent>
          </Card>
        ))}
      </div>

      <Card className="border border-border/60 bg-card/95">
        <CardHeader className="flex flex-col gap-1 sm:flex-row sm:items-center sm:justify-between">
          <div>
            <CardTitle className="text-base font-semibold text-foreground">
              Latest subscriptions
            </CardTitle>
            <p className="text-xs text-muted-foreground">
              Includes plan, bouquet, and invoice shortcuts.
            </p>
          </div>
          <Badge variant="outline" className="bg-primary/5 text-primary">
            Devices {data.stats.activeCount}
          </Badge>
        </CardHeader>
        <CardContent>
          <div className="rounded-lg border border-border/70 overflow-x-auto">
            <Table>
              <TableHeader>
                <TableRow>
                  <TableHead>Customer</TableHead>
                  <TableHead>Store</TableHead>
                  <TableHead>Plan</TableHead>
                  <TableHead>Package</TableHead>
                  <TableHead>Status</TableHead>
                  <TableHead>Expires</TableHead>
                  <TableHead className="text-right">Invoice</TableHead>
                </TableRow>
              </TableHeader>
              <TableBody>
                {data.subscriptions.map((sub) => (
                  <TableRow key={sub.id}>
                    <TableCell>
                      <div className="font-semibold">{sub.customer.name}</div>
                      <div className="text-xs text-muted-foreground">
                        {sub.customer.email}
                      </div>
                    </TableCell>
                    <TableCell>
                      <div className="font-semibold">
                        {sub.store?.name || "WordPress / IPTV"}
                      </div>
                      <div className="text-xs text-muted-foreground">
                        {sub.store?.domain || "Self-hosted"}
                      </div>
                    </TableCell>
                    <TableCell>
                      <div className="font-medium">{sub.plan}</div>
                      <div className="text-xs text-muted-foreground">
                        Device #{sub.deviceNumber}
                      </div>
                    </TableCell>
                    <TableCell>
                      <Badge variant="outline" className="text-xs capitalize">
                        {sub.package || "Bouquet"}
                      </Badge>
                    </TableCell>
                    <TableCell>
                      <Badge
                        variant={sub.status === "active" ? "default" : "outline"}
                        className="capitalize"
                      >
                        {sub.status}
                      </Badge>
                    </TableCell>
                    <TableCell>
                      <span className="text-sm text-foreground">
                        {new Date(sub.expiresAt).toLocaleDateString()}
                      </span>
                    </TableCell>
                    <TableCell className="text-right text-sm font-semibold space-y-1">
                      <p>
                        {currencyFormatter.format(sub.amount || 0)}{" "}
                        <span className="text-xs text-muted-foreground">
                          {sub.currency || "USD"}
                        </span>
                      </p>
                      {sub.invoiceId && (
                        <Button variant="ghost" size="sm" asChild>
                          <Link href={`/invoices/${sub.invoiceId}`}>
                            View invoice
                          </Link>
                        </Button>
                      )}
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
