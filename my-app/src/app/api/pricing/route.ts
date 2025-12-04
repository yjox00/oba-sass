import { NextResponse } from "next/server";
import { fetchPricingPlans, persistPricingPlans } from "@/lib/pricing";
import { BillingCycle } from "@/models/PricingPlan";

export async function GET() {
  try {
    const pricing = await fetchPricingPlans();
    return NextResponse.json({ pricing });
  } catch (error) {
    console.error("[pricing][GET]", error);
    return NextResponse.json({ message: "Failed to load pricing" }, { status: 500 });
  }
}

type IncomingPlan = {
  _id?: string;
  tier: string;
  cycle: BillingCycle;
  price: number;
  currency?: string;
};

const normalizeCurrency = (value?: string) => {
  if (!value) return "USD";
  return value.trim().toUpperCase().slice(0, 6);
};

export async function PUT(request: Request) {
  try {
    const payload = (await request.json()) as IncomingPlan[];
    if (!Array.isArray(payload)) {
      return NextResponse.json({ message: "Invalid payload" }, { status: 400 });
    }

    const normalized = payload.map((plan) => {
      const parsedPrice = Number(plan.price);
      if (Number.isNaN(parsedPrice) || parsedPrice < 0) {
        throw new Error(`Invalid price for ${plan.tier} (${plan.cycle})`);
      }

      return {
        tier: plan.tier,
        cycle: plan.cycle,
        price: parsedPrice,
        currency: normalizeCurrency(plan.currency),
      };
    });

    const pricing = await persistPricingPlans(normalized);
    return NextResponse.json({ pricing });
  } catch (error) {
    console.error("[pricing][PUT]", error);
    return NextResponse.json(
      { message: error instanceof Error ? error.message : "Failed to update pricing" },
      { status: 500 },
    );
  }
}
