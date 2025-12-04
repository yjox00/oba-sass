'use client';

import { ChangeEvent, useEffect, useMemo, useState } from "react";
import { ChevronDown } from "lucide-react";
import { toast } from "sonner";
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from "@/components/ui/card";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { Button } from "@/components/ui/button";
import { Skeleton } from "@/components/ui/skeleton";
import { Separator } from "@/components/ui/separator";

type BillingCycle = "monthly" | "yearly";

type PricingFormPlan = {
  _id?: string;
  tier: string;
  cycle: BillingCycle;
  price: number;
  currency: string;
  priceInput: string;
};

type PricingApiPlan = Omit<PricingFormPlan, "priceInput">;

const TIERS = ["Starter", "Growth", "Scale", "Enterprise"];
const BILLING_CYCLES: { value: BillingCycle; label: string }[] = [
  { value: "monthly", label: "Monthly billing" },
  { value: "yearly", label: "Yearly billing" },
];

const createDefaults = (): PricingFormPlan[] =>
  BILLING_CYCLES.flatMap((cycle) =>
    TIERS.map((tier) => ({
      tier,
      cycle: cycle.value,
      price: 0,
      currency: "USD",
      priceInput: "0",
    })),
  );

const formatPriceInput = (value: number) =>
  Number.isFinite(value) ? value.toString().replace(".", ",") : "";

const mergeWithDefaults = (fetched: PricingApiPlan[]) => {
  const normalized = fetched.map((plan) => ({
    ...plan,
    priceInput: formatPriceInput(plan.price),
  }));
  const defaults = createDefaults();
  const map = new Map(normalized.map((plan) => [`${plan.tier}-${plan.cycle}`, plan]));
  return defaults.map((defaultPlan) => map.get(`${defaultPlan.tier}-${defaultPlan.cycle}`) ?? defaultPlan);
};

const parsePriceInput = (value: string) => {
  if (!value.trim()) return NaN;
  const sanitized = value.replace(/\s/g, "").replace(",", ".");
  const parsed = Number.parseFloat(sanitized);
  return Number.isFinite(parsed) ? parsed : NaN;
};

export default function PaymentsPage() {
  const [plans, setPlans] = useState<PricingFormPlan[]>(createDefaults());
  const [loading, setLoading] = useState(true);
  const [saving, setSaving] = useState(false);
  const [expandedSections, setExpandedSections] = useState<Record<BillingCycle, boolean>>({
    monthly: true,
    yearly: false,
  });

  const groupedPlans = useMemo(() => {
    return BILLING_CYCLES.map((cycle) => ({
      cycle,
      plans: plans.filter((plan) => plan.cycle === cycle.value),
    }));
  }, [plans]);

  const fetchPricing = async () => {
    try {
      setLoading(true);
      const response = await fetch("/api/pricing", { cache: "no-store" });
      if (!response.ok) {
        throw new Error("Unable to load pricing");
      }
      const data = (await response.json()) as { pricing?: PricingApiPlan[] };
      setPlans(mergeWithDefaults(data.pricing ?? []));
    } catch (error) {
      console.error(error);
      toast.error(error instanceof Error ? error.message : "Failed to load pricing");
    } finally {
      setLoading(false);
    }
  };

  useEffect(() => {
    fetchPricing();
  }, []);

  const updatePlan = (tier: string, cycle: BillingCycle, updatedFields: Partial<PricingFormPlan>) => {
    setPlans((prev) =>
      prev.map((plan) =>
        plan.tier === tier && plan.cycle === cycle
          ? {
              ...plan,
              ...updatedFields,
            }
          : plan,
      ),
    );
  };

  const handlePriceChange =
    (tier: string, cycle: BillingCycle) => (event: ChangeEvent<HTMLInputElement>) => {
      const value = event.target.value;
      updatePlan(tier, cycle, { priceInput: value, price: parsePriceInput(value) });
    };

  const handleCurrencyChange =
    (tier: string, cycle: BillingCycle) => (event: ChangeEvent<HTMLInputElement>) => {
      updatePlan(tier, cycle, { currency: event.target.value.toUpperCase() });
    };

  const handleSave = async () => {
    try {
      const invalidPlan = plans.find((plan) => !Number.isFinite(plan.price));
      if (invalidPlan) {
        toast.error(`Enter a valid price for ${invalidPlan.tier} (${invalidPlan.cycle}).`);
        return;
      }

      setSaving(true);
      const response = await fetch("/api/pricing", {
        method: "PUT",
        headers: {
          "Content-Type": "application/json",
        },
        body: JSON.stringify(
          plans.map(({ tier, cycle, price, currency }) => ({
            tier,
            cycle,
            price,
            currency,
          })),
        ),
      });
      if (!response.ok) {
        const errorPayload = await response.json().catch(() => ({}));
        throw new Error(errorPayload.message ?? "Unable to save pricing");
      }
      const data = await response.json();
      setPlans(mergeWithDefaults(data.pricing));
      toast.success("Pricing updated");
    } catch (error) {
      console.error(error);
      toast.error(error instanceof Error ? error.message : "Failed to save pricing");
    } finally {
      setSaving(false);
    }
  };

  return (
    <section className="space-y-6">
      <div className="space-y-2">
        <h1 className="text-3xl font-manrope font-bold text-foreground">Payments & Pricing</h1>
        <p className="text-muted-foreground">
          Manage checkout links and the public-facing plan pricing that appears on the marketing site.
        </p>
      </div>

      <Card className="border border-border bg-card shadow-sm">
        <CardHeader>
          <CardTitle className="text-base font-semibold text-foreground">Checkout settings</CardTitle>
          <CardDescription>
            Update price points for each plan. These values power both Stripe/PayPal checkout creation and the pricing
            grid on obalytics.com.
          </CardDescription>
        </CardHeader>
        <CardContent className="space-y-6">
          {loading ? (
            <div className="grid gap-4 md:grid-cols-2">
              {Array.from({ length: 2 }).map((_, idx) => (
                <Skeleton key={idx} className="h-64 w-full rounded-xl bg-muted" />
              ))}
            </div>
          ) : (
            <div className="space-y-4">
              {groupedPlans.map(({ cycle, plans: cyclePlans }) => {
                const isOpen = expandedSections[cycle.value];
                return (
                  <div key={cycle.value} className="rounded-2xl border border-border bg-background/40">
                    <button
                      type="button"
                      className="flex w-full items-center justify-between px-5 py-4 text-left transition-colors hover:bg-muted/20"
                      onClick={() =>
                        setExpandedSections((prev) => ({
                          ...prev,
                          [cycle.value]: !prev[cycle.value],
                        }))
                      }
                      aria-expanded={isOpen}
                    >
                      <div>
                        <p className="text-base font-semibold text-foreground">{cycle.label}</p>
                        <p className="text-xs text-muted-foreground">
                          Click to {isOpen ? "collapse" : "expand"} {cycle.label.toLowerCase()} pricing controls.
                        </p>
                      </div>
                      <ChevronDown
                        className={`h-5 w-5 text-muted-foreground transition-transform ${
                          isOpen ? "" : "-rotate-90"
                        }`}
                      />
                    </button>
                    {isOpen ? (
                      <div className="border-t border-border px-5 py-5">
                        <div className="grid gap-5 md:grid-cols-2">
                          {cyclePlans.map((plan) => (
                            <div
                              key={`${plan.tier}-${plan.cycle}`}
                              className="space-y-3 rounded-xl border border-border/60 bg-background p-4"
                            >
                              <div>
                                <p className="text-sm font-medium text-foreground">{plan.tier}</p>
                                <p className="text-xs text-muted-foreground">
                                  {cycle.value === "monthly" ? "Monthly" : "Yearly"} billing amount
                                </p>
                              </div>
                              <div className="space-y-1.5">
                                <Label htmlFor={`price-${plan.tier}-${plan.cycle}`}>Price</Label>
                                <Input
                                  id={`price-${plan.tier}-${plan.cycle}`}
                                  value={plan.priceInput}
                                  onChange={handlePriceChange(plan.tier, plan.cycle)}
                                  placeholder="e.g. 149,99"
                                />
                              </div>
                              <div className="space-y-1.5">
                                <Label htmlFor={`currency-${plan.tier}-${plan.cycle}`}>Currency</Label>
                                <Input
                                  id={`currency-${plan.tier}-${plan.cycle}`}
                                  value={plan.currency}
                                  onChange={handleCurrencyChange(plan.tier, plan.cycle)}
                                  maxLength={6}
                                />
                              </div>
                            </div>
                          ))}
                        </div>
                      </div>
                    ) : null}
                  </div>
                );
              })}
            </div>
          )}

          <Separator />

          <div className="flex flex-wrap gap-3">
            <Button onClick={handleSave} disabled={loading || saving}>
              {saving ? "Saving..." : "Save changes"}
            </Button>
            <Button variant="outline" onClick={fetchPricing} disabled={loading || saving}>
              Reset
            </Button>
          </div>
        </CardContent>
      </Card>
    </section>
  );
}
