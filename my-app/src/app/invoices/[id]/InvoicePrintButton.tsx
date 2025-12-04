"use client";

import { Printer } from "lucide-react";
import { Button } from "@/components/ui/button";

export function InvoicePrintButton() {
  return (
    <Button
      type="button"
      variant="outline"
      className="w-full justify-center"
      onClick={() => window.print()}
    >
      <Printer className="mr-2 h-4 w-4" />
      Print Invoice
    </Button>
  );
}
