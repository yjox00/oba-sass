"use client";

import Link from "next/link";
import { usePathname } from "next/navigation";
import {
  LayoutDashboard,
  Store,
  Users,
  Settings,
  PlaySquare,
  Repeat,
  FileText,
  CreditCard,
  Link2,
  Mail,
  ShieldCheck,
  BarChart4,
  Ticket,
} from "lucide-react";
import { motion } from "framer-motion";

const navItems = [
  { href: "/admin", label: "Dashboard", icon: LayoutDashboard, desc: "Overview" },
  { href: "/admin/customers", label: "Customers", icon: Users, desc: "Accounts" },
  { href: "/admin/trials", label: "Trials", icon: PlaySquare, desc: "Requests" },
  { href: "/admin/subscriptions", label: "Subscriptions", icon: Repeat, desc: "Plans" },
  { href: "/admin/stores", label: "Stores", icon: Store, desc: "Multi-store" },
  { href: "/admin/invoices", label: "Invoices", icon: FileText, desc: "Billing docs" },
  { href: "/admin/payments", label: "Payments", icon: CreditCard, desc: "Checkouts" },
  { href: "/admin/iptv", label: "IPTV Providers", icon: Link2, desc: "Strong 8K" },
  { href: "/admin/email", label: "Email & Alerts", icon: Mail, desc: "SMTP/Push" },
  { href: "/admin/abuse", label: "Abuse", icon: ShieldCheck, desc: "Compliance" },
  { href: "/admin/analytics", label: "Analytics", icon: BarChart4, desc: "MRR/Churn" },
  { href: "/admin/tickets", label: "Tickets", icon: Ticket, desc: "Support" },
  { href: "/admin/settings", label: "Settings", icon: Settings, desc: "Integrations" },
];

export default function Sidebar() {
  const pathname = usePathname();

  return (
    <aside className="fixed left-0 top-0 z-30 hidden h-full w-[270px] flex-col border-r border-[hsl(var(--sidebar-border))]/60 bg-gradient-to-b from-[hsl(var(--sidebar))] to-[hsl(var(--sidebar))]/90 px-4 py-6 text-[hsl(var(--sidebar-foreground))] shadow-2xl/50 lg:flex">
      <div className="px-3 pb-6">
        <div className="text-xl font-manrope font-bold tracking-tight">SassAI IPTV</div>
        <div className="text-xs uppercase tracking-[0.3em] text-[hsl(var(--sidebar-foreground))]/70">
          Admin Console
        </div>
      </div>

      <nav className="space-y-1">
        {navItems.map((item) => {
          const Icon = item.icon;
          const isActive =
            pathname === item.href || (pathname?.startsWith(item.href) && item.href !== "/admin");
          return (
            <Link key={item.href} href={item.href} className="relative block">
              <div className="relative flex items-center gap-3 rounded-2xl px-3 py-2 text-sm font-medium text-[hsl(var(--sidebar-foreground))]/80 transition-colors hover:text-white">
                {isActive && (
                  <motion.span
                    layoutId="sidebar-active"
                    transition={{ type: "spring", stiffness: 500, damping: 40 }}
                    className="absolute inset-0 rounded-2xl bg-white/10 shadow-[0_10px_40px_rgba(0,0,0,0.25)]"
                  />
                )}
                <Icon className="relative z-10 h-4 w-4" />
                <span className="relative z-10 flex flex-col leading-tight">
                  <span>{item.label}</span>
                  {item.desc && (
                    <span className="text-[11px] text-[hsl(var(--sidebar-foreground))]/60">{item.desc}</span>
                  )}
                </span>
              </div>
            </Link>
          );
        })}
      </nav>

      <div className="mt-auto rounded-2xl border border-white/10 bg-white/5 p-4 text-sm text-white/80">
        <p className="text-xs uppercase tracking-[0.2em] text-white/50">Status</p>
        <p className="font-semibold">All systems operational</p>
      </div>
    </aside>
  );
}
