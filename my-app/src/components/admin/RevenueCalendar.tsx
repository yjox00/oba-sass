"use client";

import { useMemo, useState } from "react";
import { Badge } from "@/components/ui/badge";
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card";
import { Button } from "@/components/ui/button";

type DayDatum = { date: string; total: number };
const weekdayLabels = ["Sun", "Mon", "Tue", "Wed", "Thu", "Fri", "Sat"];
const quickRanges: { label: string; value: "7d" | "30d" | "all" }[] = [
  { label: "7 days", value: "7d" },
  { label: "30 days", value: "30d" },
  { label: "6 weeks", value: "all" },
];

function chunk(days: DayDatum[]) {
  const weeks: DayDatum[][] = [];
  for (let i = 0; i < days.length; i += 7) {
    weeks.push(days.slice(i, i + 7));
  }
  return weeks;
}

export function RevenueCalendar({
  days,
  currencyCode = "USD",
}: {
  days: DayDatum[];
  currencyCode?: string;
}) {
  const currencyFormatter = useMemo(
    () =>
      new Intl.NumberFormat("en-US", {
        style: "currency",
        currency: currencyCode,
      }),
    [currencyCode],
  );
  const [mode, setMode] = useState<"7d" | "30d" | "all" | "custom">("7d");
  const [customStart, setCustomStart] = useState(() =>
    days.length ? days[Math.max(0, days.length - 7)].date : "",
  );
  const [customEnd, setCustomEnd] = useState(() => (days.length ? days[days.length - 1].date : ""));

  const filteredDays = useMemo(() => {
    if (!days.length) return [];
    if (mode === "7d") return days.slice(-7);
    if (mode === "30d") return days.slice(-30);
    if (mode === "all") return days;
    if (customStart && customEnd) {
      const start = new Date(customStart);
      const end = new Date(customEnd);
      if (start > end) return [];
      return days.filter((day) => {
        const current = new Date(day.date);
        return current >= start && current <= end;
      });
    }
    return days;
  }, [days, mode, customStart, customEnd]);

  const weeks = chunk(filteredDays);
  const maxValue = Math.max(...filteredDays.map((day) => day.total), 0) || 1;

  const calendarRange =
    filteredDays.length > 0
      ? `${new Date(filteredDays[0].date).toLocaleDateString()} – ${new Date(
          filteredDays[filteredDays.length - 1].date,
        ).toLocaleDateString()}`
      : "No revenue yet";

  const heatClass = (value: number) => {
    if (value <= 0) return "bg-muted/60 border-border/60";
    const ratio = value / maxValue;
    if (ratio > 0.75) return "bg-emerald-500/80 border-emerald-400/50 text-white";
    if (ratio > 0.5) return "bg-emerald-400/80 border-emerald-300/50 text-white";
    if (ratio > 0.25) return "bg-emerald-300/70 border-emerald-300/40 text-emerald-950";
    return "bg-emerald-200/70 border-emerald-200/60 text-emerald-900";
  };

  return (
    <Card className="border border-border/50 bg-[radial-gradient(circle_at_top,_rgba(99,102,241,0.12),_transparent_65%),_linear-gradient(135deg,_rgba(249,250,255,0.95),_rgba(241,243,255,0.92))] text-slate-900 dark:border-border/40 dark:bg-[radial-gradient(circle_at_top,_rgba(99,102,241,0.18),_transparent_65%),_linear-gradient(135deg,_rgba(12,15,28,0.95),_rgba(6,8,18,0.95))] dark:text-white">
      <CardHeader className="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
        <div>
          <CardTitle className="text-base font-semibold text-foreground">Revenue calendar</CardTitle>
          <p className="text-xs text-muted-foreground">Heatmap of paid invoices</p>
        </div>
        <Badge variant="outline" className="bg-primary/5 text-primary">
          {calendarRange}
        </Badge>
      </CardHeader>
      <CardContent className="space-y-4">
        <div className="flex flex-wrap gap-2">
          {quickRanges.map((range) => (
            <Button
              key={range.value}
              variant={mode === range.value ? "default" : "outline"}
              size="sm"
              onClick={() => setMode(range.value)}
            >
              {range.label}
            </Button>
          ))}
          <Button
            variant={mode === "custom" ? "default" : "outline"}
            size="sm"
            onClick={() => setMode("custom")}
          >
            Custom
          </Button>
          {mode === "custom" && (
            <div className="flex flex-wrap items-center gap-2 text-xs text-muted-foreground">
              <input
                type="date"
                value={customStart}
                onChange={(event) => setCustomStart(event.target.value)}
                className="rounded-md border border-border bg-background px-2 py-[3px] text-foreground"
              />
              <span>to</span>
              <input
                type="date"
                value={customEnd}
                onChange={(event) => setCustomEnd(event.target.value)}
                className="rounded-md border border-border bg-background px-2 py-[3px] text-foreground"
              />
            </div>
          )}
        </div>

        {filteredDays.length === 0 ? (
          <p className="text-sm text-muted-foreground">
            No payments in this range. Once invoices are completed, this heatmap will light up.
          </p>
        ) : (
          <div className="flex gap-4 overflow-x-auto">
            <div className="flex flex-col gap-1 text-[11px] text-muted-foreground">
              {weekdayLabels.map((day) => (
                <span key={day}>{day.slice(0, 1)}</span>
              ))}
            </div>
            <div className="flex gap-1">
              {weeks.map((week, weekIndex) => (
                <div key={`week-${weekIndex}`} className="flex flex-col gap-1">
                  {week.map((day) => (
                    <div
                      key={day.date}
                      className={`h-6 w-6 rounded-md border text-[10px] font-semibold ${heatClass(day.total)}`}
                      title={`${new Date(day.date).toLocaleDateString(undefined, {
                        month: "short",
                        day: "numeric",
                      })} - ${currencyFormatter.format(day.total)}`}
                    />
                  ))}
                </div>
              ))}
            </div>
          </div>
        )}

        <div className="flex items-center gap-2 text-xs text-muted-foreground">
          <span>Less</span>
          <div className="flex gap-1">
            {[0, 0.25, 0.5, 0.75, 1].map((ratio) => (
              <div key={ratio} className={`h-3 w-6 rounded-sm border ${heatClass(maxValue * ratio)}`} />
            ))}
          </div>
          <span>More</span>
        </div>
      </CardContent>
    </Card>
  );
}
