import type { Metadata } from "next";
import styles from "@/marketing/styles/legal.module.scss";

export const metadata: Metadata = {
  title: "Privacy Policy | Obalytics",
  description: "Learn how Obalytics collects, uses, and protects your data across our SEO intelligence platform.",
};

const sections: {
  title: string;
  paragraphs: string[];
  list?: string[];
}[] = [
  {
    title: "1. Data we collect",
    paragraphs: [
      "We only gather the information required to operate the Obalytics platform and deliver support. That includes account profile data (name, business email, role), workspace configuration data (domains, integrations, scheduling preferences), and platform telemetry such as crawl diagnostics or anonymized usage metrics.",
      "When you connect third-party services such as Google Search Console or Google Analytics, we store encrypted tokens so Obalytics can ingest your data on a recurring schedule. We never sell, rent, or mine your data for any unrelated purpose.",
    ],
    list: [
      "Account information submitted by you or your administrator",
      "Billing information processed through Stripe or PayPal",
      "SEO data ingested from connected platforms, stored only as long as needed",
      "Support conversations and audit logs to troubleshoot issues",
    ],
  },
  {
    title: "2. How we use your information",
    paragraphs: [
      "Your data powers the auditing, forecasting, and collaboration features inside Obalytics. We use it to authenticate you, provision features, generate AI-driven insights, and send product announcements that are relevant to your role. Aggregated, non-identifiable metrics help our product team prioritize improvements and maintain platform reliability.",
      "We rely on a small number of sub-processors (managed hosting providers, observability tools, and secure customer support platforms). Each vendor is vetted for security, data residency, and privacy compliance.",
    ],
  },
  {
    title: "3. Retention and deletion",
    paragraphs: [
      "Workspace data lives on EU and US clusters depending on your region. Backups are encrypted at rest and pruned on a rolling 35-day schedule. If you cancel your subscription, you may request a full export before deletion. We erase customer content within 30 days of termination, except where retention is legally required.",
    ],
  },
  {
    title: "4. Your rights",
    paragraphs: [
      "You may access, correct, or delete your personal information at any time from within your account settings or by contacting privacy@obalytics.com. If your organization manages your workspace, please reach out to your administrator first so we can coordinate the request.",
    ],
  },
  {
    title: "5. Contact",
    paragraphs: [
      "Questions about this policy? Email privacy@obalytics.com or write to Obalytics, 45 Floral Street, London WC2E 9DA, United Kingdom.",
    ],
  },
];

export default function PrivacyPage() {
  return (
    <div className={styles.root}>
      <div className={styles.hero}>
        <h1 className={styles.title}>Privacy Policy</h1>
        <p className={styles.subtitle}>
          Transparency is built into every workflow we ship. This document explains how we safeguard the data that powers
          your SEO program.
        </p>
      </div>

      <div className={styles.card}>
        {sections.map((section) => (
          <section key={section.title}>
            <h2 className={styles.sectionTitle}>{section.title}</h2>
            {section.paragraphs.map((text, index) => (
              <p key={index} className={styles.paragraph}>
                {text}
              </p>
            ))}
            {section.list ? (
              <ul className={styles.list}>
                {section.list.map((item) => (
                  <li key={item}>{item}</li>
                ))}
              </ul>
            ) : null}
          </section>
        ))}
      </div>

      <p className={styles.updated}>Last updated: 3 March 2026</p>
    </div>
  );
}
