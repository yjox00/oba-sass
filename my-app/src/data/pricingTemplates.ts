export type PricingTemplate = {
  id: string;
  label: string;
  currency: string;
  price: {
    monthly: number;
    yearly: number;
  };
  options: string[];
  ctaLabel?: string;
  priceLabel?: string;
};

export const slugifyPlanId = (value: string) =>
  value
    .trim()
    .toLowerCase()
    .replace(/[^a-z0-9]+/g, "-")
    .replace(/^-+|-+$/g, "");

export const PRICING_PLAN_TEMPLATES: PricingTemplate[] = [
  {
    id: "starter",
    label: "Starter",
    currency: "USD",
    price: {
      monthly: 49,
      yearly: 39,
    },
    options: [
      "3 projects / 500 pages crawled",
      "500 tracked keywords",
      "Weekly rank updates",
      "Content scorecards & briefs",
    ],
  },
  {
    id: "growth",
    label: "Growth",
    currency: "USD",
    price: {
      monthly: 129,
      yearly: 109,
    },
    options: [
      "10 projects / 50k pages crawled",
      "3,000 tracked keywords",
      "Daily rank updates",
      "Backlink monitoring + alerts",
      "Shared dashboards (5 seats)",
    ],
  },
  {
    id: "scale",
    label: "Scale",
    currency: "USD",
    price: {
      monthly: 249,
      yearly: 209,
    },
    options: [
      "50 projects / 250k pages crawled",
      "10,000 tracked keywords",
      "Historical SERP explorer",
      "API + BI connectors",
      "White-label reporting",
    ],
  },
  {
    id: "enterprise",
    label: "Enterprise",
    currency: "USD",
    price: {
      monthly: 499,
      yearly: 419,
    },
    options: [
      "Unlimited projects & domains",
      "50,000+ tracked keywords",
      "Custom data lake exports",
      "SSO / SCIM provisioning",
      "Dedicated success + SLAs",
    ],
  },
];

const TEMPLATE_LOOKUP = PRICING_PLAN_TEMPLATES.reduce<Record<string, PricingTemplate>>(
  (acc, template) => {
    const slug = slugifyPlanId(template.id);
    const labelSlug = slugifyPlanId(template.label);
    acc[slug] = template;
    acc[labelSlug] = template;
    return acc;
  },
  {},
);

export const getPricingTemplate = (raw: string) => TEMPLATE_LOOKUP[slugifyPlanId(raw)] ?? null;
