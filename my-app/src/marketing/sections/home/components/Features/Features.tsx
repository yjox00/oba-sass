import { ReactElement, SVGProps } from "react";
import {
  GaugeIcon,
  CheckListIcon,
  MagicWandIcon,
  ChartLineIcon,
  TargetIcon,
  CursorClickIcon,
  SparkleIcon,
  BellRingingIcon,
  FilesIcon,
} from "./icons";
import styles from "./Features.module.scss";

type FeatureItem = {
  title: string;
  description: string;
  Icon: (props: SVGProps<SVGSVGElement>) => ReactElement;
};

export const Features = () => {
  const items: FeatureItem[] = [
    {
      title: "Technical crawler",
      description: "Scan every template, JavaScript render, and Core Web Vital to surface prioritized fixes.",
      Icon: GaugeIcon,
    },
    {
      title: "Content scorecards",
      description: "Audit headings, entities, and coverage gaps for each URL before publishing.",
      Icon: CheckListIcon,
    },
    {
      title: "Backlink intelligence",
      description: "Monitor toxic links, find new outreach targets, and track win/loss by campaign.",
      Icon: MagicWandIcon,
    },
    {
      title: "Executive analytics",
      description: "Reports with attribution-ready traffic, conversions, and forecasted gains.",
      Icon: ChartLineIcon,
    },
    {
      title: "Goal tracking",
      description: "Set rank, traffic, or revenue targets and watch live progress.",
      Icon: TargetIcon,
    },
    {
      title: "Testing sandbox",
      description: "Validate title, schema, and copy experiments before you push to prod.",
      Icon: CursorClickIcon,
    },
    {
      title: "Keyword playground",
      description: "Discover question, product, and intent modifiers with AI clustering.",
      Icon: SparkleIcon,
    },
    {
      title: "SERP change alerts",
      description: "Instant alerts when Google rolls an update or a competitor outranks you.",
      Icon: BellRingingIcon,
    },
    {
      title: "Shareable research",
      description: "Package audits, briefs, and competitor decks in one-click documents.",
      Icon: FilesIcon,
    },
  ];

  return (
    <section className={styles.root}>
      <div className={styles.wrapper}>
        <h3 className={styles.title}>Elevate every aspect of your SEO program.</h3>

        <ul className={styles.list}>
          {items.map((item, index) => (
            <li key={index} className={styles.listItem}>
              <h4 className={styles.listItemTitle}>
                <item.Icon className={styles.listItemIcon} viewBox="0 0 16 17" aria-hidden={true} />
                {item.title}
              </h4>

              <p className={styles.listItemDescription}>{item.description}</p>
            </li>
          ))}
        </ul>
      </div>
    </section>
  );
};

export default Features;
