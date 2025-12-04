export type DocTopic = {
  slug: string;
  title: string;
  description: string;
  sections: {
    heading: string;
    body: string;
  }[];
};

export const docTopics: DocTopic[] = [
  {
    slug: "workspace-setup",
    title: "Workspace setup",
    description: "Create environments, invite your team, and connect data sources in minutes.",
    sections: [
      {
        heading: "Create an organization",
        body:
          "Obalytics lets you create multiple organizations for agencies and franchises. Visit Settings → Organizations, name your workspace, and connect your primary domain. Each organization can have up to ten environments (dev, stage, production, etc.).",
      },
      {
        heading: "Invite teammates",
        body:
          "Use role-based invites so analysts, engineers, and leadership have the correct permissions. Analysts can run audits and keyword research, while engineers get webhook and issue export access.",
      },
    ],
  },
  {
    slug: "site-auditor",
    title: "Site Auditor",
    description: "Schedule crawls, group issues by severity, and export tasks to Jira or Linear.",
    sections: [
      {
        heading: "Scheduling crawls",
        body:
          "Navigate to Site Auditor → Schedules and choose between daily, weekly, or custom cadences. You can scope the crawl to specific directories or sitemaps. Obalytics automatically respects robots.txt but you can override rules per environment.",
      },
      {
        heading: "Prioritizing issues",
        body:
          "Issues are grouped by severity (critical, warning, opportunity). Critical errors impact indexation or rendering, while opportunities highlight UX improvements. Each issue includes AI-generated explanations and recommended fixes.",
      },
      {
        heading: "Exporting tickets",
        body:
          "Use the Export panel to send issues directly to Jira, Asana, or Linear. Filters let you export only Core Web Vitals problems, structured data errors, or accessibility findings.",
      },
    ],
  },
  {
    slug: "keyword-intelligence",
    title: "Keyword Intelligence",
    description: "Cluster queries, monitor SERPs, and generate briefs for content teams.",
    sections: [
      {
        heading: "Importing keywords",
        body:
          "Upload CSVs or connect Search Console to seed your workspace. Obalytics normalizes language, automatically groups near-duplicates, and enriches each keyword with volume, click potential, and volatility.",
      },
      {
        heading: "Clustering strategies",
        body:
          "Choose entity-based, intent-based, or SERP-similarity clustering. Entity mode is perfect for ecommerce catalogs, while intent mode helps editorial teams plan top, middle, and bottom funnel content.",
      },
      {
        heading: "Brief generation",
        body:
          "Select any cluster and click Generate Brief. We assemble headings, questions to answer, required entities, and example competitors. Briefs can be exported to Google Docs or your CMS.",
      },
    ],
  },
  {
    slug: "automation",
    title: "Automation",
    description: "Trigger alerts, sync metrics to Slack, and ship custom workflows via webhooks.",
    sections: [
      {
        heading: "Workflow builder",
        body:
          "Drag-and-drop triggers (audit completed, keyword ranking change, backlink lost) into actions (Slack message, email digest, webhook). Conditions let you only alert when severity crosses a threshold.",
      },
      {
        heading: "Webhooks & APIs",
        body:
          "Use webhooks to sync data with Snowflake or your internal experimentation tools. Every payload includes workspace metadata, issue IDs, and direct links so engineers can jump in immediately.",
      },
    ],
  },
];
