"use client";

import type { ReactNode } from "react";
import clsx from "clsx";

import "@/marketing/styles/global.scss";
import styles from "@/marketing/styles/layout.module.scss";
import { Header, Footer } from "@/marketing/components/common";

export default function UserLayout({ children }: { children: ReactNode }) {
  return (
    <div className={clsx(styles.root, "min-h-screen bg-[#050010] text-white flex flex-col overflow-x-hidden")}>
      <Header className={styles.header} />
      <div className="flex-1 bg-gradient-to-b from-[#070016] via-[#050012] to-[#020008]">
        <div className="relative mx-auto flex w-full max-w-5xl flex-col items-center px-6 pt-28 pb-12 text-center">
          <div className="pointer-events-none absolute -top-20 h-72 w-72 rounded-full bg-[#7c3aed]/40 blur-[140px]" />
          <p className="text-xs font-semibold uppercase tracking-[0.4em] text-white/60">Client Portal</p>
          <h1 className="mt-3 font-manrope text-4xl font-bold text-white md:text-5xl">
            Your IPTV control room
          </h1>
          <p className="mt-4 max-w-2xl text-base text-white/70">
            Monitor trials, invoices, and subscriptions with the same polished experience as our marketing site.
          </p>
        </div>
        <main className="relative z-10 mx-auto w-full max-w-6xl px-6 pb-24">{children}</main>
      </div>
      <Footer className={styles.footer} />
    </div>
  );
}
