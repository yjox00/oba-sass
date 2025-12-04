import type { Metadata } from "next";
import MarketingHome from "@/marketing/sections/home/page";

export const metadata: Metadata = {
  title: "Obalytics SEO Platform",
  description:
    "Run technical audits, uncover keyword opportunities, and track performance with the Obalytics SEO intelligence platform.",
};

export default function Page() {
  return <MarketingHome />;
}
