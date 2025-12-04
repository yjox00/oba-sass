import { useMemo } from "react";
import Image, { StaticImageData } from "next/image";
import clsx from "clsx";
import SeoIllustration from "@/marketing/sections/home/components/Bento/images/seo-illustration.png";
import UserFriendlyIllustration from "@/marketing/sections/home/components/Bento/images/user-friendly-illustration.png";
import VisualReportsIllustration from "@/marketing/sections/home/components/Bento/images/visual-reports-illustration.png";
import SmartGeneratorIllustration from "@/marketing/sections/home/components/Bento/images/smart-generator-illustration.png";
import styles from "./Bento.module.scss";

enum InfoItemKind {
  ThreeD = "threeD",
  Dashboard = "dashboard",
}

type InfoItem = {
  kind: InfoItemKind;
  title: string;
  description: string;
  illustration: StaticImageData;
};

export const Bento = () => {
  const infoItems: InfoItem[] = useMemo(() => [
    {
      kind: InfoItemKind.ThreeD,
      title: "Site Health Copilot",
      description:
        "Crawl millions of pages, prioritize Core Web Vitals fixes, and get AI explanations for every issue.",
      illustration: SeoIllustration,
    },
    {
      kind: InfoItemKind.Dashboard,
      title: "Keyword Universe",
      description:
        "Cluster terms by intent, difficulty, and SERP volatility to build smarter editorial calendars.",
      illustration: UserFriendlyIllustration,
    },
    {
      kind: InfoItemKind.Dashboard,
      title: "Insight Boards",
      description:
        "Live dashboards for rank tracking, traffic projections, and KPIs you can share instantly.",
      illustration: VisualReportsIllustration,
    },
    {
      kind: InfoItemKind.ThreeD,
      title: "Brief & Optimize",
      description:
        "Generate briefs, optimize drafts, and benchmark content against the SERP inside one workspace.",
      illustration: SmartGeneratorIllustration,
    },
  ], []);

  const infoItemsList2: InfoItem[][] = useMemo(
    () => [infoItems.slice(0, 2), infoItems.slice(2)],
    [infoItems],
  );

  return (
    <section className={styles.root}>
      <h2 className={styles.title}>
        Harness AI to make keyword research, technical SEO, and reporting effortless for every marketer.
      </h2>

      {infoItemsList2.map((items, index) => (
        <ul key={index} className={styles.list}>
          {items.map(({ title, description, kind, illustration }) => (
            <li key={title} className={clsx(styles.itemWrapper, styles[kind])}>
              <div className={styles.itemInfo}>
                <h3 className={styles.itemInfoTitle}>{title}</h3>
                <p className={styles.itemInfoDescription}>{description}</p>
              </div>

              <Image
                className={styles.itemIllustration}
                src={illustration}
                alt={title}
                loading="lazy"
                aria-hidden={true}
              />
            </li>
          ))}
        </ul>
      ))}
    </section>
  );
};

export default Bento;
