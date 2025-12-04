import { fetchPricingPlans } from "@/lib/pricing";
import PricingClient from "./PricingClient";

export default async function Pricing() {
  const pricing = await fetchPricingPlans();
  return <PricingClient serverPricing={pricing} />;
}
