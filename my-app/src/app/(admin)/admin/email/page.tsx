import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card";

const rows = [
  "SMTP configuration and health",
  "Transactional templates and branding",
  "Delivery delays, retries, and suppression",
];

export default function EmailPage() {
  return (
    <section className="space-y-6">
      <div className="space-y-2">
        <h1 className="text-3xl font-manrope font-bold text-foreground">Email & Notifications</h1>
        <p className="text-muted-foreground">Configure SMTP, templates, and notification rules with fail-safes.</p>
      </div>
      <Card className="border border-border bg-card shadow-sm">
        <CardHeader>
          <CardTitle className="text-base font-semibold text-foreground">Email systems</CardTitle>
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
