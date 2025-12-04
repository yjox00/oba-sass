import styles from "./FAQ.module.scss";

const faqs = [
  {
    question: "Is Obalytics only for large SEO teams?",
    answer: "No. Solo consultants and boutique agencies can start on Starter or Growth and scale to larger tiers when they need more projects, crawls, or seats.",
  },
  {
    question: "Do you offer onboarding support?",
    answer: "Every plan includes guided onboarding, in-app tours, and access to our documentation. Growth and higher plans also receive a dedicated success manager.",
  },
  {
    question: "Can I import data from another SEO platform?",
    answer: "Yes. You can upload keyword lists, backlink exports, and site audit data, or connect via our APIs to sync historical metrics.",
  },
  {
    question: "What payment methods are supported?",
    answer: "We accept major credit cards for self-serve plans. Scale and Enterprise plans can also pay via ACH or invoice.",
  },
];

export const FAQ = () => {
  return (
    <section className={styles.root}>
      <h2 className={styles.title}>Frequently asked questions</h2>

      <ul className={styles.list}>
        {faqs.map(({ question, answer }) => (
          <li key={question} className={styles.item}>
            <p className={styles.question}>{question}</p>
            <p className={styles.answer}>{answer}</p>
          </li>
        ))}
      </ul>
    </section>
  );
};

export default FAQ;
