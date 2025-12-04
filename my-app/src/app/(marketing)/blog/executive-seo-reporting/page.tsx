import Link from "next/link";
import { notFound } from "next/navigation";
import { blogPosts } from "@/marketing/content/blog-posts";
import styles from "../blog.module.scss";

const slug = "executive-seo-reporting";
const post = blogPosts.find((entry) => entry.slug === slug);

if (!post) {
  notFound();
}

export const metadata = {
  title: `${post.title} | Obalytics Blog`,
  description: post.excerpt,
};

export default function ExecutiveSeoReportingPage() {
  const paragraphs = post.content.split("\n\n");

  return (
    <div className={styles.root}>
      <div className={styles.hero}>
        <p className={styles.meta}>
          {post.date}
          {" · "}
          {post.author}
        </p>
        <h1 className={styles.title}>{post.title}</h1>
        <p className={styles.subtitle}>{post.excerpt}</p>
      </div>

      <article className={`${styles.card} ${styles.articleCard}`}>
        <div className={styles.postBody}>
          {paragraphs.map((paragraph, idx) => (
            <p key={idx} className={styles.postParagraph}>
              {paragraph}
            </p>
          ))}
        </div>
        <Link href="/blog" className={styles.link}>
          ← Back to all articles
        </Link>
      </article>
    </div>
  );
}
