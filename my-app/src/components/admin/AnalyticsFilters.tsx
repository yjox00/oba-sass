"use client";

import { useRouter } from "next/navigation";
import { useState } from "react";
import { cn } from "@/lib/utils";

export type AnalyticsFilterKey = "today" | "week" | "month" | "custom";

type PaymentFilter = "all" | "stripe" | "paypal";

type AnalyticsFiltersProps = {
  defaultRange: AnalyticsFilterKey;
  defaultFrom?: string;
  defaultTo?: string;
  defaultProcessor?: PaymentFilter;
  extraParams?: Record<string, string>;
};

const filterOptions: Array<{ value: AnalyticsFilterKey; label: string }> = [
  { value: "today", label: "1D" },
  { value: "week", label: "7D" },
  { value: "month", label: "30D" },
  { value: "custom", label: "Custom Range" },
];

const paymentOptions: Array<{ value: PaymentFilter; label: string }> = [
  { value: "all", label: "All payments" },
  { value: "stripe", label: "Stripe" },
  { value: "paypal", label: "PayPal" },
];

export function AnalyticsFilters({
  defaultRange,
  defaultFrom = "",
  defaultTo = "",
  defaultProcessor = "all",
  extraParams = {},
}: AnalyticsFiltersProps) {
  const router = useRouter();
  const [range, setRange] = useState<AnalyticsFilterKey>(defaultRange);
  const [from, setFrom] = useState(defaultFrom);
  const [to, setTo] = useState(defaultTo);
  const [processor, setProcessor] = useState<PaymentFilter>(defaultProcessor);
  const [error, setError] = useState<string | null>(null);

  const buildParams = (
    nextRange: AnalyticsFilterKey,
    nextFrom: string,
    nextTo: string,
    nextProcessor: PaymentFilter,
  ) => {
    const params = new URLSearchParams();
    params.set("range", nextRange);

    if (nextRange === "custom") {
      if (!nextFrom || !nextTo) {
        setError("Select start and end dates.");
        return null;
      }
      if (nextFrom > nextTo) {
        setError("Start date must be before end date.");
        return null;
      }
      params.set("from", nextFrom);
      params.set("to", nextTo);
      setError(null);
    } else {
      setError(null);
    }

    params.set("processor", nextProcessor);
    Object.entries(extraParams).forEach(([key, value]) => {
      if (value) params.set(key, value);
    });
    return params;
  };

  const updateRoute = (
    nextRange: AnalyticsFilterKey,
    nextFrom: string,
    nextTo: string,
    nextProcessor: PaymentFilter,
  ) => {
    const params = buildParams(nextRange, nextFrom, nextTo, nextProcessor);
    if (params) {
      router.replace(`/admin/analytics?${params.toString()}`);
    }
  };

  const handleRangeSelect = (value: AnalyticsFilterKey) => {
    setRange(value);
    if (value === "custom") {
      if (from && to) {
        updateRoute("custom", from, to, processor);
      }
    } else {
      setFrom("");
      setTo("");
      updateRoute(value, "", "", processor);
    }
  };

  const handleProcessorChange = (value: PaymentFilter) => {
    setProcessor(value);
    updateRoute(range, from, to, value);
  };

  const handleDateChange = (value: string, type: "from" | "to") => {
    if (type === "from") {
      setFrom(value);
      if (range === "custom" && value && to) {
        updateRoute("custom", value, to, processor);
      }
    } else {
      setTo(value);
      if (range === "custom" && from && value) {
        updateRoute("custom", from, value, processor);
      }
    }
  };

  return (
    <div className="flex w-full flex-wrap items-end gap-4 rounded-2xl border border-border/60 bg-card/90 p-4 shadow-lg shadow-black/5">
      <div className="flex flex-col gap-2 text-sm">
        <p className="text-xs font-semibold uppercase tracking-[0.3em] text-muted-foreground">Time period</p>
        <div className="flex flex-wrap gap-2">
          {filterOptions.map((option) => {
            const isActive = option.value === range;
            return (
              <button
                key={option.value}
                type="button"
                onClick={() => handleRangeSelect(option.value)}
                className={cn(
                  "rounded-full border px-4 py-2 text-sm font-semibold transition-colors",
                  isActive
                    ? "border-primary bg-primary text-primary-foreground shadow"
                    : "border-border/70 text-muted-foreground hover:border-primary hover:text-primary",
                )}
              >
                {option.label}
              </button>
            );
          })}
        </div>
      </div>

      <div className="flex min-w-[200px] flex-col gap-1 text-sm">
        <label className="text-xs font-semibold uppercase tracking-[0.3em] text-muted-foreground">
          Payment
        </label>
        <div className="relative">
          <select
            value={processor}
            onChange={(event) => handleProcessorChange(event.target.value as PaymentFilter)}
            className={cn(
              "w-full rounded-xl border border-border/70 bg-background/60 px-3 py-2 text-sm font-medium shadow-inner focus:border-primary focus:outline-none",
            )}
          >
            {paymentOptions.map((option) => (
              <option key={option.value} value={option.value}>
                {option.label}
              </option>
            ))}
          </select>
          <span className="pointer-events-none absolute inset-y-0 right-3 flex items-center text-muted-foreground">
            v
          </span>
        </div>
      </div>

      <div
        className={cn(
          "flex flex-1 flex-wrap gap-4 text-sm transition-all",
          range === "custom" ? "opacity-100" : "opacity-60",
        )}
      >
        <div className="flex min-w-[180px] flex-1 flex-col gap-1">
          <label className="text-xs font-semibold uppercase tracking-[0.3em] text-muted-foreground">From</label>
          <input
            type="date"
            value={from}
            onChange={(event) => handleDateChange(event.target.value, "from")}
            disabled={range !== "custom"}
            className="rounded-xl border border-border/70 bg-background/60 px-3 py-2 text-sm font-medium shadow-inner focus:border-primary focus:outline-none disabled:cursor-not-allowed disabled:opacity-70"
          />
        </div>
        <div className="flex min-w-[180px] flex-1 flex-col gap-1">
          <label className="text-xs font-semibold uppercase tracking-[0.3em] text-muted-foreground">To</label>
          <input
            type="date"
            value={to}
            onChange={(event) => handleDateChange(event.target.value, "to")}
            disabled={range !== "custom"}
            className="rounded-xl border border-border/70 bg-background/60 px-3 py-2 text-sm font-medium shadow-inner focus:border-primary focus:outline-none disabled:cursor-not-allowed disabled:opacity-70"
          />
        </div>
      </div>

      {error && <p className="w-full text-sm text-destructive">{error}</p>}
    </div>
  );
}
