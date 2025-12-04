import Link from "next/link";
import styles from "../feature.module.scss";

export default function AutomationPage() {
  return (
    <div className={styles.root}>
      <div className={styles.card}>
        <span className={styles.badge}>Automation</span>
        <h1 className={styles.title}>Trigger alerts, sync data, and keep every stakeholder informed.</h1>
        <p className={styles.body}>
          Obalytics Automation connects your crawls, keyword intelligence, and dashboards to Slack, email, and custom
          webhooks. Build playbooks for drops, launches, and competitor moves without leaving the platform.
        </p>
        <ul className={styles.list}>
          <li>Visual workflow builder with branching logic.</li>
          <li>Webhook + API actions for BI tools and internal apps.</li>
          <li>Alert templates for traffic drops, new competitors, and ranking wins.</li>
        </ul>
        <p className={styles.body}>
          Automation features require a paid account.{" "}
          <Link href="/login">Log in to configure workflows →</Link>
        </p>
      </div>
    </div>
  );
}
