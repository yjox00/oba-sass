import Link from "next/link";
import styles from "../feature.module.scss";

export default function KeywordIntelligencePage() {
  return (
    <div className={styles.root}>
      <div className={styles.card}>
        <span className={styles.badge}>Keyword Intelligence</span>
        <h1 className={styles.title}>Turn billions of queries into intent-driven roadmaps.</h1>
        <p className={styles.body}>
          Cluster keywords by entity, intent, or SERP volatility, then export briefs complete with competitor benchmarks.
          Our models monitor real-time SERP changes so you always know where to invest content resources.
        </p>
        <ul className={styles.list}>
          <li>AI clustering with filters for product, informational, and transactional terms.</li>
          <li>Brief generator that includes entity recommendations and headings.</li>
          <li>Rank tracking with anomaly detection for every cluster.</li>
        </ul>
        <p className={styles.body}>
          Ready to explore your keyword universe? <Link href="/login">Log in to continue →</Link>
        </p>
      </div>
    </div>
  );
}
