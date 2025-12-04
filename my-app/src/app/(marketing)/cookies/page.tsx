import type { Metadata } from "next";
import styles from "@/marketing/styles/legal.module.scss";

export const metadata: Metadata = {
  title: "Cookie Policy | Obalytics",
  description: "Understand how Obalytics uses cookies and local storage to deliver a secure product experience.",
};

const sections = [
  {
    title: "1. What are cookies?",
    paragraphs: [
      "Cookies are small text files stored on your device to help us remember your preferences, keep you signed in, and measure product performance.",
    ],
  },
  {
    title: "2. Essential cookies",
    paragraphs: [
      "These cookies are required for sign-in, session management, and workspace security. Disabling them will break critical functionality.",
    ],
    list: [
      "Authentication tokens that keep you logged in between page loads",
      "Load-balancer cookies that route traffic to healthy nodes",
      "Security cookies that detect unusual login behavior",
    ],
  },
  {
    title: "3. Analytics cookies",
    paragraphs: [
      "We use first-party analytics cookies to understand how features perform, which surfaces are popular, and where friction appears. All metrics are aggregated and anonymized.",
    ],
  },
  {
    title: "4. Managing cookies",
    paragraphs: [
      "You can adjust cookie preferences from your browser settings. Most browsers allow you to block third-party cookies entirely, clear storage, or prompt before saving new data.",
      "Workspace administrators may request a cookie-free compliance mode that disables analytics cookies for all users in the organization.",
    ],
  },
  {
    title: "5. Contact",
    paragraphs: [
      "If you have questions about cookies or local storage, email privacy@obalytics.com.",
    ],
  },
];

export default function CookiesPage() {
  return (
    <div className={styles.root}>
      <div className={styles.hero}>
        <h1 className={styles.title}>Cookie Policy</h1>
        <p className={styles.subtitle}>
          This page outlines how we use cookies, local storage, and similar technologies to operate the Obalytics
          platform.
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
