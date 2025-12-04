import { notFound } from "next/navigation";
import { fetchPricingPlanBySlug } from "@/lib/pricing";
import { fetchPaymentSettings } from "@/lib/appSettings";
import CheckoutForm from "@/components/checkout/CheckoutForm";

type CheckoutPageProps = {
  params: Promise<{ plan: string }>;
  searchParams: Promise<{ [key: string]: string | string[] | undefined }>;
};

const formatCurrency = (amount: number, currency: string) => {
  try {
    return new Intl.NumberFormat("en-US", {
      style: "currency",
      currency,
      minimumFractionDigits: 2,
    }).format(amount);
  } catch {
    return `${currency} ${amount.toFixed(2)}`;
  }
};

export default async function CheckoutPage({ params, searchParams }: CheckoutPageProps) {
  const { plan: planSlug } = await params;
  const searchParamsResolved = await searchParams;
  
  const plan = await fetchPricingPlanBySlug(planSlug);
  if (!plan) {
    notFound();
  }

  const payment = await fetchPaymentSettings();
  const price = formatCurrency(plan.price, plan.currency);
  const brandName = payment.branding?.brand_name || "SassAI Platform";

  // Extract URL parameters for prefilling
  const initialName = typeof searchParamsResolved.name === 'string' ? searchParamsResolved.name : '';
  const initialEmail = typeof searchParamsResolved.email === 'string' ? searchParamsResolved.email : '';
  const initialWhatsapp = typeof searchParamsResolved.whatsapp === 'string' ? searchParamsResolved.whatsapp : '';
  const initialBouquetId = typeof searchParamsResolved.bouquet_id === 'string' ? searchParamsResolved.bouquet_id : '';
  const initialBouquetName = typeof searchParamsResolved.bouquet_name === 'string' ? searchParamsResolved.bouquet_name : '';
  const parsedConnections =
    typeof searchParamsResolved.connections === 'string'
      ? parseInt(searchParamsResolved.connections, 10)
      : Number.NaN;
  const initialConnections =
    Number.isFinite(parsedConnections) && parsedConnections > 0
      ? parsedConnections
      : plan.connections ?? 1;
  const verificationId = typeof searchParamsResolved.verification_id === 'string' ? searchParamsResolved.verification_id : '';
  const verificationToken = typeof searchParamsResolved.verification_token === 'string' ? searchParamsResolved.verification_token : '';
  const storeName = typeof searchParamsResolved.store_name === 'string' ? searchParamsResolved.store_name : '';
  const planLabel = typeof searchParamsResolved.plan_label === 'string' ? searchParamsResolved.plan_label : '';
  let returnUrl = typeof searchParamsResolved.return_url === 'string' ? searchParamsResolved.return_url : '';
  
  // Decode URL if it's encoded
  if (returnUrl) {
    try {
      returnUrl = decodeURIComponent(returnUrl);
    } catch (decodeError) {
      console.error('[Checkout] Failed to decode return_url:', returnUrl, decodeError);
    }
  }

  console.log('[Checkout Page] URL Parameters:', {
    returnUrl: returnUrl || 'EMPTY - will use fallback!',
    returnUrlLength: returnUrl.length,
    storeName,
    planLabel,
    initialEmail,
    initialBouquetId,
    initialBouquetName,
    initialConnections,
    allParams: Object.keys(searchParamsResolved)
  });

  // Validate return URL
  if (!returnUrl || returnUrl.trim() === '') {
    console.warn('[Checkout] WARNING: No return_url provided! Stripe will redirect to SaaS app instead of WordPress store.');
  }

  const isStoreReferral = Boolean(storeName);
  const heroSubtitle = isStoreReferral
    ? "You’re just one step away from accessing premium IPTV content."
    : `You’re moments away from activating your ${brandName} workspace.`;

  return (
    <section className="relative isolate overflow-hidden bg-[#04010a] text-white">
      <div className="pointer-events-none absolute inset-0 opacity-60 blur-3xl">
        <div className="absolute -left-32 top-10 h-64 w-64 rounded-full bg-purple-600/40" />
        <div className="absolute bottom-0 right-0 h-72 w-72 rounded-full bg-indigo-600/30" />
      </div>
      <div className="relative mx-auto flex w-full max-w-5xl flex-col gap-10 px-4 py-16 lg:flex-row lg:gap-16">
        <div className="flex-1 space-y-6">
          <div>
            <p className="text-xs uppercase tracking-[0.4em] text-white/50">Secure checkout</p>
            <h1 className="mt-3 text-4xl font-manrope font-semibold leading-tight text-white">
              Complete your {planLabel || plan.tier} subscription
            </h1>
            <p className="mt-4 text-base leading-relaxed text-white/70">
              {heroSubtitle}
            </p>
          </div>
          <div className="space-y-3 rounded-2xl border border-white/10 bg-white/5 p-6 backdrop-blur-sm">
            <div className="flex items-center justify-between">
              <span className="text-sm text-white/60">Plan</span>
              <span className="font-medium text-white">{planLabel || plan.tier}</span>
            </div>
            <div className="flex items-center justify-between">
              <span className="text-sm text-white/60">Duration</span>
              <span className="font-medium text-white">
                {plan.duration_months && plan.duration_months > 1
                  ? `${plan.duration_months} months`
                  : '1 month'}
              </span>
            </div>
            {initialBouquetName && (
              <div className="flex items-center justify-between">
                <span className="text-sm text-white/60">Package</span>
                <span className="font-medium text-white">{initialBouquetName}</span>
              </div>
            )}
            {initialConnections > 1 && (
              <div className="flex items-center justify-between">
                <span className="text-sm text-white/60">Devices</span>
                <span className="font-medium text-white">{initialConnections}</span>
              </div>
            )}
            <div className="border-t border-white/10 pt-3">
              <div className="flex items-center justify-between">
                <span className="text-lg font-semibold text-white">Total</span>
                <span className="text-2xl font-bold text-white">{price}</span>
              </div>
            </div>
          </div>
        </div>
        <div className="flex-1">
          <CheckoutForm
            planSlug={planSlug}
            planName={plan.tier}
            planLabelOverride={planLabel}
            planPrice={plan.price}
            planCurrency={plan.currency}
            providers={{
              stripe: { enabled: payment.stripe.enabled, publishable_key: payment.stripe.publishable_key },
              paypal: { enabled: payment.paypal.enabled },
            }}
            initialName={initialName}
            initialEmail={initialEmail}
            initialWhatsapp={initialWhatsapp}
            initialBouquetId={initialBouquetId}
            initialBouquetName={initialBouquetName}
            initialConnections={initialConnections}
            verificationId={verificationId}
            verificationToken={verificationToken}
            storeName={storeName}
            returnUrl={returnUrl}
            brandName={brandName}
            useIptvCopy={isStoreReferral}
          />
        </div>
      </div>
    </section>
  );
}
