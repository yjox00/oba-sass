'use client';

import { FormEvent, useEffect, useMemo, useState } from "react";
import { loadStripe } from "@stripe/stripe-js";
import { Elements, PaymentElement, useStripe, useElements } from "@stripe/react-stripe-js";
import { Button } from "@/components/ui/button";
import { Card, CardContent } from "@/components/ui/card";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { Loader2, Lock } from "lucide-react";
type CheckoutFormProps = {
  planName: string;
  planSlug: string;
  planPrice: number;
  planCurrency: string;
  planLabelOverride?: string;
  price: string;
  cycleLabel: string;
  providers: {
    stripe: { enabled: boolean; publishable_key: string };
    paypal: { enabled: boolean };
  };
  initialName?: string;
  initialEmail?: string;
  initialWhatsapp?: string;
  initialBouquetId?: string;
  initialBouquetName?: string;
  initialConnections?: number;
  verificationId?: string;
  verificationToken?: string;
  storeName?: string;
  returnUrl?: string;
  brandName: string;
  useIptvCopy?: boolean;
};

function PaymentForm({ returnUrl, invoiceId, loginToken, isProcessing, setIsProcessing }: { returnUrl: string, invoiceId: string, loginToken: string, isProcessing: boolean, setIsProcessing: (val: boolean) => void }) {
  const stripe = useStripe();
  const elements = useElements();
  const [message, setMessage] = useState<string | null>(null);

  const handleSubmit = async (e: FormEvent) => {
    e.preventDefault();

    if (!stripe || !elements) {
      return;
    }

    setIsProcessing(true);

    let finalReturnUrl = `${returnUrl}${returnUrl.includes('?') ? '&' : '?'}invoice_id=${invoiceId}`;
    if (loginToken) {
      finalReturnUrl += `&login_token=${loginToken}`;
    }

    console.log('[PaymentForm] Return URL:', {
      original: returnUrl,
      final: finalReturnUrl,
      invoiceId,
      loginToken: loginToken ? 'present' : 'missing'
    });

    const { error } = await stripe.confirmPayment({
      elements,
      confirmParams: {
        return_url: finalReturnUrl,
      },
    });

    if (error.type === "card_error" || error.type === "validation_error") {
      setMessage(error.message ?? "An unexpected error occurred.");
    } else {
      setMessage("An unexpected error occurred.");
    }

    setIsProcessing(false);
  };

  return (
    <form onSubmit={handleSubmit} className="space-y-6">
      <PaymentElement id="payment-element" options={{ layout: "tabs" }} />
      {message && <div className="text-red-500 text-sm">{message}</div>}
      <Button
        type="submit"
        disabled={isProcessing || !stripe || !elements}
        className="w-full bg-gradient-to-r from-indigo-500 to-purple-600 py-6 text-lg font-bold shadow-lg shadow-indigo-500/25 transition-all hover:scale-[1.02] hover:shadow-indigo-500/35 disabled:opacity-70"
      >
        {isProcessing ? (
          <>
            <Loader2 className="mr-2 h-5 w-5 animate-spin" />
            Processing...
          </>
        ) : (
          <>
            <Lock className="mr-2 h-5 w-5" />
            Pay Securely
          </>
        )}
      </Button>
    </form>
  );
}

export default function CheckoutForm({
  planSlug,
  planName,
  planLabelOverride,
  planPrice,
  planCurrency,
  providers,
  initialName = '',
  initialEmail = '',
  initialWhatsapp = '',
  initialBouquetId = '',
  initialBouquetName = '',
  initialConnections = 1,
  verificationId = '',
  verificationToken = '',
  storeName = '',
  returnUrl = '',
  brandName,
  useIptvCopy = false,
}: CheckoutFormProps) {
  const [fullName, setFullName] = useState(initialName);
  const [email, setEmail] = useState(initialEmail);
  const [whatsapp, setWhatsapp] = useState(initialWhatsapp);
  const [invoiceId, setInvoiceId] = useState<string | null>(null);
  const [invoiceAmount, setInvoiceAmount] = useState<number | null>(null); // Store amount in cents
  const [loginToken, setLoginToken] = useState<string | null>(null);
  const [clientSecret, setClientSecret] = useState<string | null>(null);
  const [isProcessing, setIsProcessing] = useState(false);

  const stripePromise = useMemo(() => {
    if (providers.stripe.enabled && providers.stripe.publishable_key) {
      return loadStripe(providers.stripe.publishable_key);
    }
    return null;
  }, [providers.stripe.enabled, providers.stripe.publishable_key]);

  // Create invoice when component mounts with user data
  useEffect(() => {
    const trimmedName = fullName.trim();
    const trimmedEmail = email.trim();
    if (!trimmedName || !trimmedEmail || invoiceId) {
      return;
    }

    const controller = new AbortController();

      const createInvoice = async () => {
        try {
          const response = await fetch('/api/invoices', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
              customer_email: trimmedEmail,
              customer_name: trimmedName,
              plan_id: planSlug,
              plan_name: planLabelOverride || planName,
              plan_slug: planSlug,
              amount: planPrice,
              currency: planCurrency,
              connections: initialConnections,
              verification_id: verificationId,
              verification_token: verificationToken,
              whatsapp,
              bouquet_id: initialBouquetId,
              bouquet_name: initialBouquetName,
            }),
            signal: controller.signal,
          });

          if (response.ok) {
            const data = await response.json();
            setInvoiceId(data.invoice._id);
            setInvoiceAmount(data.invoice.amount); // Store amount in cents
            setLoginToken(data.login_token);
          }
        } catch (error) {
          console.error('Failed to create invoice:', error);
        }
      };

    createInvoice();

    return () => controller.abort();
  }, [
    fullName,
    email,
    planSlug,
    planName,
    planPrice,
    planCurrency,
    verificationId,
    verificationToken,
    whatsapp,
    initialBouquetId,
    initialBouquetName,
    initialConnections,
    invoiceId,
  ]);

  // Create Payment Intent when invoice is created
  useEffect(() => {
    if (invoiceId && invoiceAmount && !clientSecret) {
      const createPaymentIntent = async () => {
        try {
          const response = await fetch('/api/create-payment-intent', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
              amount: invoiceAmount, // Use invoice amount (already in cents)
              currency: planCurrency,
              invoice_id: invoiceId,
            }),
          });

          if (response.ok) {
            const data = await response.json();
            setClientSecret(data.clientSecret);
          }
        } catch (error) {
          console.error('Failed to create payment intent:', error);
        }
      };

      createPaymentIntent();
    }
  }, [invoiceId, invoiceAmount, clientSecret, planCurrency]);

  if (!providers.stripe.enabled) {
    return (
      <div className="rounded-2xl border border-white/10 bg-white/5 p-6 text-sm text-white/80 backdrop-blur">
        <p className="font-semibold text-white">Payments unavailable</p>
        <p className="mt-2 text-white/70">
          Enable Stripe inside the admin settings to allow customers to complete checkout.
        </p>
      </div>
    );
  }

  return (
    <div className="space-y-6">
      <Card className="border-white/10 bg-white/5 text-white shadow-xl backdrop-blur">
        <CardContent className="space-y-4 p-6">
          <div>
            <p className="text-xs uppercase tracking-[0.32em] text-white/60">Your details</p>
            <p className="text-lg font-semibold text-white">
              Secure payment powered by{" "}
              {useIptvCopy && storeName
                ? `${storeName} IPTV`
                : brandName}
            </p>
          </div>
          <div className="grid gap-4 sm:grid-cols-2">
            <div className="space-y-2">
              <Label htmlFor="checkout-full-name" className="text-white/80">
                Full name
              </Label>
              <Input
                id="checkout-full-name"
                value={fullName}
                onChange={(event) => setFullName(event.target.value)}
                placeholder="Jane Cooper"
                required
                className="border-white/20 bg-black/30 text-white placeholder:text-white/40 focus-visible:ring-white/30"
              />
            </div>
            <div className="space-y-2">
              <Label htmlFor="checkout-email" className="text-white/80">
                Email
              </Label>
              <Input
                type="email"
                id="checkout-email"
                value={email}
                onChange={(event) => setEmail(event.target.value)}
                placeholder="you@company.com"
                required
                className="border-white/20 bg-black/30 text-white placeholder:text-white/40 focus-visible:ring-white/30"
              />
            </div>
          </div>
          <div className="space-y-2">
            <Label htmlFor="checkout-whatsapp" className="text-white/80">
              WhatsApp (optional)
            </Label>
            <Input
              type="tel"
              id="checkout-whatsapp"
              value={whatsapp}
              onChange={(event) => setWhatsapp(event.target.value)}
              placeholder="+1 555 123 4567"
              className="border-white/20 bg-black/30 text-white placeholder:text-white/40 focus-visible:ring-white/30"
            />
          </div>
        </CardContent>
      </Card>

      <Card className="border-white/10 bg-white/5 text-white shadow-xl backdrop-blur">
        <CardContent className="p-6">
          {clientSecret && stripePromise ? (
            <Elements stripe={stripePromise} options={{ clientSecret, appearance: { theme: 'night', labels: 'floating' } }}>
              <PaymentForm 
                returnUrl={returnUrl && returnUrl.trim() !== '' ? returnUrl : `${window.location.origin}/user`} 
                invoiceId={invoiceId!}
                loginToken={loginToken!}
                isProcessing={isProcessing}
                setIsProcessing={setIsProcessing}
              />
            </Elements>
          ) : (
            <div className="flex items-center justify-center py-12">
              <Loader2 className="h-8 w-8 animate-spin text-white/50" />
            </div>
          )}
        </CardContent>
      </Card>
    </div>
  );
}
