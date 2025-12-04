"use client";

import { Copy, Link as LinkIcon } from "lucide-react";
import { toast } from "sonner";

import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card";
import { Button } from "@/components/ui/button";
import { Badge } from "@/components/ui/badge";

type TrialDisplay = {
  host: string;
  username: string;
  password: string;
  link: string;
  status: string;
  expiresText: string;
  progressValue: number;
};

type TrialCredentialsCardProps = {
  trial: TrialDisplay | null;
};

const copyToClipboard = async (label: string, value: string) => {
  try {
    await navigator.clipboard.writeText(value);
    toast.success(`${label} copied`);
  } catch {
    toast.error("Unable to copy to clipboard");
  }
};

export function TrialCredentialsCard({ trial }: TrialCredentialsCardProps) {
  if (!trial) {
    return (
      <Card className="border border-border/40 bg-card/80 shadow-xl" id="trial">
        <CardHeader>
          <CardTitle className="text-lg font-semibold text-foreground">Trial credentials</CardTitle>
        </CardHeader>
        <CardContent>
          <div className="rounded-2xl border border-dashed border-border px-6 py-5 text-sm text-muted-foreground">
            We have not assigned a trial to your account yet. Submit a form from your store to auto-provision access.
          </div>
        </CardContent>
      </Card>
    );
  }

  return (
    <Card className="border border-border/40 bg-card/95 shadow-xl" id="trial">
      <CardHeader className="flex flex-col gap-3 md:flex-row md:items-center md:justify-between">
        <div>
          <p className="text-xs uppercase tracking-[0.4em] text-muted-foreground">Trial access</p>
          <CardTitle className="text-lg font-semibold text-foreground">Assigned IPTV credentials</CardTitle>
        </div>
        <Badge variant={trial.status === "active" ? "default" : "secondary"} className="rounded-full px-4 py-1 text-xs">
          {trial.status}
        </Badge>
      </CardHeader>
      <CardContent className="space-y-5">
        <div className="space-y-3 rounded-2xl border border-border/40 bg-background/60 p-5">
          {[
            { label: "Host", value: trial.host },
            { label: "Username", value: trial.username },
            { label: "Password", value: trial.password },
          ].map((item) => (
            <div key={item.label} className="flex flex-col gap-1 sm:flex-row sm:items-center sm:justify-between">
              <div>
                <p className="text-xs uppercase tracking-[0.3em] text-muted-foreground">{item.label}</p>
                <p className="text-base font-semibold text-foreground">{item.value}</p>
              </div>
              <Button
                type="button"
                variant="ghost"
                size="sm"
                className="mt-1 w-full rounded-full border border-border bg-white/5 text-xs font-semibold text-foreground hover:bg-white/10 sm:w-auto"
                onClick={() => copyToClipboard(item.label, item.value)}
              >
                <Copy className="mr-1.5 h-3.5 w-3.5" />
                Copy
              </Button>
            </div>
          ))}
          <div className="flex flex-col gap-1 sm:flex-row sm:items-center sm:justify-between">
            <div>
              <p className="text-xs uppercase tracking-[0.3em] text-muted-foreground">M3U link</p>
              <p className="break-all text-sm font-semibold text-primary">{trial.link}</p>
            </div>
            <Button
              type="button"
              variant="ghost"
              size="sm"
              className="mt-1 w-full rounded-full border border-primary/40 bg-primary/10 text-xs font-semibold text-primary hover:bg-primary/20 sm:w-auto"
              onClick={() => copyToClipboard("M3U link", trial.link)}
            >
              <LinkIcon className="mr-1.5 h-3.5 w-3.5" />
              Copy URL
            </Button>
          </div>
        </div>
        <div>
          <div className="flex items-center justify-between text-xs text-muted-foreground">
            <span>{trial.expiresText}</span>
            <span>{Math.round(trial.progressValue)}%</span>
          </div>
          <div className="mt-2 h-2 w-full rounded-full bg-muted/60">
            <div
              className="h-full rounded-full bg-gradient-to-r from-sky-500 to-indigo-500 transition-all"
              style={{ width: `${Math.min(100, Math.max(0, trial.progressValue))}%` }}
            />
          </div>
        </div>
      </CardContent>
    </Card>
  );
}
