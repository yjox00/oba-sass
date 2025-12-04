import Link from "next/link";
import styles from "./docs.module.scss";
import { docTopics } from "./topics";

export default function DocsPage() {
  return (
    <div className={styles.root}>
      <div className={styles.hero}>
        <h1 className={styles.title}>Obalytics documentation</h1>
        <p className={styles.subtitle}>
          Guides maintained by our product and success teams. Looking for help? <Link href="/login">Log in to open a support
          ticket.</Link>
        </p>
      </div>

      <div className={styles.layout}>
        <aside className={styles.sidebar}>
          {docTopics.map((topic) => (
            <a key={topic.slug} href={`#${topic.slug}`} className={styles.sidebarLink}>
              {topic.title}
            </a>
          ))}
        </aside>

        <div className={styles.content}>
          {docTopics.map((topic) => (
            <section key={topic.slug} id={topic.slug} className={styles.topicSection}>
              <div className={styles.topicHeader}>
                <h2 className={styles.topicTitle}>{topic.title}</h2>
                <p className={styles.topicDescription}>{topic.description}</p>
              </div>
              {topic.sections.map((section) => (
                <div key={section.heading}>
                  <h3 className={styles.sectionTitle}>{section.heading}</h3>
                  <p className={styles.sectionBody}>{section.body}</p>
                </div>
              ))}
            </section>
          ))}
        </div>
      </div>
    </div>
  );
}
