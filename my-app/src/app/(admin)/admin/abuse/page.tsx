import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card";

const rows = [
  "Usage monitoring and device/IP flags",
  "Rate limits and throttling rules",
  "Audit trails and enforcement actions",
];

export default function AbusePage() {
  return (
    <section className="space-y-6">
      <div className="space-y-2">
        <h1 className="text-3xl font-manrope font-bold text-foreground">Abuse & Compliance</h1>
        <p className="text-muted-foreground">Track abuse signals, enforce limits, and stay compliant.</p>
      </div>
      <Card className="border border-border bg-card shadow-sm">
        <CardHeader>
          <CardTitle className="text-base font-semibold text-foreground">Compliance monitoring</CardTitle>
        </CardHeader>
        <CardContent>
          <ul className="space-y-1 text-sm text-muted-foreground">
            {rows.map((item) => (
              <li key={item} className="flex items-center gap-2">
                <span className="text-primary">•</span>
                <span>{item}</span>
              </li>
            ))}
          </ul>
        </CardContent>
      </Card>
    </section>
  );
}
