export type BlogPost = {
  slug: string;
  title: string;
  author: string;
  date: string;
  excerpt: string;
  content: string;
};

export const blogPosts: BlogPost[] = [
  {
    slug: "ai-keyword-discovery",
    title: "How AI keyword discovery reshaped our 2026 roadmap",
    author: "Ava Chen",
    date: "Feb 12, 2026",
    excerpt:
      "A behind-the-scenes look at how Obalytics clusters billions of queries to surface long-tail demand signals.",
    content:
      "Feeding 18 months of Search Console exports into Obalytics uncovered thousands of untapped questions buyers were asking. Instead of manually triaging spreadsheets, the AI grouped terms by intent and entity, then generated briefs that our writers could use immediately. It went beyond long-tail listicles; we finally understood the surrounding narrative of the buyer—what they were afraid of, what they were comparing, and which integrations they were planning.\n\nOnce we saw the clusters, roadmap debates disappeared. Missed revenue pockets—renewal concerns, integration research, and migration obstacles—were suddenly obvious. Within a quarter we reworked the roadmap to prioritize those themes and saw lifts in both rank and conversion velocity. Sales enablement benefited too: reps could pull cluster cards into proposals to show prospects we already tracked their pain points.\n\nThe real win was the shared language: marketing, product, and sales could all point to the same cluster boards and see how messaging, onboarding, and positioning needed to evolve. Instead of arguing about individual keywords, we frame quarterly bets around demand segments and measure the impact from discovery all the way to pipeline.",
  },
  {
    slug: "technical-audits-at-scale",
    title: "Running technical SEO audits across 40 properties",
    author: "Marco Ruiz",
    date: "Jan 28, 2026",
    excerpt:
      "Tips for consolidating audit workflows, prioritizing fixes, and keeping engineering focused on high-impact work.",
    content:
      "Multiple brands, multiple CMSes, but one dashboard. Site Auditor let us stagger crawls, tag issues by geography, and export Jira tickets with AI-written remediation notes. Engineers finally trusted the queue because each error linked to the impacted template, log-file evidence, and severity scoring. That transparency meant we could triage in hours rather than run a biweekly meeting full of screenshots.\n\nWe learned to batch fixes by component instead of chasing vanity warnings. When Core Web Vitals dropped in LATAM, the team filtered to those URLs, saw rendering debt traced back to one outdated React bundle, and patched the problem in a single sprint. Similarly, structured-data regressions on the ecommerce templates were rolled into one backlog item because the issue surfaced across 14 storefronts.\n\nNo more spreadsheets passed around in Slack—just a focused backlog with clear business impact. Every Friday we export the prioritized queue, push it into Jira with context, and ship improvements that are measurable. Even brand managers who previously ignored SEO dashboards now check the issue tracker because it reads like a product backlog, not a list of cryptic warnings.",
  },
  {
    slug: "executive-seo-reporting",
    title: "Executive SEO reporting that doesn't get ignored",
    author: "Ava Chen",
    date: "Jan 9, 2026",
    excerpt:
      "Turning rank charts into board-ready narratives with forecast ranges and pipeline impact.",
    content:
      "Obalytics' analytics boards blend rank, traffic, and pipeline so you can show how each cluster contributes to revenue. We pair current performance with forecast ribbons so leadership knows whether we're ahead or behind plan. The timeline view highlights when a cluster is under-delivering versus expectation, which makes the “why did traffic dip?” question a two-click answer instead of a week-long investigation.\n\nWhen finance asked us to justify headcount, we pulled the Opportunity View, highlighted the clusters forecast to create the next 20% of pipeline, and linked each to the content, PR, and automation initiatives underway. Because the forecast is tied to CRM data, we could display expected closed-won dollars alongside projected ranking gains—exactly the story the CFO wanted.\n\nEvery monthly QBR now starts inside Obalytics instead of a 30-slide deck because the data is live, trustworthy, and tied to business goals. Executives skim the dashboard, click into the narrative cards, and leave with a clear sense of how SEO initiatives ladder into revenue. That's the bar for modern reporting.",
  },
];
