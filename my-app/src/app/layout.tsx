import type { Metadata } from "next";
import "@fontsource-variable/inter";
import "@fontsource-variable/manrope";
import "./globals.css";
import { ThemeProvider } from "@/components/theme-provider";
import { Toaster } from "@/components/ui/sonner";
import { cn } from "@/lib/utils";

export const metadata: Metadata = {
  metadataBase: new URL("https://sassai.com"),
  title: {
    default: "Obalytics SEO Platform",
    template: "%s | Obalytics SEO",
  },
  description:
    "Obalytics is the AI-first SEO intelligence platform for audits, keyword research, and analytics.",
  keywords: [
    "SEO platform",
    "keyword research",
    "technical audits",
    "Obalytics",
    "search intelligence",
  ],
  openGraph: {
    title: "Obalytics SEO Platform",
    description:
      "Automate enterprise audits, keyword research, and performance reporting with Obalytics.",
    url: "https://sassai.com",
    siteName: "Obalytics",
    locale: "en_US",
    type: "website",
  },
  twitter: {
    card: "summary_large_image",
    title: "Obalytics SEO Platform",
    description:
      "AI-powered SEO intelligence with audits, keyword discovery, and analytics in one workspace.",
  },
  icons: {
    icon: "/logo.png",
    shortcut: "/logo.png",
    apple: "/logo.png",
  },
};

export default function RootLayout({
  children,
}: Readonly<{
  children: React.ReactNode;
}>) {
  return (
    <html lang="en" suppressHydrationWarning>
      <body className={cn("font-inter bg-background text-foreground antialiased")}>
        <ThemeProvider enableSystem defaultTheme="light">
          {children}
          <Toaster position="top-right" expand />
        </ThemeProvider>
      </body>
    </html>
  );
}
