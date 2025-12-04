import { getPricingTemplate, slugifyPlanId } from "@/data/pricingTemplates";
import { connectDB } from "@/lib/mongodb";
import PricingPlan, {
  BillingCycle,
  DEFAULT_PRICING_TIERS,
  PricingPlanDocument,
} from "@/models/PricingPlan";
import { inferPlanDurationMetadata } from "@/lib/plans/planMetadata";

const BILLING_CYCLES: BillingCycle[] = ["monthly", "yearly"];
type PricingPlanLean = PricingPlanDocument & { _id?: string };

async function ensureDefaults() {
  const docs = await PricingPlan.find().lean();
  const existing = new Set(docs.map((plan) => `${plan.tier}-${plan.cycle}`));

  const inserts: Partial<PricingPlanDocument>[] = [];
  for (const tier of DEFAULT_PRICING_TIERS) {
    for (const cycle of BILLING_CYCLES) {
      const key = `${tier}-${cycle}`;
      if (!existing.has(key)) {
        const { durationMonths } = inferPlanDurationMetadata(tier);
        inserts.push({
          tier,
          cycle,
          price: 0,
          currency: "USD",
          duration_months: durationMonths,
          connections: cycle === "yearly" ? 2 : 1,
        });
      }
    }
  }

  if (inserts.length > 0) {
    await PricingPlan.insertMany(inserts);
  }

  const updateOps = docs.map((plan) => {
    const { durationMonths } = inferPlanDurationMetadata(plan.tier);
    const expectedConnections = plan.cycle === "yearly" ? 2 : 1;
    const updates: Partial<PricingPlanDocument> = {};

    if (!plan.duration_months || plan.duration_months !== durationMonths) {
      updates.duration_months = durationMonths;
    }
    if (!plan.connections || plan.connections !== expectedConnections) {
      updates.connections = expectedConnections;
    }

    if (Object.keys(updates).length === 0) {
      return null;
    }
    return PricingPlan.updateOne({ _id: plan._id }, updates).exec();
  });

  const filteredOps = updateOps.filter(Boolean) as Promise<unknown>[];
  if (filteredOps.length > 0) {
    await Promise.all(filteredOps);
  }
}

export async function fetchPricingPlans() {
  await connectDB();
  await ensureDefaults();
  const plans = await PricingPlan.find().sort({ cycle: 1, tier: 1 }).lean();
  return plans.map((plan) => ({
    tier: plan.tier,
    cycle: plan.cycle as BillingCycle,
    price: Number(plan.price),
    currency: plan.currency ?? "USD",
    duration_months: plan.duration_months ?? 1,
    connections: plan.connections ?? (plan.cycle === "yearly" ? 2 : 1),
  }));
}

export async function persistPricingPlans(
  plans: { tier: string; cycle: BillingCycle; price: number; currency?: string }[],
) {
  await connectDB();
  await ensureDefaults();

  await Promise.all(
    plans.map((plan) =>
      PricingPlan.findOneAndUpdate(
        { tier: plan.tier, cycle: plan.cycle },
        {
          price: Number(plan.price),
          currency: (plan.currency ?? "USD").toUpperCase().slice(0, 6),
        },
        { upsert: true, new: true, setDefaultsOnInsert: true },
      ),
    ),
  );

  return fetchPricingPlans();
}

const normalizeTier = (tierSlug: string) => {
  const lower = tierSlug.trim().toLowerCase();
  const match = DEFAULT_PRICING_TIERS.find((tier) => tier.toLowerCase() === lower);
  return match ?? tierSlug;
};

const shouldLogPricing = process.env.NODE_ENV !== "production";

export async function fetchPricingPlanBySlug(slug?: string | null) {
  if (typeof slug !== "string") return null;

  const normalizedSlug = slug.trim().toLowerCase();
  if (!normalizedSlug) return null;

  const lastHyphenIndex = normalizedSlug.lastIndexOf("-");
  if (lastHyphenIndex <= 0 || lastHyphenIndex === normalizedSlug.length - 1) return null;

  const tierSlugRaw = normalizedSlug.slice(0, lastHyphenIndex);
  const cycleSlugRaw = normalizedSlug.slice(lastHyphenIndex + 1);

  const cycleSlug = cycleSlugRaw.trim().toLowerCase();
  const cycle: BillingCycle | null =
    cycleSlug === "monthly" ? "monthly" : cycleSlug === "yearly" ? "yearly" : null;
  if (!cycle) return null;

  if (shouldLogPricing) {
    console.log(`[pricing] lookup slug="${slug}" tier="${tierSlugRaw}" cycle="${cycleSlug}"`);
  }

  let plan: PricingPlanLean | null = null;
  try {
    await connectDB();
    await ensureDefaults();

    const tierSlug = slugifyPlanId(tierSlugRaw);
    const cyclePlans = (await PricingPlan.find({ cycle }).lean()) as PricingPlanLean[];
    plan =
      cyclePlans.find((planItem) => slugifyPlanId(planItem.tier) === tierSlug) ??
      ((await PricingPlan.findOne({
        tier: normalizeTier(tierSlugRaw),
        cycle,
      }).lean()) as PricingPlanLean | null);
  } catch (error) {
    console.error(`[pricing] fetchPricingPlanBySlug error for "${slug}":`, error);
  }

  if (!plan) {
    const fallbackTemplate = getPricingTemplate(tierSlugRaw);
    if (!fallbackTemplate) return null;
    if (shouldLogPricing) {
      console.log(`[pricing] using template for tier "${tierSlugRaw}"`);
    }
    const inferred = inferPlanDurationMetadata(fallbackTemplate.label);
    return {
      tier: fallbackTemplate.label,
      cycle,
      price: fallbackTemplate.price[cycle],
      currency: fallbackTemplate.currency ?? "USD",
       duration_months: inferred.durationMonths,
       connections: cycle === "yearly" ? 2 : 1,
      slug: normalizedSlug,
    };
  }

  return {
    tier: plan.tier,
    cycle: plan.cycle as BillingCycle,
    price: Number(plan.price),
    currency: plan.currency ?? "USD",
    duration_months: plan.duration_months ?? inferPlanDurationMetadata(plan.tier).durationMonths,
    connections: plan.connections ?? (plan.cycle === "yearly" ? 2 : 1),
    slug: normalizedSlug,
  };
}
