import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card";
import { Badge } from "@/components/ui/badge";
import { getRevenueDashboardData } from "@/lib/admin/dashboard";
import {
  PlanMixChart,
  RevenueTrendChart,
} from "@/components/admin/RevenueCharts";

const cardGradient =
  "border border-border/40 bg-[radial-gradient(circle_at_top,_rgba(56,189,248,0.18),_transparent_65%),_linear-gradient(135deg,_rgba(7,11,25,0.95),_rgba(3,6,17,0.95))]";

export default async function RevenuePage() {
  const data = await getRevenueDashboardData();
  const trendSeries = data.series.map((item) => ({
    label: item.label,
    total: item.total,
  }));
  const planSeries = data.planMix.map((plan) => ({
    name: plan.name,
    revenue: plan.revenue,
  }));
  const currencyFormatter = new Intl.NumberFormat("en-US", {
    style: "currency",
    currency: "USD",
  });

  return (
    <section className="space-y-8">
      <div className="space-y-2">
        <p className="text-sm uppercase tracking-[0.4em] text-muted-foreground">
          Revenue Intel
        </p>
        <h1 className="text-4xl font-manrope font-bold text-foreground">
          Revenue & Orders
        </h1>
        <p className="text-sm text-muted-foreground">
          Track paid invoices, subscription mix, and recent orders across the IP-TV
          store.
        </p>
      </div>

      <div className="grid gap-4 md:grid-cols-2 lg:grid-cols-4">
        <Card className={cardGradient}>
          <CardHeader>
            <CardTitle className="text-xs uppercase tracking-[0.4em] text-muted-foreground">
              Total revenue
            </CardTitle>
          </CardHeader>
          <CardContent>
            <p className="text-3xl font-semibold">
              {data.totals.revenueDisplay}
            </p>
            <p className="text-xs text-muted-foreground">
              All-time paid invoices
            </p>
          </CardContent>
        </Card>
        <Card className={cardGradient}>
          <CardHeader>
            <CardTitle className="text-xs uppercase tracking-[0.4em] text-muted-foreground">
              Paid invoices
            </CardTitle>
          </CardHeader>
          <CardContent>
            <p className="text-3xl font-semibold">
              {data.totals.paidInvoices}
            </p>
            <p className="text-xs text-muted-foreground">
              Completed Stripe payments
            </p>
          </CardContent>
        </Card>
        <Card className={cardGradient}>
          <CardHeader>
            <CardTitle className="text-xs uppercase tracking-[0.4em] text-muted-foreground">
              Active devices
            </CardTitle>
          </CardHeader>
          <CardContent>
            <p className="text-3xl font-semibold">
              {data.totals.activeSubscriptions}
            </p>
            <p className="text-xs text-muted-foreground">
              Provisioned via Strong 8K
            </p>
          </CardContent>
        </Card>
        <Card className={cardGradient}>
          <CardHeader>
            <CardTitle className="text-xs uppercase tracking-[0.4em] text-muted-foreground">
              Pending provisioning
            </CardTitle>
          </CardHeader>
          <CardContent>
            <p className="text-3xl font-semibold">
              {data.totals.pendingProvisioning}
            </p>
            <p className="text-xs text-muted-foreground">
              Waiting for device creation
            </p>
          </CardContent>
        </Card>
      </div>

      <div className="grid gap-4 lg:grid-cols-3">
        <Card className={`lg:col-span-2 ${cardGradient}`}>
          <CardHeader className="flex flex-col gap-1 sm:flex-row sm:items-center sm:justify-between">
            <div>
              <CardTitle className="text-base font-semibold">
                Revenue trend
              </CardTitle>
              <p className="text-sm text-muted-foreground">
                Rolling seven-day paid revenue totals.
              </p>
            </div>
            <Badge variant="outline" className="bg-primary/10 text-primary">
              Avg order {currencyFormatter.format(data.totals.averageOrder)}
            </Badge>
          </CardHeader>
          <CardContent className="h-[300px]">
            <RevenueTrendChart data={trendSeries} />
          </CardContent>
        </Card>
        <Card className={cardGradient}>
          <CardHeader>
            <CardTitle className="text-base font-semibold">
              Plan mix
            </CardTitle>
            <p className="text-sm text-muted-foreground">
              Revenue contribution by plan tier.
            </p>
          </CardHeader>
          <CardContent className="h-[300px]">
            <PlanMixChart data={planSeries} />
          </CardContent>
        </Card>
      </div>

      <Card className={cardGradient}>
        <CardHeader>
          <CardTitle className="text-base font-semibold">
            Latest orders
          </CardTitle>
          <p className="text-sm text-muted-foreground">
            Paid and pending orders with provisioning status.
          </p>
        </CardHeader>
        <CardContent className="space-y-4">
          {data.orders.map((order) => (
            <div
              key={order.id}
              className="flex flex-col gap-2 rounded-xl border border-border/60 p-4 sm:flex-row sm:items-center sm:justify-between"
            >
              <div>
                <p className="text-sm font-semibold text-foreground">
                  #{order.shortId}
                </p>
                <p className="text-xs text-muted-foreground">
                  {order.customer} • {order.plan}
                </p>
                <p className="text-xs text-muted-foreground">
                  {new Date(order.createdAt).toLocaleString()}
                </p>
              </div>
              <div className="text-right">
                <p className="text-sm font-semibold text-foreground">
                  {currencyFormatter.format(order.amount)}
                </p>
                <Badge
                  variant="outline"
                  className="mt-1 capitalize"
                >
                  {order.status}
                </Badge>
              </div>
            </div>
          ))}
        </CardContent>
      </Card>
    </section>
  );
}
