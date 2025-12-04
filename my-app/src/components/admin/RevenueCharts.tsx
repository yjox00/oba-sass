"use client";

import { useId } from "react";
import {
  AreaChart,
  Area,
  ResponsiveContainer,
  XAxis,
  YAxis,
  CartesianGrid,
  Tooltip,
  BarChart,
  Bar,
  PieChart,
  Pie,
  Cell,
} from "recharts";

type TrendPoint = {
  label: string;
  total: number;
};

type PlanPoint = {
  name: string;
  revenue: number;
};

type CountPoint = { label: string; value: number };
type PaymentPoint = { name: string; amount: number; count: number };

const currencyFormatter = new Intl.NumberFormat("en-US", {
  style: "currency",
  currency: "USD",
});
const numberFormatter = new Intl.NumberFormat("en-US");

export function RevenueTrendChart({ data }: { data: TrendPoint[] }) {
  return (
    <ResponsiveContainer width="100%" height={260}>
      <AreaChart data={data} margin={{ top: 10, right: 20, left: 0, bottom: 0 }}>
        <defs>
          <linearGradient id="revenueArea" x1="0" y1="0" x2="0" y2="1">
            <stop offset="5%" stopColor="#7c3aed" stopOpacity={0.4} />
            <stop offset="95%" stopColor="#7c3aed" stopOpacity={0} />
          </linearGradient>
        </defs>
        <CartesianGrid strokeDasharray="3 3" stroke="rgba(148,163,184,0.2)" />
        <XAxis dataKey="label" stroke="rgba(148,163,184,0.9)" />
        <YAxis stroke="rgba(148,163,184,0.9)" />
        <Tooltip
          formatter={(value: number) => currencyFormatter.format(value)}
          contentStyle={{
            background: "#0f172a",
            borderRadius: "12px",
            border: "1px solid rgba(148,163,184,0.4)",
            color: "#f8fafc",
          }}
        />
        <Area
          type="monotone"
          dataKey="total"
          stroke="#7c3aed"
          strokeWidth={3}
          fill="url(#revenueArea)"
        />
      </AreaChart>
    </ResponsiveContainer>
  );
}

export function PlanMixChart({ data }: { data: PlanPoint[] }) {
  return (
    <ResponsiveContainer width="100%" height={260}>
      <BarChart data={data} margin={{ top: 10, right: 20, left: 0, bottom: 0 }}>
        <CartesianGrid strokeDasharray="3 3" stroke="rgba(148,163,184,0.2)" />
        <XAxis dataKey="name" stroke="rgba(148,163,184,0.9)" />
        <YAxis stroke="rgba(148,163,184,0.9)" />
        <Tooltip
          formatter={(value: number) => currencyFormatter.format(value)}
          contentStyle={{
            background: "#0f172a",
            borderRadius: "12px",
            border: "1px solid rgba(148,163,184,0.4)",
            color: "#f8fafc",
          }}
        />
        <Bar dataKey="revenue" fill="#38bdf8" radius={[6, 6, 0, 0]} />
      </BarChart>
    </ResponsiveContainer>
  );
}

export function CountTrendChart({
  data,
  color = "#22c55e",
}: {
  data: CountPoint[];
  color?: string;
}) {
  const gradientId = useId();
  return (
    <ResponsiveContainer width="100%" height={220}>
      <AreaChart data={data} margin={{ top: 10, right: 20, left: 0, bottom: 0 }}>
        <defs>
          <linearGradient id={gradientId} x1="0" y1="0" x2="0" y2="1">
            <stop offset="5%" stopColor={color} stopOpacity={0.3} />
            <stop offset="95%" stopColor={color} stopOpacity={0} />
          </linearGradient>
        </defs>
        <CartesianGrid strokeDasharray="3 3" stroke="rgba(148,163,184,0.2)" />
        <XAxis dataKey="label" stroke="rgba(148,163,184,0.9)" />
        <YAxis stroke="rgba(148,163,184,0.9)" allowDecimals={false} />
        <Tooltip
          formatter={(value: number) => numberFormatter.format(value)}
          contentStyle={{
            background: "#0f172a",
            borderRadius: "12px",
            border: "1px solid rgba(148,163,184,0.4)",
            color: "#f8fafc",
          }}
        />
        <Area
          type="monotone"
          dataKey="value"
          stroke={color}
          strokeWidth={3}
          fill={`url(#${gradientId})`}
        />
      </AreaChart>
    </ResponsiveContainer>
  );
}

const paymentColors = ["#6366f1", "#0ea5e9", "#f97316", "#22c55e", "#f472b6"];

export function PaymentBreakdownChart({ data }: { data: PaymentPoint[] }) {
  return (
    <ResponsiveContainer width="100%" height={220}>
      <PieChart>
        <Pie
          data={data}
          dataKey="amount"
          nameKey="name"
          innerRadius={60}
          outerRadius={90}
          paddingAngle={2}
        >
          {data.map((entry, index) => (
            <Cell key={entry.name} fill={paymentColors[index % paymentColors.length]} />
          ))}
        </Pie>
        <Tooltip
          formatter={(value: number, name: string, payload) => {
            const item = payload && payload.payload ? payload.payload : null;
            const count = item ? item.count : 0;
            return [`${currencyFormatter.format(value)} • ${count} payments`, name];
          }}
          contentStyle={{
            background: "#0f172a",
            borderRadius: "12px",
            border: "1px solid rgba(148,163,184,0.4)",
            color: "#f8fafc",
          }}
        />
        {total === 0 ? null : null}
      </PieChart>
    </ResponsiveContainer>
  );
}
