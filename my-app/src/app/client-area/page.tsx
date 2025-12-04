"use client";

import { useEffect, useState } from "react";
import { useRouter, useSearchParams } from "next/navigation";
import { signIn } from "next-auth/react";
import { Loader2 } from "lucide-react";
import { Button } from "@/components/ui/button";

export default function ClientAreaPage() {
  const params = useSearchParams();
  const router = useRouter();
  const token = params.get("token");
  const [error, setError] = useState<string | null>(null);

  useEffect(() => {
    let cancelled = false;
    const run = async () => {
      if (!token) {
        router.replace("/user");
        return;
      }
      const result = await signIn("credentials", { redirect: false, token });
      if (cancelled) return;
      if (result?.error) {
        setError("We could not verify your trial link. Please request a new trial or contact support.");
      } else {
        router.replace("/user");
      }
    };
    run();
    return () => {
      cancelled = true;
    };
  }, [router, token]);

  if (error) {
    return (
      <div className="flex min-h-[60vh] flex-col items-center justify-center space-y-4 text-center">
        <p className="text-lg font-semibold text-foreground">Unable to open your dashboard</p>
        <p className="text-sm text-muted-foreground">{error}</p>
        <div className="flex gap-3">
          <Button onClick={() => router.replace("/login")}>Go to login</Button>
          <Button variant="outline" onClick={() => router.replace("/")}>
            Back to homepage
          </Button>
        </div>
      </div>
    );
  }

  return (
    <div className="flex min-h-[60vh] flex-col items-center justify-center space-y-3 text-center">
      <Loader2 className="h-6 w-6 animate-spin text-primary" />
      <p className="text-base font-semibold text-foreground">Preparing your client area...</p>
      <p className="text-sm text-muted-foreground">Please wait while we create your secure session.</p>
    </div>
  );
}
