import { Schema, model, models } from "mongoose";

export type BillingCycle = "monthly" | "yearly";

export type PricingPlanDocument = {
  tier: string;
  cycle: BillingCycle;
  price: number;
  currency: string;
  duration_months: number; // 1 for monthly, 12 for yearly
  connections: number;      // Number of simultaneous connections
};

const PricingPlanSchema = new Schema<PricingPlanDocument>(
  {
    tier: { type: String, required: true },
    cycle: { type: String, enum: ["monthly", "yearly"], required: true },
    price: { type: Number, required: true, min: 0 },
    currency: { type: String, default: "USD" },
    duration_months: { type: Number, required: true, default: 1 },
    connections: { type: Number, required: true, default: 1 },
  },
  {
    timestamps: true,
    collection: "pricing_plans",
  },
);

PricingPlanSchema.index({ tier: 1, cycle: 1 }, { unique: true });

export const DEFAULT_PRICING_TIERS = ["Starter", "Growth", "Scale", "Enterprise"] as const;

export type DefaultTier = (typeof DEFAULT_PRICING_TIERS)[number];

export default models.PricingPlan || model("PricingPlan", PricingPlanSchema);
