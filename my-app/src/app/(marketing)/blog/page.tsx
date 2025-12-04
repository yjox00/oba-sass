import Link from "next/link";
import styles from "./blog.module.scss";
import { blogPosts } from "@/marketing/content/blog-posts";

export default function BlogPage() {
  return (
    <div className={styles.root}>
      <div className={styles.hero}>
        <h1 className={styles.title}>Insights from the Obalytics team</h1>
        <p className={styles.subtitle}>
          Field notes, technical deep dives, and product tips authored by our SEO and data science staff.
        </p>
      </div>

      <div className={styles.grid}>
        {blogPosts.map((post) => (
          <article key={post.slug} className={styles.card}>
            <p className={styles.meta}>
              {post.date}
              {" \u00b7 "}
              {post.author}
            </p>
            <h2 className={styles.cardTitle}>{post.title}</h2>
            <p className={styles.excerpt}>{post.excerpt}</p>
            <Link href={`/blog/${post.slug}`} className={styles.link}>
              Read article →
            </Link>
          </article>
        ))}
      </div>
    </div>
  );
}
