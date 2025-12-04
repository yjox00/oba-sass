"use client";

import type { ReactNode } from "react";
import { useRouter } from "next/navigation";
import { useState } from "react";
import { motion } from "framer-motion";
import { Search, Bell } from "lucide-react";
import { ThemeToggle } from "@/components/theme-toggle";
import { Input } from "@/components/ui/input";
import { Button } from "@/components/ui/button";
import { Avatar, AvatarFallback } from "@/components/ui/avatar";
import {
  DropdownMenu,
  DropdownMenuContent,
  DropdownMenuItem,
  DropdownMenuTrigger,
} from "@/components/ui/dropdown-menu";

export default function Header({ title, actions }: { title?: ReactNode; actions?: ReactNode }) {
  const router = useRouter();
  const [signingOut, setSigningOut] = useState(false);

  const handleSignOut = async () => {
    if (signingOut) return;
    try {
      setSigningOut(true);
      await fetch("/api/admin/login", {
        method: "DELETE",
        credentials: "include",
      });
      if (typeof document !== "undefined") {
        document.cookie = "admin_session=; expires=Thu, 01 Jan 1970 00:00:00 GMT; path=/;";
      }
    } catch (error) {
      console.error("[Header] Failed to sign out", error);
    } finally {
      router.push("/admin/login");
      router.refresh();
      setSigningOut(false);
    }
  };

  return (
    <motion.header
      initial={{ opacity: 0, y: -10 }}
      animate={{ opacity: 1, y: 0 }}
      transition={{ duration: 0.2 }}
      className="sticky top-0 z-20 border-b border-border/60 bg-[hsl(var(--bg-elevated))]/95 text-foreground backdrop-blur-xl"
    >
      <div className="mx-auto flex w-full max-w-[1400px] items-center justify-between px-6 py-3">
        <div>
          <p className="text-xs uppercase tracking-[0.4em] text-muted-foreground">SassAI Admin</p>
          <h1 className="text-xl font-manrope font-semibold">{title ?? "Dashboard"}</h1>
        </div>

        <div className="flex items-center gap-3">
          <div className="relative hidden w-72 md:block">
            <Search className="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-muted-foreground" />
            <Input
              placeholder="Search anything..."
              className="w-full rounded-full border border-border/60 bg-transparent pl-10"
            />
          </div>
          {actions}
          <Button
            variant="ghost"
            size="icon"
            className="rounded-full border border-border/60 bg-transparent transition hover:-translate-y-0.5 hover:bg-white/40"
          >
            <Bell className="h-4 w-4" />
          </Button>
          <ThemeToggle />
          <DropdownMenu>
            <DropdownMenuTrigger asChild>
              <Button variant="ghost" className="rounded-full p-0">
                <Avatar className="h-9 w-9 border border-border/60">
                  <AvatarFallback>SA</AvatarFallback>
                </Avatar>
              </Button>
            </DropdownMenuTrigger>
            <DropdownMenuContent
              align="end"
              className="z-50 min-w-[220px] rounded-xl border border-[hsl(var(--border))] bg-[hsl(var(--surface-1))] p-1 shadow-xl animate-in fade-in-0 slide-in-from-top-2"
            >
              <DropdownMenuItem className="font-medium">View profile</DropdownMenuItem>
              <DropdownMenuItem>Account settings</DropdownMenuItem>
              <DropdownMenuItem>Billing</DropdownMenuItem>
              <DropdownMenuItem
                className="text-destructive focus:text-destructive"
                onSelect={(event) => {
                  event.preventDefault();
                  handleSignOut();
                }}
              >
                {signingOut ? "Signing out..." : "Sign out"}
              </DropdownMenuItem>
            </DropdownMenuContent>
          </DropdownMenu>
        </div>
      </div>
    </motion.header>
  );
}