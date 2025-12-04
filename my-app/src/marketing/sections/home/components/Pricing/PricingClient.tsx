'use client';

import { useMemo, useState } from "react";
import { useRouter } from "next/navigation";
import { PRICING_PLAN_TEMPLATES } from "@/data/pricingTemplates";
import { Toggle } from "@/marketing/ui";
import {
  PricingCard,
  PricingCardData,
  PricingCardPayType,
} from "@/marketing/sections/home/components/Pricing/components";
import styles from "./Pricing.module.scss";

const planTemplates: PricingCardData[] = PRICING_PLAN_TEMPLATES.map((template) => ({
  id: template.id,
  label: template.label,
  price: {
    [PricingCardPayType.Monthly]: template.price.monthly,
    [PricingCardPayType.Annual]: template.price.yearly,
  },
  options: template.options,
  priceLabel: template.priceLabel,
  ctaLabel: template.ctaLabel,
  currency: template.currency,
}));

type PricingApiPlan = {
  tier: string;
  cycle: "monthly" | "yearly";
  price: number;
  currency?: string;
};

type PricingClientProps = {
  serverPricing: PricingApiPlan[];
};

type PricingOverride = Partial<Record<PricingCardPayType, number>> & { currency?: string };

const buildOverrides = (plans: PricingApiPlan[]) => {
  const overrides: Record<string, PricingOverride> = {};
  plans.forEach((plan) => {
    const key = plan.tier.toLowerCase();
    if (!overrides[key]) {
      overrides[key] = {};
    }
    const payKey =
      plan.cycle === "monthly" ? PricingCardPayType.Monthly : PricingCardPayType.Annual;
    overrides[key][payKey] = Number(plan.price);
    overrides[key].currency = plan.currency ?? overrides[key].currency ?? "USD";
  });
  return overrides;
};

export const PricingClient = ({ serverPricing }: PricingClientProps) => {
  const router = useRouter();
  const [payType, setPayType] = useState<PricingCardPayType>(PricingCardPayType.Annual);
  const [activePlan, setActivePlan] = useState<PricingCardData["id"]>(planTemplates[1].id);

  const overrides = useMemo(() => buildOverrides(serverPricing), [serverPricing]);

  const pricingPlans = useMemo(() => {
    return planTemplates.map((plan) => {
      const override = overrides[plan.id];
      if (!override) {
        return plan;
      }

      return {
        ...plan,
        currency: override.currency ?? plan.currency ?? "USD",
        price: {
          [PricingCardPayType.Monthly]:
            override[PricingCardPayType.Monthly] ?? plan.price[PricingCardPayType.Monthly],
          [PricingCardPayType.Annual]:
            override[PricingCardPayType.Annual] ?? plan.price[PricingCardPayType.Annual],
        },
      };
    });
  }, [overrides]);

  const handlePayTypeChange = () => {
    setPayType((prev) =>
      prev === PricingCardPayType.Monthly ? PricingCardPayType.Annual : PricingCardPayType.Monthly,
    );
  };

  const handleSelectPlan = (id: PricingCardData["id"]) => {
    setActivePlan(id);
    const cycleSlug = payType === PricingCardPayType.Monthly ? "monthly" : "yearly";
    router.push(`/checkout/${id}-${cycleSlug}`);
  };

  return (
    <section className={styles.root} id="pricing">
      <h2 className={styles.title}>Choose the Obalytics plan that fits your SEO scale</h2>

      <p className={styles.description}>
        Every subscription includes technical audits, keyword research, backlink intelligence, and reporting. Upgrade in
        seconds as your team needs more projects or data.
      </p>
      <p className={styles.subtitle}>We accept secure payments via Stripe and PayPal.</p>

      <div className={styles.toggleWrapper}>
        <Toggle
          label="Billed yearly (save 20%)"
          checked={payType === PricingCardPayType.Annual}
          onChange={handlePayTypeChange}
        />
      </div>

      <ul className={styles.optionsList}>
        {pricingPlans.map((plan) => (
          <li key={plan.id}>
            <PricingCard
              className={styles.optionsListItem}
              data={plan}
              isActive={activePlan === plan.id}
              payType={payType}
              onCtaClick={() => handleSelectPlan(plan.id)}
            />
          </li>
        ))}
      </ul>
    </section>
  );
};

export default PricingClient;
