"use client";

import { useEffect, useState } from "react";
import useSWR from "swr";
import { toast } from "sonner";

import { Card, CardHeader, CardContent, CardTitle } from "@/components/ui/card";
import { Label } from "@/components/ui/label";
import { Input } from "@/components/ui/input";
import { Textarea } from "@/components/ui/textarea";
import { Button } from "@/components/ui/button";
import { Skeleton } from "@/components/ui/skeleton";

type PaymentSettings = {
  stripe: {
    enabled: boolean;
    publishable_key: string;
    secret_key: string;
    webhook_secret: string;
  };
  paypal: {
    enabled: boolean;
    client_id: string;
    client_secret: string;
  };
  branding: {
    brand_name: string;
    support_email: string;
    company_address: string;
  };
};

const fetcher = (url: string) =>
  fetch(url, { cache: "no-store" }).then((res) => {
    if (!res.ok) throw new Error("Failed to fetch settings");
    return res.json();
  });

export default function SettingsPage() {
  const { data, isLoading, mutate } = useSWR<PaymentSettings>("/api/settings/payment", fetcher);
  const [saving, setSaving] = useState(false);
  const [form, setForm] = useState({
    stripeEnabled: "no",
    stripePublishableKey: "",
    stripeSecretKey: "",
    stripeWebhookSecret: "",
    paypalEnabled: "no",
    paypalClientId: "",
    paypalClientSecret: "",
    brandName: "",
    supportEmail: "",
    companyAddress: "",
  });

  useEffect(() => {
    if (!data) return;
    setForm({
      stripeEnabled: data.stripe?.enabled ? "yes" : "no",
      stripePublishableKey: data.stripe?.publishable_key ?? "",
      stripeSecretKey: data.stripe?.secret_key ?? "",
      stripeWebhookSecret: data.stripe?.webhook_secret ?? "",
      paypalEnabled: data.paypal?.enabled ? "yes" : "no",
      paypalClientId: data.paypal?.client_id ?? "",
      paypalClientSecret: data.paypal?.client_secret ?? "",
      brandName: data.branding?.brand_name ?? "",
      supportEmail: data.branding?.support_email ?? "",
      companyAddress: data.branding?.company_address ?? "",
    });
  }, [data]);

  const handleChange = (field: keyof typeof form, value: string) => {
    setForm((prev) => ({ ...prev, [field]: value }));
  };

  const handleSave = async () => {
    setSaving(true);
    try {
      const response = await fetch("/api/settings/payment", {
        method: "PUT",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({
          stripe: {
            enabled: form.stripeEnabled === "yes",
            publishable_key: form.stripePublishableKey,
            secret_key: form.stripeSecretKey,
            webhook_secret: form.stripeWebhookSecret,
          },
          paypal: {
            enabled: form.paypalEnabled === "yes",
            client_id: form.paypalClientId,
            client_secret: form.paypalClientSecret,
          },
          branding: {
            brand_name: form.brandName,
            support_email: form.supportEmail,
            company_address: form.companyAddress,
          },
        }),
      });
      if (!response.ok) {
        const payload = await response.json().catch(() => ({}));
        throw new Error(payload.error || "Failed to save payment settings");
      }
      toast.success("Payment settings updated");
      mutate();
    } catch (error) {
      toast.error(error instanceof Error ? error.message : "Unable to save settings");
    } finally {
      setSaving(false);
    }
  };

  return (
    <div className="space-y-6">
      <div>
        <h1 className="text-3xl font-manrope font-bold text-foreground">Settings</h1>
        <p className="text-muted-foreground">
          Manage platform-wide configuration such as payment provider credentials.
        </p>
      </div>

      <Card className="bg-card shadow-lg ring-1 ring-border">
        <CardHeader>
          <CardTitle className="text-lg font-semibold text-foreground">Payment Providers</CardTitle>
        </CardHeader>
        <CardContent className="space-y-5">
          {isLoading ? (
            <div className="space-y-3">
              <Skeleton className="h-10 w-full" />
              <Skeleton className="h-10 w-full" />
              <Skeleton className="h-10 w-full" />
            </div>
          ) : (
            <>
              <div className="rounded-lg border border-border/80 p-4 space-y-4">
                <div className="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                  <div>
                    <p className="font-medium text-foreground">Brand & identity</p>
                    <p className="text-xs text-muted-foreground">
                      Appears on invoices, PDF attachments, and customer emails.
                    </p>
                  </div>
                </div>
                <div className="grid gap-4 md:grid-cols-2">
                  <div className="grid gap-2">
                    <Label htmlFor="brand-name">SaaS name</Label>
                    <Input
                      id="brand-name"
                      value={form.brandName}
                      onChange={(event) => handleChange("brandName", event.target.value)}
                      placeholder="Obalytics"
                    />
                  </div>
                  <div className="grid gap-2">
                    <Label htmlFor="support-email">Support email</Label>
                    <Input
                      id="support-email"
                      value={form.supportEmail}
                      onChange={(event) => handleChange("supportEmail", event.target.value)}
                      placeholder="support@example.com"
                    />
                  </div>
                  <div className="grid gap-2 md:col-span-2">
                    <Label htmlFor="company-address">Company address</Label>
                    <Textarea
                      id="company-address"
                      value={form.companyAddress}
                      rows={3}
                      onChange={(event) => handleChange("companyAddress", event.target.value)}
                    />
                  </div>
                </div>
              </div>

              <div className="rounded-lg border border-border/80 p-4 space-y-4">
                <div className="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                  <div>
                    <p className="font-medium text-foreground">Stripe</p>
                    <p className="text-xs text-muted-foreground">
                      Used for subscription billing and checkout links.
                    </p>
                  </div>
                  <select
                    className="h-9 rounded-md border border-border bg-background px-3 text-sm text-foreground"
                    value={form.stripeEnabled}
                    onChange={(event) => handleChange("stripeEnabled", event.target.value)}
                  >
                    <option value="no">Disabled</option>
                    <option value="yes">Enabled</option>
                  </select>
                </div>
                {form.stripeEnabled === "yes" && (
                  <div className="grid gap-4 md:grid-cols-2">
                    <div className="grid gap-2">
                      <Label htmlFor="stripe-publishable">Publishable Key</Label>
                      <Input
                        id="stripe-publishable"
                        value={form.stripePublishableKey}
                        onChange={(event) => handleChange("stripePublishableKey", event.target.value)}
                      />
                    </div>
                    <div className="grid gap-2">
                      <Label htmlFor="stripe-secret">Secret Key</Label>
                      <Input
                        id="stripe-secret"
                        type="password"
                        value={form.stripeSecretKey}
                        onChange={(event) => handleChange("stripeSecretKey", event.target.value)}
                      />
                    </div>
                    <div className="grid gap-2 md:col-span-2">
                      <Label htmlFor="stripe-webhook">Webhook Secret</Label>
                      <Input
                        id="stripe-webhook"
                        value={form.stripeWebhookSecret}
                        onChange={(event) => handleChange("stripeWebhookSecret", event.target.value)}
                      />
                    </div>
                  </div>
                )}
              </div>

              <div className="rounded-lg border border-border/80 p-4 space-y-4">
                <div className="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                  <div>
                    <p className="font-medium text-foreground">PayPal</p>
                    <p className="text-xs text-muted-foreground">
                      Configure PayPal credentials for manual invoice payments.
                    </p>
                  </div>
                  <select
                    className="h-9 rounded-md border border-border bg-background px-3 text-sm text-foreground"
                    value={form.paypalEnabled}
                    onChange={(event) => handleChange("paypalEnabled", event.target.value)}
                  >
                    <option value="no">Disabled</option>
                    <option value="yes">Enabled</option>
                  </select>
                </div>
                {form.paypalEnabled === "yes" && (
                  <div className="grid gap-4 md:grid-cols-2">
                    <div className="grid gap-2">
                      <Label htmlFor="paypal-client">Client ID</Label>
                      <Input
                        id="paypal-client"
                        value={form.paypalClientId}
                        onChange={(event) => handleChange("paypalClientId", event.target.value)}
                      />
                    </div>
                    <div className="grid gap-2">
                      <Label htmlFor="paypal-secret">Client Secret</Label>
                      <Input
                        id="paypal-secret"
                        type="password"
                        value={form.paypalClientSecret}
                        onChange={(event) => handleChange("paypalClientSecret", event.target.value)}
                      />
                    </div>
                  </div>
                )}
              </div>

              <div className="flex gap-3">
                <Button onClick={handleSave} disabled={saving}>
                  {saving ? "Saving..." : "Save payment settings"}
                </Button>
                <Button
                  variant="outline"
                  onClick={() => {
                    if (data) {
                      setForm({
                        stripeEnabled: data.stripe?.enabled ? "yes" : "no",
                        stripePublishableKey: data.stripe?.publishable_key ?? "",
                        stripeSecretKey: data.stripe?.secret_key ?? "",
                        stripeWebhookSecret: data.stripe?.webhook_secret ?? "",
                        paypalEnabled: data.paypal?.enabled ? "yes" : "no",
                        paypalClientId: data.paypal?.client_id ?? "",
                        paypalClientSecret: data.paypal?.client_secret ?? "",
                        brandName: data.branding?.brand_name ?? "",
                        supportEmail: data.branding?.support_email ?? "",
                        companyAddress: data.branding?.company_address ?? "",
                      });
                    }
                  }}
                >
                  Reset
                </Button>
              </div>
            </>
          )}
        </CardContent>
      </Card>
    </div>
  );
}
