"use client";

import type { ReactNode } from "react";
import { Inter } from "next/font/google";
import clsx from "clsx";
import { ToastContainer } from "react-toastify";

import { Header, Footer, BackToTopButton } from "@/marketing/components/common";
import "@/marketing/styles/global.scss";
import styles from "@/marketing/styles/layout.module.scss";
import "react-toastify/dist/ReactToastify.css";

const inter = Inter({
  subsets: ["latin"],
  display: "swap",
  variable: "--font-inter",
});

export default function MarketingLayout({ children }: { children: ReactNode }) {
  return (
    <div className={clsx(styles.root, inter.variable)}>
      <Header className={styles.header} />
      <main className={styles.content}>{children}</main>
      <Footer className={styles.footer} />
      <BackToTopButton />
      <ToastContainer
        position="bottom-center"
        theme="dark"
        closeOnClick
        newestOnTop
        pauseOnFocusLoss={false}
      />
    </div>
  );
}
