import type { Metadata } from "next";
import styles from "@/marketing/styles/legal.module.scss";

export const metadata: Metadata = {
  title: "Terms of Service | Obalytics",
  description: "Understand the rules that govern use of the Obalytics SEO intelligence platform.",
};

const sections = [
  {
    title: "1. Agreement overview",
    paragraphs: [
      "By creating an Obalytics workspace or using any of our products, you acknowledge that you are authorized to bind your organization to these terms. These terms govern access to the platform, APIs, documentation, and any related services.",
    ],
  },
  {
    title: "2. Acceptable use",
    paragraphs: [
      "You must only use Obalytics for lawful SEO monitoring, analysis, and collaboration. You may not resell the platform, attempt to reverse engineer proprietary models, or ingest content that infringes another party’s intellectual property.",
    ],
    list: [
      "Do not overload shared infrastructure or attempt to bypass rate limits.",
      "Store credentials securely and rotate them when staff changes occur.",
      "Notify us immediately if you suspect unauthorized account access.",
    ],
  },
  {
    title: "3. Subscription model",
    paragraphs: [
      "Plans are billed monthly or annually via Stripe or PayPal. Subscriptions renew automatically unless canceled before the renewal date. Downgrading may reduce features immediately, while upgrading unlocks new limits after payment is confirmed.",
    ],
  },
  {
    title: "4. Intellectual property",
    paragraphs: [
      "Obalytics retains all rights, title, and interest in the platform. You retain all rights to the data you load into your workspace. We only access customer data to deliver the service, prevent abuse, or provide support.",
    ],
  },
  {
    title: "5. Disclaimers and liability",
    paragraphs: [
      "The platform is provided as-is. While we strive for 99.9% uptime, we disclaim warranties for interruptions or third-party data changes. Our liability is limited to the fees paid for the current subscription term. Neither party is responsible for indirect or consequential damages.",
    ],
  },
  {
    title: "6. Governing law",
    paragraphs: [
      "These terms are governed by English law, and disputes will be handled in the courts of London, UK, unless both parties agree to binding arbitration.",
    ],
  },
];

export default function TermsPage() {
  return (
    <div className={styles.root}>
      <div className={styles.hero}>
        <h1 className={styles.title}>Terms of Service</h1>
        <p className={styles.subtitle}>
          These terms define the relationship between you and Obalytics when you use our SEO intelligence products,
          APIs, or services.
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
