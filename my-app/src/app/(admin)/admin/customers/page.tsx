import Link from "next/link";
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card";
import { Badge } from "@/components/ui/badge";
import { CheckCircle2, XCircle } from "lucide-react";
import {
  Table,
  TableBody,
  TableCell,
  TableHead,
  TableHeader,
  TableRow,
} from "@/components/ui/table";
import { getAdminCustomersTable } from "@/lib/admin/dashboard";

const statCard =
  "border border-border/50 bg-[radial-gradient(circle_at_top,_rgba(168,85,247,0.12),_transparent_65%),_linear-gradient(135deg,_rgba(248,247,255,0.96),_rgba(239,237,251,0.92))] text-slate-900 dark:border-border/40 dark:bg-[radial-gradient(circle_at_top,_rgba(168,85,247,0.18),_transparent_65%),_linear-gradient(135deg,_rgba(12,11,20,0.95),_rgba(8,6,18,0.95))] dark:text-white";

export default async function CustomersPage() {
  const data = await getAdminCustomersTable();

  return (
    <section className="space-y-8">
      <div className="space-y-2">
        <p className="text-xs uppercase tracking-[0.45em] text-muted-foreground">CRM</p>
        <h1 className="text-4xl font-manrope font-bold text-foreground">Customers</h1>
        <p className="text-sm text-muted-foreground">
          WordPress/IP-TV buyers with subscription, trial, and store context.
        </p>
      </div>

      <div className="grid gap-4 md:grid-cols-2 lg:grid-cols-3">
        {[
          { label: "Total customers", value: data.stats.totalCustomers, helper: "All stores" },
          { label: "Active subscribers", value: data.stats.activeCustomers, helper: "Has live device" },
          { label: "Joined this week", value: data.stats.newThisWeek, helper: "New WordPress buyers" },
        ].map((metric) => (
          <Card key={metric.label} className={statCard}>
            <CardHeader>
              <CardTitle className="text-xs uppercase tracking-[0.4em] text-muted-foreground">
                {metric.label}
              </CardTitle>
            </CardHeader>
            <CardContent>
              <p className="text-3xl font-semibold tracking-tight text-foreground">{metric.value}</p>
              <p className="text-xs text-muted-foreground">{metric.helper}</p>
            </CardContent>
          </Card>
        ))}
      </div>

      <Card className="border border-border/60 bg-card/95">
        <CardHeader className="flex flex-col gap-1 sm:flex-row sm:items-center sm:justify-between">
          <div>
            <CardTitle className="text-base font-semibold text-foreground">Customer directory</CardTitle>
            <p className="text-xs text-muted-foreground">
              Includes store source, trial signal, and active subscription info.
            </p>
          </div>
          <Badge variant="outline" className="bg-primary/5 text-primary">
            {data.stats.activeCustomers} active
          </Badge>
        </CardHeader>
        <CardContent>
          <div className="rounded-lg border border-border/70 overflow-x-auto">
            <Table>
              <TableHeader>
                <TableRow>
                  <TableHead>Name</TableHead>
                  <TableHead>Store</TableHead>
                  <TableHead>Active subscription</TableHead>
                  <TableHead>Trial</TableHead>
                  <TableHead>Security</TableHead>
                  <TableHead>Joined</TableHead>
                </TableRow>
              </TableHeader>
              <TableBody>
                {data.customers.map((customer) => (
                  <TableRow key={customer.id}>
                    <TableCell>
                      <div className="font-semibold">{customer.name}</div>
                      <div className="text-xs text-muted-foreground">{customer.email}</div>
                    </TableCell>
                    <TableCell>
                      <div className="font-medium">{customer.store?.name || "WordPress / IPTV"}</div>
                      <div className="text-xs text-muted-foreground">
                        {customer.store?.domain || "Self-hosted"}
                      </div>
                    </TableCell>
                    <TableCell>
                      {customer.activeSubscription ? (
                        <div className="space-y-1">
                          <div className="font-medium">{customer.activeSubscription.plan}</div>
                          <Badge
                            variant={customer.activeSubscription.status === "active" ? "default" : "outline"}
                            className="capitalize text-xs"
                          >
                            {customer.activeSubscription.status}
                          </Badge>
                          <div className="text-xs text-muted-foreground">
                            Expires{" "}
                            {customer.activeSubscription.expiresAt
                              ? new Date(customer.activeSubscription.expiresAt).toLocaleDateString()
                              : "soon"}
                          </div>
                        </div>
                      ) : (
                        <span className="text-xs text-muted-foreground">No active devices</span>
                      )}
                    </TableCell>
                    <TableCell>
                      {customer.activeTrial ? (
                        <div className="flex flex-col gap-1 text-sm text-emerald-500">
                          <span className="flex items-center gap-2 font-medium">
                            <CheckCircle2 className="h-4 w-4" />
                            Active trial
                          </span>
                          {customer.trialExpiresAt && (
                            <span className="text-xs text-emerald-700 dark:text-emerald-300">
                              Expires {new Date(customer.trialExpiresAt).toLocaleDateString()}
                            </span>
                          )}
                        </div>
                      ) : (
                        <div className="flex items-center gap-2 text-sm text-muted-foreground">
                          <XCircle className="h-4 w-4 text-slate-400" />
                          No trial
                        </div>
                      )}
                    </TableCell>
                    <TableCell className="text-xs text-muted-foreground">
                      <div className="font-mono text-sm text-foreground">{customer.ipAddress || "n/a"}</div>
                      <span>Store ID: {customer.store?.id || "n/a"}</span>
                      <span className="block text-[11px]">Sessions protected</span>
                    </TableCell>
                    <TableCell className="text-sm text-muted-foreground">
                      {new Date(customer.createdAt).toLocaleDateString()}
                    </TableCell>
                  </TableRow>
                ))}
              </TableBody>
            </Table>
          </div>
          <p className="mt-3 text-xs text-muted-foreground">
            Need to audit a user? Open their{" "}
            <Link href="/admin/subscriptions" className="text-primary hover:underline">
              subscriptions
            </Link>{" "}
            or{" "}
            <Link href="/admin/invoices" className="text-primary hover:underline">
              invoices
            </Link>{" "}
            for more detail.
          </p>
        </CardContent>
      </Card>
    </section>
  );
}
