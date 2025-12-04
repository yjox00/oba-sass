"use client";

import { useMemo } from "react";
import { Card, CardHeader, CardTitle, CardContent } from "@/components/ui/card";
import { Badge } from "@/components/ui/badge";
import {
  Table,
  TableBody,
  TableCell,
  TableHead,
  TableHeader,
  TableRow,
} from "@/components/ui/table";

export type StoreAnalyticsRow = {
  id: string;
  name: string;
  domain: string;
  revenue: number;
  newSubscriptions: number;
  activeSubscriptions: number;
  trialRequests: number;
  pendingTrials: number;
};

export function StoreAnalyticsBoard({
  stores,
  rangeLabel,
}: {
  stores: StoreAnalyticsRow[];
  rangeLabel: string;
}) {
  const currencyFormatter = useMemo(
    () =>
      new Intl.NumberFormat("en-US", {
        style: "currency",
        currency: "USD",
        minimumFractionDigits: 2,
      }),
    [],
  );

  const totals = useMemo(() => {
    return stores.reduce(
      (acc, store) => {
        acc.revenue += store.revenue || 0;
        acc.newSubscriptions += store.newSubscriptions || 0;
        acc.trialRequests += store.trialRequests || 0;
        acc.activeSubscriptions += store.activeSubscriptions || 0;
        acc.pendingTrials += store.pendingTrials || 0;
        return acc;
      },
      { revenue: 0, newSubscriptions: 0, trialRequests: 0, activeSubscriptions: 0, pendingTrials: 0 },
    );
  }, [stores]);

  const orderedStores = useMemo(() => {
    return [...stores].sort((a, b) => (b.revenue || 0) - (a.revenue || 0));
  }, [stores]);

  return (
    <Card className="border border-border/70 bg-card/95">
      <CardHeader className="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
        <div className="space-y-1">
          <CardTitle className="text-base font-semibold text-foreground">
            Store revenue & lifecycle
          </CardTitle>
          <p className="text-xs text-muted-foreground">
            Showing {rangeLabel} totals per connected WordPress store.
          </p>
        </div>
      </CardHeader>
      <CardContent className="space-y-6">
        <div className="grid gap-4 md:grid-cols-3">
          <div className="rounded-2xl border border-border/60 bg-muted/30 p-4">
            <p className="text-xs uppercase tracking-[0.45em] text-muted-foreground">Revenue</p>
            <p className="text-3xl font-semibold tracking-tight text-foreground">
              {currencyFormatter.format(totals.revenue)}
            </p>
            <p className="text-xs text-muted-foreground">{rangeLabel}</p>
          </div>
          <div className="rounded-2xl border border-border/60 bg-muted/30 p-4">
            <p className="text-xs uppercase tracking-[0.45em] text-muted-foreground">New subscriptions</p>
            <p className="text-3xl font-semibold tracking-tight text-foreground">
              {totals.newSubscriptions}
            </p>
            <p className="text-xs text-muted-foreground">
              {totals.activeSubscriptions} active across stores
            </p>
          </div>
          <div className="rounded-2xl border border-border/60 bg-muted/30 p-4">
            <p className="text-xs uppercase tracking-[0.45em] text-muted-foreground">Trial requests</p>
            <p className="text-3xl font-semibold tracking-tight text-foreground">
              {totals.trialRequests}
            </p>
            <p className="text-xs text-muted-foreground">{totals.pendingTrials} pending follow-up</p>
          </div>
        </div>

        <div className="rounded-xl border border-border/70 overflow-x-auto">
          <Table>
            <TableHeader>
              <TableRow>
                <TableHead>Store</TableHead>
                <TableHead>Revenue</TableHead>
                <TableHead>Subscriptions</TableHead>
                <TableHead>Trials</TableHead>
              </TableRow>
            </TableHeader>
            <TableBody>
              {orderedStores.length === 0 && (
                <TableRow>
                  <TableCell colSpan={4} className="text-center text-sm text-muted-foreground">
                    No store activity recorded in this range.
                  </TableCell>
                </TableRow>
              )}
              {orderedStores.map((store) => (
                <TableRow key={store.id}>
                  <TableCell>
                    <div className="font-semibold">{store.name}</div>
                    {store.domain && (
                      <div className="text-xs text-muted-foreground">{store.domain}</div>
                    )}
                  </TableCell>
                  <TableCell className="text-sm font-semibold">
                    {currencyFormatter.format(store.revenue || 0)}
                  </TableCell>
                  <TableCell className="space-y-1 text-sm">
                    <div className="font-semibold">
                      +{store.newSubscriptions || 0} new
                    </div>
                    <Badge variant="outline" className="text-xs">
                      {store.activeSubscriptions || 0} active
                    </Badge>
                  </TableCell>
                  <TableCell className="space-y-1 text-sm">
                    <div className="font-semibold">
                      +{store.trialRequests || 0} requests
                    </div>
                    <Badge variant="outline" className="text-xs capitalize">
                      {store.pendingTrials || 0} pending
                    </Badge>
                  </TableCell>
                </TableRow>
              ))}
            </TableBody>
          </Table>
        </div>
      </CardContent>
    </Card>
  );
}
